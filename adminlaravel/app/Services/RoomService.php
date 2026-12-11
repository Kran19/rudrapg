<?php

namespace App\Services;

use App\Models\Bed;
use App\Models\Room;
use App\Models\RoomAllocation;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class RoomService
{
    public function createRoom(array $data): Room
    {
        return DB::transaction(function () use ($data) {
            $room = Room::create([
                'branch_id' => $data['branch_id'],
                'floor_number' => $data['floor_number'],
                'room_number' => $data['room_number'],
                'sharing_type' => $data['sharing_type'] ?? '2 Sharing AC',
                'max_beds' => $data['max_beds'] ?? 2,
                'is_ac' => $data['is_ac'] ?? true,
                'description' => $data['description'] ?? null,
                'facilities' => $data['facilities'] ?? ['WiFi', 'AC', 'Housekeeping'],
                'status' => 'AVAILABLE',
            ]);

            // Automatically create beds for this room using collision-free inventory sync
            $maxBeds = (int) $room->max_beds;
            $rent = (isset($data['monthly_rent']) && is_numeric($data['monthly_rent'])) ? (float) $data['monthly_rent'] : 0.00;
            $deposit = (isset($data['security_deposit']) && is_numeric($data['security_deposit'])) ? (float) $data['security_deposit'] : 0.00;

            $this->syncRoomBeds($room, $maxBeds, $rent, $deposit, (string) $room->room_number);

            return $room->load('beds');
        });
    }

    /**
     * Adjust a room's bed inventory to match $targetBedCount without violating
     * the unique (room_id, bed_code) constraint across active or soft-deleted beds.
     */
    public function syncRoomBeds(Room $room, int $targetBedCount, float $rent, float $deposit, ?string $roomNumber = null): void
    {
        $roomNum = trim((string) ($roomNumber ?? $room->room_number));
        $activeBeds = Bed::where('room_id', $room->id)->orderBy('id')->get();
        $currentBedCount = $activeBeds->count();

        if ($targetBedCount > $currentBedCount) {
            $needed = $targetBedCount - $currentBedCount;

            // 1. First restore previously soft-deleted beds for this room (prevents 1062 duplicate key collisions
            //    and preserves historical bed IDs / allocations cleanly).
            $trashedBeds = Bed::onlyTrashed()
                ->where('room_id', $room->id)
                ->orderBy('id')
                ->get();

            foreach ($trashedBeds as $trashedBed) {
                if ($needed <= 0) {
                    break;
                }
                $trashedBed->restore();
                $trashedBed->update([
                    'monthly_rent' => $rent,
                    'security_deposit' => $deposit,
                    'status' => 'AVAILABLE',
                ]);
                $needed--;
            }

            // 2. If additional beds are still needed, generate strictly unused bed_codes
            //    checking ALL rows (both active and soft-deleted) for this room.
            if ($needed > 0) {
                $usedCodes = Bed::withTrashed()
                    ->where('room_id', $room->id)
                    ->pluck('bed_code')
                    ->map(fn ($code) => strtolower(trim((string) $code)))
                    ->flip()
                    ->all();

                $slot = 1;
                while ($needed > 0) {
                    $suffix = $slot <= 26 ? chr(64 + $slot) : (string) $slot;
                    $candidate = 'Bed ' . $roomNum . '-' . $suffix;
                    $normKey = strtolower($candidate);
                    $slot++;

                    if (isset($usedCodes[$normKey])) {
                        continue;
                    }

                    Bed::create([
                        'room_id' => $room->id,
                        'bed_code' => $candidate,
                        'monthly_rent' => $rent,
                        'security_deposit' => $deposit,
                        'status' => 'AVAILABLE',
                    ]);

                    $usedCodes[$normKey] = true;
                    $needed--;
                }
            }
        } elseif ($targetBedCount < $currentBedCount) {
            $bedsToRemoveCount = $currentBedCount - $targetBedCount;
            $removableBeds = Bed::where('room_id', $room->id)
                ->where('status', 'AVAILABLE')
                ->orderByDesc('id')
                ->take($bedsToRemoveCount)
                ->get();

            foreach ($removableBeds as $rb) {
                $rb->delete();
            }
        }

        // Update all available beds' rent and deposit
        Bed::where('room_id', $room->id)
            ->where('status', 'AVAILABLE')
            ->update([
                'monthly_rent' => $rent,
                'security_deposit' => $deposit,
            ]);

        // Keep room status synchronized with current bed availability (unless in maintenance)
        if ($room->status !== 'MAINTENANCE') {
            $availableCount = Bed::where('room_id', $room->id)->where('status', 'AVAILABLE')->count();
            $totalActiveBeds = Bed::where('room_id', $room->id)->count();
            $newStatus = ($totalActiveBeds > 0 && $availableCount === 0) ? 'FULL' : 'AVAILABLE';
            if ($room->status !== $newStatus) {
                $room->update(['status' => $newStatus]);
            }
        }
    }

    public function updateRoom(int $id, array $data): Room
    {
        $room = Room::findOrFail($id);
        $room->update($data);

        return $room->load('beds');
    }

    public function updateBedStatus(int $bedId, string $status): Bed
    {
        $bed = Bed::findOrFail($bedId);
        $bed->update(['status' => $status]);

        // Auto calculate room status based on beds
        $room = $bed->room;
        $occupiedCount = $room->beds()->where('status', 'OCCUPIED')->count();
        if ($occupiedCount >= $room->max_beds) {
            $room->update(['status' => 'FULL']);
        } else {
            $room->update(['status' => 'AVAILABLE']);
        }

        return $bed;
    }

    /**
     * Resolve the single active resident legitimately occupying a bed.
     * Prevents cloning one student onto empty sibling beds (e.g. 2-sharing rooms with 1 occupant),
     * ignores vacated/completed allocation history, and guarantees one student never renders twice.
     */
    public function resolveActiveStudentForBed(Room $room, Bed $bed, array &$claimedStudentIds = []): ?Student
    {
        $isActiveResident = function (?Student $candidate): bool {
            if (!$candidate || $candidate->trashed()) {
                return false;
            }
            $status = strtoupper(trim((string) ($candidate->status ?? '')));
            return !in_array($status, ['EXITED', 'VACATED', 'REJECTED'], true);
        };

        $student = null;

        // 1. Direct bed assignment (students.bed_id === bed.id)
        if ($isActiveResident($bed->student) && !isset($claimedStudentIds[$bed->student->id])) {
            $student = $bed->student;
        }

        if (!$student && $room->relationLoaded('students') && $room->students->isNotEmpty()) {
            $matched = $room->students->first(function (Student $s) use ($bed, $isActiveResident, $claimedStudentIds) {
                return (int) $s->bed_id === (int) $bed->id
                    && $isActiveResident($s)
                    && !isset($claimedStudentIds[$s->id]);
            });
            if ($matched) {
                $student = $matched;
            }
        }

        // 2. Strictly ACTIVE allocation fallback ONLY — never historical COMPLETED/VACATED rows,
        //    and never attach a student whose current students.bed_id already points to a different bed.
        if (!$student) {
            $activeAlloc = $bed->relationLoaded('activeAllocation')
                ? $bed->activeAllocation
                : RoomAllocation::with('student.documents')
                    ->where('bed_id', $bed->id)
                    ->where('status', 'ACTIVE')
                    ->latest()
                    ->first();

            $allocStudent = $activeAlloc?->student;
            if (
                $isActiveResident($allocStudent)
                && !isset($claimedStudentIds[$allocStudent->id])
                && ($allocStudent->bed_id === null || (int) $allocStudent->bed_id === (int) $bed->id)
            ) {
                $student = $allocStudent;
            }
        }

        if ($student) {
            $claimedStudentIds[$student->id] = true;
        }

        return $student;
    }

    /**
     * When moving/reassigning a student to a different bed, release the previous bed
     * and close prior ACTIVE allocation rows on other beds without deleting any history.
     */
    public function releasePreviousBedForStudent(Student $student, int $newBedId): void
    {
        $previousBedIds = [];
        if ($student->bed_id && (int) $student->bed_id !== $newBedId) {
            $previousBedIds[] = (int) $student->bed_id;
        }

        $otherActiveAllocs = RoomAllocation::where('student_id', $student->id)
            ->where('status', 'ACTIVE')
            ->where('bed_id', '!=', $newBedId)
            ->get();

        foreach ($otherActiveAllocs as $alloc) {
            $previousBedIds[] = (int) $alloc->bed_id;
            $alloc->update([
                'status' => 'COMPLETED',
                'end_date' => now()->toDateString(),
            ]);
        }

        foreach (array_unique($previousBedIds) as $oldBedId) {
            $stillOccupiedByAnother = Student::where('bed_id', $oldBedId)
                ->where('id', '!=', $student->id)
                ->whereNotIn('status', ['EXITED', 'VACATED', 'REJECTED'])
                ->exists();

            if (!$stillOccupiedByAnother) {
                $oldBed = Bed::find($oldBedId);
                if ($oldBed && $oldBed->status !== 'MAINTENANCE') {
                    $oldBed->update(['status' => 'AVAILABLE']);
                    if ($oldBed->room && $oldBed->room->status === 'FULL') {
                        $oldBed->room->update(['status' => 'AVAILABLE']);
                    }
                }
            }
        }
    }
}
