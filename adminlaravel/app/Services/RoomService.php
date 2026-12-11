<?php

namespace App\Services;

use App\Models\Bed;
use App\Models\Room;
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
}
