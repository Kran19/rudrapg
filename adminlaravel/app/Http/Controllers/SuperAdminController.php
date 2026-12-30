<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Bed;
use App\Models\Branch;
use App\Models\Complaint;
use App\Models\ElectricityReading;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Models\RegistrationRequest;
use App\Models\Room;
use App\Models\Student;
use App\Models\User;
use App\Models\PasswordResetRequest;
use App\Models\RoomAllocation;
use App\Models\StudentDocument;
use App\Services\SessionMonitorService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SuperAdminController extends Controller
{
    public function dashboard()
    {
        $currentMonthRevenue = (float) Payment::whereIn('status', ['PAID', 'VERIFIED'])
            ->whereMonth('payment_date', now()->month)
            ->whereYear('payment_date', now()->year)
            ->sum('amount');

        $lastMonthRevenue = (float) Payment::whereIn('status', ['PAID', 'VERIFIED'])
            ->whereMonth('payment_date', now()->subMonth()->month)
            ->whereYear('payment_date', now()->subMonth()->year)
            ->sum('amount');

        $revenueChange = null;
        if ($lastMonthRevenue > 0) {
            $revenueChange = round((($currentMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100, 1);
        }

        $totalBeds = Bed::count();
        $occupiedBeds = Bed::where('status', 'OCCUPIED')->count();
        $availableBeds = Bed::where('status', 'AVAILABLE')->count();

        $metrics = [
            'total_revenue' => '₹'.number_format($currentMonthRevenue),
            'revenue_change' => $revenueChange,
            'occupancy_rate' => $totalBeds > 0 ? round(($occupiedBeds / $totalBeds) * 100, 1).'%' : '0%',
            'active_branches' => Branch::where('status', 'ACTIVE')->count(),
            'pending_approvals' => RegistrationRequest::where('status', 'PENDING')
                ->whereHas('student', fn ($sq) => $sq->whereNull('deleted_at'))
                ->count(),
            'total_branches' => Branch::count(),
            'total_students' => Student::where('status', 'APPROVED')->count(),
            'total_rooms' => Room::count(),
            'total_beds' => $totalBeds,
            'occupied_beds' => $occupiedBeds,
            'available_beds' => $availableBeds,
            'monthly_collection' => '₹'.number_format($currentMonthRevenue),
            'pending_payments' => Payment::where('status', 'PENDING')->count(),
            'active_complaints' => Complaint::whereIn('status', ['PENDING', 'IN_PROGRESS'])->count(),
        ];

        // Real Monthly Revenue Analytics per Active Branch (Last 6 Months)
        $chartMonths = [];
        for ($i = 5; $i >= 0; $i--) {
            $chartMonths[] = now()->subMonths($i);
        }
        $revenueMonths = array_map(fn($d) => $d->format('M Y'), $chartMonths);

        $palette = ['#0F172A', '#2563EB', '#14B8A6', '#F59E0B', '#8B5CF6', '#EC4899', '#10B981'];
        $branchRevenueDatasets = [];

        $activeBranches = Branch::where('status', 'ACTIVE')->get();
        foreach ($activeBranches as $idx => $b) {
            $monthlyTotals = [];
            foreach ($chartMonths as $d) {
                $monthlyTotals[] = (float) Payment::where('branch_id', $b->id)
                    ->whereIn('status', ['PAID', 'VERIFIED'])
                    ->whereMonth('payment_date', $d->month)
                    ->whereYear('payment_date', $d->year)
                    ->sum('amount');
            }

            $branchRevenueDatasets[] = [
                'label' => $b->name,
                'data' => $monthlyTotals,
                'backgroundColor' => $palette[$idx % count($palette)],
                'borderRadius' => 6,
            ];
        }

        $recentRegistrations = Student::with('branch')->latest()->take(5)->get();
        $recentPayments = Payment::with(['student', 'branch'])->latest()->take(5)->get();
        $branches = Branch::withCount(['rooms', 'beds'])->get();

        $recentActivities = AuditLog::with('user')->latest()->take(5)->get()->map(function ($log) {
            return [
                'timestamp' => $log->created_at ? $log->created_at->diffForHumans() : 'Just now',
                'user' => $log->user ? $log->user->name : 'System Auto',
                'action' => $log->action,
                'details' => $log->module ? 'Module: '.$log->module : 'System Audit Log',
            ];
        })->toArray();

        return view('super_admin.dashboard', compact(
            'metrics',
            'recentRegistrations',
            'recentPayments',
            'branches',
            'recentActivities',
            'revenueMonths',
            'branchRevenueDatasets'
        ));
    }

    public function branches()
    {
        $branches = Branch::withCount(['rooms', 'beds'])->get();

        return view('super_admin.branches', compact('branches'));
    }

    public function storeBranch(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'unique:branches,code'],
            'name' => ['required', 'string'],
            'address' => ['required', 'string'],
            'city' => ['required', 'string'],
            'phone' => ['required', 'string', 'digits:10'],
            'email' => ['required', 'email'],
            'manager_name' => ['required', 'string'],
            'manager_phone' => ['required', 'string', 'digits:10'],
            'electricity_unit_rate' => ['required', 'numeric', 'min:0'],
        ], [
            'code.unique' => 'This Branch Code already exists. Please enter a different one.'
        ]);

        $validated['qr_code_hash'] = 'hash_'.strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $validated['code']));
        $validated['status'] = 'ACTIVE';

        $branch = Branch::create($validated);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Created PG Branch: '.$branch->name,
            'module' => 'BRANCH',
            'record_id' => $branch->id,
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'PG Branch created successfully.',
                'data' => $branch,
            ]);
        }

        return redirect()->back()->with('success', 'PG Branch created successfully.');
    }

    public function updateRoom(Request $request, $id)
    {
        $room = Room::findOrFail($id);

        $validated = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'room_number' => ['required', 'string', 'max:50'],
            'floor_number' => ['required', 'integer', 'min:0'],
            'sharing_type' => ['required', 'string', 'max:100'],
            'max_beds' => ['required', 'integer', 'min:1', 'max:20'],
            'is_ac' => ['required', 'boolean'],
            'rent' => ['required', 'numeric', 'min:0'],
            'deposit' => ['required', 'numeric', 'min:0'],
        ]);

        $validated['room_number'] = trim($validated['room_number']);

        // Guard against duplicate (branch_id, room_number) across active or soft-deleted rooms
        $activeDuplicate = Room::where('branch_id', $validated['branch_id'])
            ->where('room_number', $validated['room_number'])
            ->where('id', '!=', $room->id)
            ->exists();
        if ($activeDuplicate) {
            return response()->json([
                'status' => 'error',
                'message' => "Room {$validated['room_number']} already exists in the selected branch.",
            ], 422);
        }

        $trashedDuplicate = Room::onlyTrashed()
            ->where('branch_id', $validated['branch_id'])
            ->where('room_number', $validated['room_number'])
            ->where('id', '!=', $room->id)
            ->exists();
        if ($trashedDuplicate) {
            return response()->json([
                'status' => 'error',
                'message' => "Room {$validated['room_number']} exists as a deleted room in this branch. Please choose a different room number or recreate it using Add New Room.",
            ], 422);
        }

        // Check if decreasing capacity would drop below non-available (occupied/reserved/maintenance) beds
        $nonAvailableBedsCount = Bed::where('room_id', $room->id)
            ->where('status', '!=', 'AVAILABLE')
            ->count();

        if ((int) $validated['max_beds'] < $nonAvailableBedsCount) {
            return response()->json([
                'status' => 'error',
                'message' => "Cannot reduce room capacity to {$validated['max_beds']}. There are currently {$nonAvailableBedsCount} occupied/reserved/maintenance beds in this room.",
            ], 422);
        }

        DB::transaction(function () use ($room, $validated) {
            $room->update([
                'branch_id' => $validated['branch_id'],
                'room_number' => $validated['room_number'],
                'floor_number' => $validated['floor_number'],
                'sharing_type' => $validated['sharing_type'],
                'max_beds' => (int) $validated['max_beds'],
                'is_ac' => (bool) $validated['is_ac'],
            ]);

            app(\App\Services\RoomService::class)->syncRoomBeds(
                $room,
                (int) $validated['max_beds'],
                (float) $validated['rent'],
                (float) $validated['deposit'],
                $validated['room_number']
            );
        });

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Updated Room '.$room->room_number.' (Capacity: '.$validated['max_beds'].' beds)',
            'module' => 'ROOMS',
            'record_id' => (string) $room->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Room and occupancy updated successfully.',
            'data' => $room->fresh()->load('beds'),
        ]);
    }

    public function destroyRoom($id)
    {
        try {
            $room = Room::with('beds')->findOrFail($id);

            // Guard against deleting rooms with occupied beds
            $hasOccupied = $room->beds->contains('status', 'OCCUPIED');
            if ($hasOccupied) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Cannot delete Room {$room->room_number} because it has occupied beds with active residents. Please vacate or reallocate residents first.",
                ], 422);
            }

            DB::transaction(function () use ($room) {
                $room->beds()->delete();
                $room->delete();
            });

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'Deleted Room ' . $room->room_number,
                'module' => 'ROOMS',
                'record_id' => (string) $room->id,
                'ip_address' => request()->ip(),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => "Room {$room->room_number} deleted successfully.",
                'room_id' => $room->id,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Failed to delete room: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete room: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function bulkDestroyRooms(Request $request)
    {
        try {
            $validated = $request->validate([
                'room_ids' => ['required', 'array', 'min:1'],
                'room_ids.*' => ['exists:rooms,id'],
            ]);

            $rooms = Room::with('beds')->whereIn('id', $validated['room_ids'])->get();
            $deletedIds = [];
            $skippedRooms = [];

            DB::transaction(function () use ($rooms, &$deletedIds, &$skippedRooms) {
                foreach ($rooms as $room) {
                    $hasOccupied = $room->beds->contains('status', 'OCCUPIED');
                    if ($hasOccupied) {
                        $skippedRooms[] = $room->room_number;
                        continue;
                    }

                    $room->beds()->delete();
                    $room->delete();
                    $deletedIds[] = $room->id;
                }
            });

            if (count($deletedIds) > 0) {
                AuditLog::create([
                    'user_id' => auth()->id(),
                    'action' => 'Bulk deleted ' . count($deletedIds) . ' room(s)',
                    'module' => 'ROOMS',
                    'record_id' => implode(',', $deletedIds),
                    'ip_address' => request()->ip(),
                ]);
            }

            if (count($deletedIds) === 0 && !empty($skippedRooms)) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Cannot delete selected room(s) because Room(s) " . implode(', ', $skippedRooms) . " have occupied beds with active residents.",
                ], 422);
            }

            $message = "Successfully deleted " . count($deletedIds) . " room(s).";
            if (!empty($skippedRooms)) {
                $message .= " Note: Room(s) " . implode(', ', $skippedRooms) . " were skipped because they contain occupied beds.";
            }

            return response()->json([
                'status' => 'success',
                'message' => $message,
                'deleted_ids' => $deletedIds,
                'skipped_rooms' => $skippedRooms,
            ]);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            throw $ve;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Failed to bulk delete rooms: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to bulk delete rooms: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function updateBranch(Request $request, $id)
    {
        $branch = Branch::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string'],
            'address' => ['required', 'string'],
            'city' => ['required', 'string'],
            'phone' => ['required', 'string'],
            'email' => ['required', 'email'],
            'manager_name' => ['required', 'string'],
            'manager_phone' => ['required', 'string'],
            'electricity_unit_rate' => ['required', 'numeric', 'min:0'],
        ]);

        $branch->update($validated);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Updated PG Branch: '.$branch->name,
            'module' => 'BRANCH',
            'record_id' => $branch->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'PG Branch updated successfully.',
            'data' => $branch,
        ]);
    }

    public function toggleBranchStatus(Request $request, $id)
    {
        $branch = Branch::findOrFail($id);
        $newStatus = $branch->status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
        
        $branch->update(['status' => $newStatus]);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Toggled PG Branch Status: '.$branch->name.' to '.$newStatus,
            'module' => 'BRANCH',
            'record_id' => $branch->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Branch status updated to ' . $newStatus,
            'status_val' => $newStatus,
        ]);
    }

    public function destroyBranch($id)
    {
        $branch = Branch::findOrFail($id);

        if ($branch->subAdmins()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete branch because it has sub-admins assigned to it.',
            ]);
        }

        $branch->delete();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Deleted PG Branch: '.$branch->name,
            'module' => 'BRANCH',
            'record_id' => $branch->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'PG Branch deleted successfully.',
        ]);
    }

    public function subAdmins()
    {
        $subAdminsData = User::where('role', 'SUB_ADMIN')->with('branches')->get()->map(function ($user) {
            return [
                'id' => 'SA-'.str_pad($user->id, 4, '0', STR_PAD_LEFT),
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? 'N/A',
                'assigned_branches' => $user->branches->pluck('name')->toArray(),
                'status' => $user->status == 'ACTIVE' ? 'Active' : ($user->status == 'INACTIVE' ? 'Inactive' : ($user->status ?? 'Active')),
                'raw_status' => $user->status ?? 'ACTIVE',
                'branch_ids' => $user->branches->pluck('id')->toArray(),
                'created_at' => $user->created_at ? $user->created_at->format('d M Y') : 'N/A',
                'db_id' => $user->id,
            ];
        });

        $allBranches = Branch::all();

        return view('super_admin.sub_admins', ['subAdmins' => $subAdminsData, 'allBranches' => $allBranches]);
    }

    public function storeSubAdmin(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255'],
                'phone' => ['required', 'string', 'digits:10'],
                'password' => ['required', 'string', 'min:8'],
                'branches' => ['required', 'array', 'min:1'],
                'branches.*' => ['exists:branches,id'],
            ], [
                'email.email' => 'Please provide a valid email address.',
                'phone.digits' => 'Mobile number must be exactly 10 digits.',
                'branches.min' => 'Please select at least 1 branch to assign.',
            ]);

            // Check if active user already exists with this email or phone
            $existingActiveUser = User::where(function ($q) use ($validated) {
                $q->where('email', $validated['email'])
                  ->orWhere('phone', $validated['phone']);
            })->first();

            if ($existingActiveUser) {
                if ($existingActiveUser->email === $validated['email']) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'A user account with email ' . $validated['email'] . ' already exists.',
                        'errors' => ['email' => ['A user account with this email address already exists.']]
                    ], 422);
                }
                if ($existingActiveUser->phone === $validated['phone']) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'A user account with mobile number ' . $validated['phone'] . ' already exists.',
                        'errors' => ['phone' => ['A user account with this mobile number already exists.']]
                    ], 422);
                }
            }

            // Check if soft-deleted user exists with this email/phone to restore
            $trashedUser = User::onlyTrashed()
                ->where(function ($q) use ($validated) {
                    $q->where('email', $validated['email'])
                      ->orWhere('phone', $validated['phone']);
                })
                ->first();

            $user = null;
            DB::transaction(function () use ($validated, $trashedUser, &$user) {
                if ($trashedUser) {
                    $trashedUser->restore();
                    $trashedUser->update([
                        'name' => $validated['name'],
                        'email' => $validated['email'],
                        'phone' => $validated['phone'],
                        'password' => $validated['password'],
                        'role' => 'SUB_ADMIN',
                        'status' => 'ACTIVE',
                    ]);
                    $user = $trashedUser;
                } else {
                    $user = User::create([
                        'name' => $validated['name'],
                        'email' => $validated['email'],
                        'phone' => $validated['phone'],
                        'password' => $validated['password'],
                        'role' => 'SUB_ADMIN',
                        'status' => 'ACTIVE',
                    ]);
                }

                $user->branches()->sync($validated['branches']);
            });

            if (!$user) {
                throw new \Exception('Failed to create or update user.');
            }

            $user->load('branches');

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'Created Sub Admin: '.$user->email,
                'module' => 'USERS',
                'record_id' => (string) $user->id,
                'ip_address' => $request->ip(),
            ]);

            $responseData = [
                'id' => 'SA-'.str_pad($user->id, 4, '0', STR_PAD_LEFT),
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'assigned_branches' => $user->branches->pluck('name')->toArray(),
                'status' => 'Active',
                'raw_status' => 'ACTIVE',
                'branch_ids' => $user->branches->pluck('id')->toArray(),
                'created_at' => $user->created_at ? $user->created_at->format('d M Y') : now()->format('d M Y'),
                'db_id' => $user->id,
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Sub Admin account created successfully! Account is now active.',
                'data' => $responseData,
            ]);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            throw $ve;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Failed to create sub admin: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create sub admin: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function updateSubAdmin(Request $request, $id)
    {
        try {
            $user = User::where('role', 'SUB_ADMIN')->findOrFail($id);

            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$id],
                'phone' => ['required', 'string', 'digits:10', 'unique:users,phone,'.$id],
                'password' => ['nullable', 'string', 'min:8'],
                'branches' => ['required', 'array', 'min:1'],
                'branches.*' => ['exists:branches,id'],
            ], [
                'email.unique' => 'A user account with this email address already exists.',
                'phone.unique' => 'A user account with this mobile number already exists.',
                'branches.min' => 'Please select at least 1 branch to assign.',
            ]);

            DB::transaction(function () use ($user, $validated) {
                $user->update([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                ]);

                if (!empty($validated['password'])) {
                    $user->password = $validated['password'];
                    $user->setRememberToken(\Illuminate\Support\Str::random(60));
                    $user->save();
                    $user->tokens()->delete();
                }

                $user->branches()->sync($validated['branches']);
            });

            $user->load('branches');

            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'Updated Sub Admin: '.$user->email,
                'module' => 'USERS',
                'record_id' => (string) $user->id,
                'ip_address' => $request->ip(),
            ]);

            $responseData = [
                'id' => 'SA-'.str_pad($user->id, 4, '0', STR_PAD_LEFT),
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'assigned_branches' => $user->branches->pluck('name')->toArray(),
                'status' => $user->status == 'ACTIVE' ? 'Active' : ($user->status == 'INACTIVE' ? 'Inactive' : ($user->status ?? 'Active')),
                'raw_status' => $user->status ?? 'ACTIVE',
                'branch_ids' => $user->branches->pluck('id')->toArray(),
                'created_at' => $user->created_at ? $user->created_at->format('d M Y') : now()->format('d M Y'),
                'db_id' => $user->id,
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Sub Admin account updated successfully.',
                'data' => $responseData,
            ]);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            throw $ve;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Failed to update sub admin: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update sub admin: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function toggleSubAdminStatus(Request $request, $id)
    {
        $user = User::where('role', 'SUB_ADMIN')->findOrFail($id);
        $newStatus = $user->status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
        
        $user->status = $newStatus;
        if ($newStatus !== 'ACTIVE') {
            $user->setRememberToken(\Illuminate\Support\Str::random(60));
        }
        $user->save();

        if ($newStatus !== 'ACTIVE') {
            $user->tokens()->delete();
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Toggled Sub Admin Status: '.$user->email.' to '.$newStatus,
            'module' => 'USERS',
            'record_id' => $user->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Sub Admin status updated to ' . $newStatus,
            'status_val' => $newStatus,
        ]);
    }

    public function destroySubAdmin($id)
    {
        $user = User::where('role', 'SUB_ADMIN')->findOrFail($id);
        
        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->branches()->detach();
            $user->forceDelete();
        });

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Deleted Sub Admin: '.$user->email,
            'module' => 'USERS',
            'record_id' => $user->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Sub Admin account deleted successfully.',
        ]);
    }

    public function roomsMaster(Request $request)
    {
        try {
            $allBranches = Branch::withCount(['rooms', 'beds'])->get();
            $selectedBranchId = $request->query('branch_id');
            if (!$selectedBranchId && $allBranches->isNotEmpty()) {
                $selectedBranchId = $allBranches->first()->id;
            }

            $roomService = app(\App\Services\RoomService::class);

            $roomsData = Room::with([
                'branch',
                'beds.student.documents',
                'beds.activeAllocation.student.documents',
                'students.documents',
            ])
            ->get()
            ->map(function ($room) use ($roomService) {
                $totalBeds = $room->beds->count() > 0 ? $room->beds->count() : $room->max_beds;
                $claimedStudentIds = [];

                $bedsData = $room->beds->map(function ($bed) use ($room, $roomService, &$claimedStudentIds) {
                    $student = $roomService->resolveActiveStudentForBed($room, $bed, $claimedStudentIds);

                    $studentData = null;
                    $isOccupied = ($student !== null);

                    if ($student) {
                        $profileDoc = $student->documents ? $student->documents->firstWhere('doc_type', 'PROFILE_PHOTO') : null;
                        $photoUrl = $this->formatDocumentUrl($profileDoc);

                        $joiningDateFormatted = 'N/A';
                        if ($student->joining_date) {
                            $joiningDateFormatted = is_string($student->joining_date)
                                ? date('d M Y', strtotime($student->joining_date))
                                : $student->joining_date->format('d M Y');
                        }

                        $studentData = [
                            'id' => $student->id,
                            'app_reference' => $student->app_reference ?? 'REG-'.str_pad($student->id, 4, '0', STR_PAD_LEFT),
                            'full_name' => $student->full_name,
                            'phone' => $student->phone,
                            'email' => $student->email ?? 'N/A',
                            'room_number' => (string) $room->room_number,
                            'bed_code' => $bed->bed_code,
                            'branch_name' => $room->branch?->name ?? 'PG Branch',
                            'branch_id' => $room->branch_id,
                            'joining_date' => $joiningDateFormatted,
                            'raw_joining_date' => $student->joining_date ? (is_string($student->joining_date) ? date('Y-m-d', strtotime($student->joining_date)) : $student->joining_date->format('Y-m-d')) : '',
                            'monthly_rent' => (int) $bed->monthly_rent,
                            'security_deposit' => (int) $bed->security_deposit,
                            'kyc_status' => $student->kyc_status ?? 'VERIFIED',
                            'rent_status' => $student->rent_status ?? 'PAID',
                            'rent_balance_due' => (float)$student->effective_rent_due,
                            'deposit_balance_due' => (float)($student->deposit_balance_due ?? 0),
                            'initial_meter_reading' => (float)($student->initial_meter_reading ?? 0),
                            'amount_left' => (float)$student->effective_rent_due,
                            'status' => $student->status ?? 'ACTIVE',
                            'parent_name' => $student->parent_name ?? 'N/A',
                            'parent_phone' => $student->parent_phone ?? 'N/A',
                            'emergency_contact' => $student->emergency_contact ?? 'N/A',
                            'current_address' => $student->current_address ?? 'N/A',
                            'aadhaar_number' => $student->aadhaar_number ?? 'N/A',
                            'pan_number' => $student->pan_number ?? 'N/A',
                            'photo_url' => $photoUrl,
                        ];
                    }

                    return [
                        'id' => $bed->id,
                        'bed_code' => $bed->bed_code,
                        'status' => $isOccupied ? 'OCCUPIED' : 'AVAILABLE',
                        'monthly_rent' => (int) $bed->monthly_rent,
                        'security_deposit' => (int) $bed->security_deposit,
                        'is_occupied' => $isOccupied,
                        'student' => $studentData,
                    ];
                });

                $occupiedBeds = $bedsData->where('is_occupied', true)->count();
                $availableBeds = max(0, $totalBeds - $occupiedBeds);

                return [
                    'id' => $room->id,
                    'room_number' => (string) $room->room_number,
                    'floor' => (int) $room->floor_number,
                    'sharing_type' => $room->sharing_type,
                    'is_ac' => (bool) $room->is_ac,
                    'rent' => $room->beds->first() ? (int) $room->beds->first()->monthly_rent : 0,
                    'deposit' => $room->beds->first() ? (int) $room->beds->first()->security_deposit : 0,
                    'total_beds' => $totalBeds,
                    'occupied_beds' => $occupiedBeds,
                    'available_beds' => $availableBeds,
                    'status' => $availableBeds == 0 ? 'Full' : 'Available',
                    'branch_id' => $room->branch_id,
                    'branch_name' => $room->branch?->name ?? 'PG Branch',
                    'max_beds' => (int) $room->max_beds,
                    'beds' => $bedsData->values()->toArray(),
                ];
            })->toArray();

            return view('super_admin.rooms_master', [
                'rooms' => $roomsData,
                'allBranches' => $allBranches,
                'selectedBranchId' => $selectedBranchId ? (int) $selectedBranchId : null,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error in roomsMaster: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            
            // Graceful fallback to basic room data
            $allBranches = Branch::all();
            $roomsData = Room::with('branch', 'beds')->get()->map(function ($r) {
                $total = $r->beds->count() > 0 ? $r->beds->count() : $r->max_beds;
                $occupied = $r->beds->where('status', 'OCCUPIED')->count();
                return [
                    'id' => $r->id,
                    'room_number' => (string) $r->room_number,
                    'floor' => (int) $r->floor_number,
                    'sharing_type' => $r->sharing_type,
                    'is_ac' => (bool) $r->is_ac,
                    'rent' => $r->beds->first() ? (int) $r->beds->first()->monthly_rent : 0,
                    'deposit' => $r->beds->first() ? (int) $r->beds->first()->security_deposit : 0,
                    'total_beds' => $total,
                    'occupied_beds' => $occupied,
                    'available_beds' => max(0, $total - $occupied),
                    'status' => ($total - $occupied) <= 0 ? 'Full' : 'Available',
                    'branch_id' => $r->branch_id,
                    'branch_name' => $r->branch?->name ?? 'PG Branch',
                    'max_beds' => (int) $r->max_beds,
                    'beds' => $r->beds->map(fn($b) => [
                        'id' => $b->id,
                        'bed_code' => $b->bed_code,
                        'status' => $b->status,
                        'monthly_rent' => (int) $b->monthly_rent,
                        'security_deposit' => (int) $b->security_deposit,
                        'is_occupied' => in_array($b->status, ['OCCUPIED', 'RESERVED']),
                        'student' => null,
                    ])->toArray(),
                ];
            })->toArray();

            return view('super_admin.rooms_master', [
                'rooms' => $roomsData,
                'allBranches' => $allBranches,
                'selectedBranchId' => $allBranches->first()?->id ?? null,
            ]);
        }
    }

    public function storeRoom(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'room_number' => ['required', 'string', 'max:50'],
            'floor_number' => ['required', 'integer', 'min:0'],
            'sharing_type' => ['required', 'string', 'max:100'],
            'max_beds' => ['required', 'integer', 'min:1', 'max:20'],
            'is_ac' => ['required', 'boolean'],
            'rent' => ['required', 'numeric', 'min:0'],
            'deposit' => ['required', 'numeric', 'min:0'],
        ]);

        $validated['room_number'] = trim($validated['room_number']);

        $activeExists = Room::where('branch_id', $validated['branch_id'])
            ->where('room_number', $validated['room_number'])
            ->exists();
        if ($activeExists) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Room {$validated['room_number']} already exists in this branch.",
                ], 422);
            }
            return redirect()->back()->withErrors(['room_number' => "Room {$validated['room_number']} already exists in this branch."])->withInput();
        }

        $room = null;
        DB::transaction(function () use ($validated, &$room) {
            // If this room_number was previously soft-deleted in this branch, restore it cleanly
            $trashedRoom = Room::onlyTrashed()
                ->where('branch_id', $validated['branch_id'])
                ->where('room_number', $validated['room_number'])
                ->first();

            if ($trashedRoom) {
                $trashedRoom->restore();
                $trashedRoom->update([
                    'floor_number' => $validated['floor_number'],
                    'sharing_type' => $validated['sharing_type'],
                    'max_beds' => (int) $validated['max_beds'],
                    'is_ac' => (bool) $validated['is_ac'],
                    'status' => 'AVAILABLE',
                ]);
                $room = $trashedRoom;
            } else {
                $room = Room::create([
                    'branch_id' => $validated['branch_id'],
                    'room_number' => $validated['room_number'],
                    'floor_number' => $validated['floor_number'],
                    'sharing_type' => $validated['sharing_type'],
                    'max_beds' => (int) $validated['max_beds'],
                    'is_ac' => (bool) $validated['is_ac'],
                    'status' => 'AVAILABLE',
                ]);
            }

            app(\App\Services\RoomService::class)->syncRoomBeds(
                $room,
                (int) $validated['max_beds'],
                (float) $validated['rent'],
                (float) $validated['deposit'],
                $validated['room_number']
            );
        });

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Created Room '.$room->room_number.' with '.$validated['max_beds'].' beds',
            'module' => 'ROOMS',
            'record_id' => (string) $room->id,
            'ip_address' => $request->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Room and beds created successfully.',
                'data' => $room->fresh()->load('beds'),
            ]);
        }

        return redirect()->back()->with('success', 'Room and beds created successfully.');
    }

    public function students()
    {
        $studentsData = Student::with(['branch', 'room', 'bed', 'documents'])->latest()->get()->map(function ($student) {
            $profilePhotoDoc = $student->documents->firstWhere('doc_type', 'PROFILE_PHOTO');
            $aadhaarFrontDoc = $student->documents->firstWhere('doc_type', 'AADHAAR_FRONT');
            $aadhaarBackDoc = $student->documents->firstWhere('doc_type', 'AADHAAR_BACK');
            $panCardDoc = $this->findSecondaryIdDocument($student->documents);
            
            $formatUrl = function (?string $path, string $docType) {
                if (!$path || str_contains($path, 'Exception') || str_contains($path, 'Error') || str_contains($path, 'Failed') || str_contains($path, 'DioException')) {
                    if ($docType === 'PROFILE_PHOTO') return 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=400';
                    if ($docType === 'AADHAAR_FRONT' || $docType === 'AADHAAR_BACK') return 'https://images.unsplash.com/photo-1554774853-d1d68e2bd6ec?auto=format&fit=crop&q=80&w=600';
                    return 'https://images.unsplash.com/photo-1589829545856-d10d557cf95f?auto=format&fit=crop&q=80&w=600';
                }
                if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) return $path;
                $cleanPath = ltrim(str_replace('storage/', '', $path), '/');
                if (\Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
                    return asset('storage/' . $cleanPath);
                }
                // Fallback for seed mock files
                if (str_starts_with($path, 'uploads/')) {
                    return asset('storage/' . $cleanPath);
                }
                if ($docType === 'PROFILE_PHOTO') return 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=400';
                if ($docType === 'AADHAAR_FRONT' || $docType === 'AADHAAR_BACK') return 'https://images.unsplash.com/photo-1554774853-d1d68e2bd6ec?auto=format&fit=crop&q=80&w=600';
                return 'https://images.unsplash.com/photo-1589829545856-d10d557cf95f?auto=format&fit=crop&q=80&w=600';
            };

            return [
                'id' => $student->app_reference ?? ('RES-'.str_pad($student->id, 4, '0', STR_PAD_LEFT)),
                'full_name' => $student->full_name,
                'phone' => $student->phone,
                'email' => $student->email ?? '',
                'aadhaar_number' => $student->aadhaar_number ?? '',
                'pan_number' => $student->pan_number ?? '',
                'secondary_id_type' => $panCardDoc?->doc_type,
                'secondary_id_label' => $this->formatSecondaryIdLabel($panCardDoc),
                'parent_name' => $student->parent_name ?? '',
                'parent_phone' => $student->parent_phone ?? '',
                'emergency_contact' => $student->emergency_contact ?? '',
                'current_address' => $student->current_address ?? '',
                'initial_meter_reading' => (float)($student->initial_meter_reading ?? 0),
                'branch_id' => $student->branch_id,
                'room_id' => $student->room_id,
                'bed_id' => $student->bed_id,
                'branch_name' => $student->branch ? $student->branch->name : 'N/A',
                'room_bed' => ($student->room ? 'Room '.$student->room->room_number : 'Unassigned').($student->bed ? ' ('.$student->bed->bed_code.')' : ''),
                'joining_date' => $student->joining_date ? $student->joining_date->format('d M Y') : 'N/A',
                'kyc_status' => (isset($student->kyc_status) && $student->kyc_status === 'APPROVED') ? 'VERIFIED' : ($student->kyc_status ?? 'PENDING'),
                'rent_status' => $student->rent_status ?? 'PENDING',
                'rent_balance_due' => (float)$student->effective_rent_due,
                'deposit_balance_due' => (float)($student->deposit_balance_due ?? 0),
                'monthly_rent' => (float)($student->bed?->monthly_rent ?? 0),
                'security_deposit' => (float)($student->bed?->security_deposit ?? 0),
                'status' => $student->status ?? 'PENDING',
                'profile_photo' => $this->formatDocumentUrl($profilePhotoDoc, 'PROFILE_PHOTO'),
                'aadhaar_front' => $this->formatDocumentUrl($aadhaarFrontDoc, 'AADHAAR_FRONT'),
                'aadhaar_back' => $this->formatDocumentUrl($aadhaarBackDoc, 'AADHAAR_BACK'),
                'pan_card' => $this->formatDocumentUrl($panCardDoc, $panCardDoc?->doc_type ?? 'PAN_CARD'),
                'db_id' => $student->id,
                'branch_id' => $student->branch_id,
                'raw_joining_date' => $student->joining_date ? $student->joining_date->format('Y-m-d') : '',
                'raw_kyc_status' => $student->kyc_status ?? 'PENDING',
                'raw_rent_status' => $student->rent_status ?? 'PENDING',
                'raw_status' => $student->status ?? 'PENDING',
            ];
        });

        $allBranches = Branch::all();
        $roomsWithBeds = Room::with(['beds' => fn ($q) => $q->orderBy('bed_code')])
            ->orderBy('floor_number')
            ->orderBy('room_number')
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'branch_id' => $r->branch_id,
                    'room_number' => (string) $r->room_number,
                    'floor_number' => (int) $r->floor_number,
                    'sharing_type' => $r->sharing_type,
                    'beds' => $r->beds->map(fn ($b) => [
                        'id' => $b->id,
                        'bed_code' => $b->bed_code,
                        'status' => strtoupper((string) $b->status),
                        'monthly_rent' => (float) $b->monthly_rent,
                        'security_deposit' => (float) $b->security_deposit,
                    ])->values()->all(),
                ];
            })->values()->all();

        return view('super_admin.students', [
            'students' => $studentsData,
            'allBranches' => $allBranches,
            'roomsWithBeds' => $roomsWithBeds,
        ]);
    }

    public function storeStudent(Request $request)
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone', 'unique:students,phone'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
            'branch_id' => ['required', 'exists:branches,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'bed_id' => ['nullable', 'exists:beds,id'],
            'joining_date' => ['nullable', 'date'],
            'aadhaar_number' => ['nullable', 'string', 'max:30'],
            'pan_number' => ['nullable', 'string', 'max:40'],
            'parent_name' => ['nullable', 'string', 'max:255'],
            'parent_phone' => ['nullable', 'string', 'max:20'],
            'emergency_contact' => ['nullable', 'string', 'max:30'],
            'current_address' => ['nullable', 'string'],
            'initial_meter_reading' => ['nullable', 'numeric', 'min:0'],
            'monthly_rent' => ['nullable', 'numeric', 'min:0'],
            'stay_type' => ['nullable', 'string', 'in:MONTHLY,FIFTEEN_DAYS,DAILY'],
            'daily_rate' => ['nullable', 'numeric', 'min:0'],
            'security_deposit' => ['nullable', 'numeric', 'min:0'],
            'kyc_status' => ['nullable', 'string', 'in:PENDING,APPROVED,VERIFIED,REJECTED'],
            'rent_status' => ['nullable', 'string', 'in:PENDING,DUE,PAID,PARTIALLY_PAID,UNDER_VERIFICATION,OVERDUE,NOT_APPLICABLE,REJECTED'],
        ]);

        $newBed = null;
        if ($request->filled('bed_id')) {
            $newBed = Bed::with('room')->findOrFail((int) $request->input('bed_id'));
            if (!$newBed->room || (int) $newBed->room->branch_id !== (int) $validated['branch_id']) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Selected bed does not belong to the selected PG branch.',
                ], 422);
            }
            $occupiedByOther = Student::where('bed_id', $newBed->id)
                ->whereNotIn('status', ['EXITED', 'VACATED', 'REJECTED'])
                ->exists();
            if ($occupiedByOther || strtoupper((string) $newBed->status) === 'MAINTENANCE') {
                return response()->json([
                    'status' => 'error',
                    'message' => "Bed {$newBed->bed_code} is already occupied or under maintenance.",
                ], 422);
            }
        }

        $student = DB::transaction(function () use ($validated, $newBed) {
            $user = \App\Models\User::create([
                'name' => $validated['full_name'],
                'phone' => $validated['phone'],
                'email' => !empty($validated['email']) ? $validated['email'] : ($validated['phone'] . '@student.rudrapg.in'),
                'password' => \Illuminate\Support\Facades\Hash::make($validated['password'] ?? 'Rudra@123'),
                'role' => 'STUDENT',
            ]);

            do {
                $regCode = 'REG-' . date('Y') . '-' . random_int(1000, 9999);
            } while (Student::where('reg_code', $regCode)->exists());

            $stayType = $validated['stay_type'] ?? 'MONTHLY';
            $dailyRate = (float) ($validated['daily_rate'] ?? 0);
            $monthlyRent = (float) ($validated['monthly_rent'] ?? ($newBed?->room?->rent_amount ?? 0));
            $securityDeposit = (float) ($validated['security_deposit'] ?? ($newBed?->room?->deposit_amount ?? 0));
            $joiningDate = $validated['joining_date'] ?? now()->toDateString();
            $rentBalanceDue = $stayType === 'DAILY'
                ? max(1, \Carbon\Carbon::parse($joiningDate)->diffInDays(now()) + 1) * $dailyRate
                : $monthlyRent;

            $student = Student::create([
                'user_id' => $user->id,
                'branch_id' => (int) $validated['branch_id'],
                'room_id' => $newBed?->room_id,
                'bed_id' => $newBed?->id,
                'reg_code' => $regCode,
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'joining_date' => $joiningDate,
                'aadhaar_number' => (string) ($validated['aadhaar_number'] ?? ''),
                'pan_number' => $validated['pan_number'] ?? null,
                'parent_name' => $validated['parent_name'] ?? null,
                'parent_phone' => $validated['parent_phone'] ?? null,
                'emergency_contact' => $validated['emergency_contact'] ?? null,
                'current_address' => $validated['current_address'] ?? null,
                'initial_meter_reading' => (float) ($validated['initial_meter_reading'] ?? 0),
                'monthly_rent' => $monthlyRent,
                'stay_type' => $stayType,
                'daily_rate' => $dailyRate,
                'security_deposit' => $securityDeposit,
                'rent_balance_due' => $rentBalanceDue,
                'deposit_balance_due' => $securityDeposit,
                'kyc_status' => $validated['kyc_status'] ?? 'APPROVED',
                'rent_status' => $validated['rent_status'] ?? 'PENDING',
                'status' => 'ACTIVE',
            ]);

            if ($newBed) {
                $newBed->update(['status' => 'OCCUPIED']);
            }

            return $student;
        });

        return response()->json([
            'status' => 'success',
            'message' => "Student {$student->full_name} ({$student->reg_code}) added successfully.",
        ]);
    }

    public function updateStudent(Request $request, $id)
    {
        $student = Student::findOrFail($id);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'bed_id' => ['nullable', 'exists:beds,id'],
            'joining_date' => ['nullable', 'date'],
            'aadhaar_number' => ['nullable', 'string', 'max:30'],
            'pan_number' => ['nullable', 'string', 'max:40'],
            'parent_name' => ['nullable', 'string', 'max:255'],
            'parent_phone' => ['nullable', 'string', 'max:20'],
            'emergency_contact' => ['nullable', 'string', 'max:30'],
            'current_address' => ['nullable', 'string'],
            'initial_meter_reading' => ['nullable', 'numeric', 'min:0'],
            'kyc_status' => ['required', 'string', 'in:PENDING,APPROVED,VERIFIED,REJECTED'],
            'rent_status' => ['required', 'string', 'in:PENDING,DUE,PAID,PARTIALLY_PAID,UNDER_VERIFICATION,OVERDUE,NOT_APPLICABLE,REJECTED'],
            'rent_balance_due' => ['nullable', 'numeric', 'min:0'],
            'deposit_balance_due' => ['nullable', 'numeric', 'min:0'],
            'monthly_rent' => ['nullable', 'numeric', 'min:0'],
            'stay_type' => ['nullable', 'string', 'in:MONTHLY,FIFTEEN_DAYS,DAILY'],
            'daily_rate' => ['nullable', 'numeric', 'min:0'],
            'security_deposit' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (empty($validated['branch_id'])) {
            $validated['branch_id'] = $student->branch_id;
        }

        $studentUpdateData = collect($validated)->except(['monthly_rent', 'security_deposit', 'room_id', 'bed_id'])->toArray();
        if (array_key_exists('aadhaar_number', $studentUpdateData)) {
            $studentUpdateData['aadhaar_number'] = (string) ($studentUpdateData['aadhaar_number'] ?? '');
        }

        $targetBedId = $request->filled('bed_id') ? (int) $request->input('bed_id') : null;
        if ($targetBedId && $targetBedId !== (int) $student->bed_id) {
            $newBed = Bed::with('room')->findOrFail($targetBedId);
            if (!$newBed->room || (int) $newBed->room->branch_id !== (int) $validated['branch_id']) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Selected bed does not belong to the selected PG branch.',
                ], 422);
            }
            $occupiedByOther = Student::where('bed_id', $newBed->id)
                ->where('id', '!=', $student->id)
                ->whereNotIn('status', ['EXITED', 'VACATED', 'REJECTED'])
                ->exists();
            if ($occupiedByOther || strtoupper((string) $newBed->status) === 'MAINTENANCE') {
                return response()->json([
                    'status' => 'error',
                    'message' => "Bed {$newBed->bed_code} is already occupied or under maintenance.",
                ], 422);
            }

            DB::transaction(function () use ($student, $studentUpdateData, $newBed) {
                app(\App\Services\RoomService::class)->releasePreviousBedForStudent($student, (int) $newBed->id);

                $studentUpdateData['room_id'] = $newBed->room_id;
                $studentUpdateData['bed_id'] = $newBed->id;
                $student->update($studentUpdateData);

                $newBed->update(['status' => 'OCCUPIED']);
                if ($newBed->room && $newBed->room->status !== 'MAINTENANCE') {
                    $availCount = Bed::where('room_id', $newBed->room_id)->where('status', 'AVAILABLE')->count();
                    $newBed->room->update(['status' => $availCount === 0 ? 'FULL' : 'AVAILABLE']);
                }

                \App\Models\RoomAllocation::updateOrCreate(
                    ['student_id' => $student->id, 'bed_id' => $newBed->id],
                    [
                        'branch_id' => $student->branch_id,
                        'room_id' => $newBed->room_id,
                        'start_date' => now()->toDateString(),
                        'end_date' => null,
                        'monthly_rent' => $newBed->monthly_rent,
                        'security_deposit' => $newBed->security_deposit,
                        'status' => 'ACTIVE',
                        'allocated_by' => auth()->id(),
                    ]
                );
            });
        } else {
            $student->update($studentUpdateData);
        }

        if ($request->filled('monthly_rent') || $request->filled('security_deposit')) {
            if ($student->bed) {
                $bedUpdate = [];
                if ($request->filled('monthly_rent')) {
                    $bedUpdate['monthly_rent'] = (float)$request->input('monthly_rent');
                }
                if ($request->filled('security_deposit')) {
                    $bedUpdate['security_deposit'] = (float)$request->input('security_deposit');
                }
                $student->bed->update($bedUpdate);
            }
            if ($alloc = $student->roomAllocations()->where('status', 'ACTIVE')->first()) {
                $allocUpdate = [];
                if ($request->filled('monthly_rent')) {
                    $allocUpdate['monthly_rent'] = (float)$request->input('monthly_rent');
                }
                if ($request->filled('security_deposit')) {
                    $allocUpdate['security_deposit'] = (float)$request->input('security_deposit');
                }
                $alloc->update($allocUpdate);
            }
        }

        if ($student->user) {
            $userUpdate = ['name' => $validated['full_name']];
            if (!empty($validated['email'])) {
                $userUpdate['email'] = $validated['email'];
            }
            if (!empty($validated['phone'])) {
                $userUpdate['phone'] = $validated['phone'];
            }
            $student->user->update($userUpdate);
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Updated Student: '.$student->full_name.' (ID: '.$student->id.')',
            'module' => 'STUDENT',
            'record_id' => $student->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Student record updated successfully.',
            'student' => $student,
        ]);
    }

    public function destroyStudent($id)
    {
        $student = Student::with(['room', 'bed', 'user'])->findOrFail($id);
        
        DB::transaction(function () use ($student) {
            $lastRoom = $student->room?->room_number ?? $student->last_room_number;
            $lastBed = $student->bed?->bed_code ?? $student->last_bed_code;

            $bedIdsToRelease = collect();
            if ($student->bed_id) {
                $bedIdsToRelease->push($student->bed_id);
            }

            $activeAllocs = RoomAllocation::where('student_id', $student->id)
                ->where('status', 'ACTIVE')
                ->get();
            foreach ($activeAllocs as $alloc) {
                if ($alloc->bed_id) {
                    $bedIdsToRelease->push($alloc->bed_id);
                }
                $alloc->update([
                    'status' => 'COMPLETED',
                    'end_date' => now()->toDateString(),
                ]);
            }

            $student->update([
                'room_id' => null,
                'bed_id' => null,
                'last_room_number' => $lastRoom,
                'last_bed_code' => $lastBed,
                'exit_date' => $student->exit_date ?? now()->toDateString(),
                'exit_reason' => $student->exit_reason ?? 'Archived by Admin',
            ]);

            foreach ($bedIdsToRelease->unique()->filter() as $bedId) {
                $otherOccupantExists = Student::where('bed_id', $bedId)
                    ->where('id', '!=', $student->id)
                    ->whereNotIn('status', ['REJECTED', 'EXITED'])
                    ->exists();
                if (!$otherOccupantExists) {
                    $bed = Bed::find($bedId);
                    if ($bed) {
                        $bed->update(['status' => 'AVAILABLE']);
                    }
                }
            }

            if ($student->user) {
                $student->user->tokens()->delete();
                $student->user->forceFill(['remember_token' => null])->save();
                $student->user->delete();
            }
            $student->delete();
        });

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Deleted Student: '.$student->full_name,
            'module' => 'STUDENT',
            'record_id' => $student->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Student record archived successfully.',
        ]);
    }

    public function finance()
    {
        $totalDepositsHeld = \App\Models\RoomAllocation::where('status', 'ACTIVE')->sum('security_deposit');
        if ($totalDepositsHeld == 0) {
            $totalDepositsHeld = \App\Models\Bed::where('status', 'OCCUPIED')->sum('security_deposit');
        }

        $financeSummary = [
            'total_collections_this_month' => '₹'.number_format(Payment::whereIn('status', ['PAID', 'VERIFIED'])->sum('amount')),
            'pending_rent_dues' => '₹'.number_format(Payment::where('status', 'PENDING')->sum('amount')),
            'total_security_deposits_held' => '₹'.number_format($totalDepositsHeld),
            'electricity_collections' => '₹'.number_format(ElectricityReading::where('status', 'APPROVED')->sum('total_amount')),
            'total_cash_in_hand' => '₹'.number_format(Payment::where('payment_mode', 'CASH')->whereIn('status', ['PAID', 'VERIFIED'])->sum('amount')),
        ];

        $subAdmins = User::where('role', 'SUB_ADMIN')->with('branches')->get();

        $managerCashLedger = $subAdmins->map(function ($subAdmin) {
            $branchIds = $subAdmin->branches->pluck('id');
            $cashPayments = Payment::with(['student', 'proof'])
                ->where('payment_mode', 'CASH')
                ->whereIn('branch_id', $branchIds)
                ->latest()
                ->get();

            $totalCash = $cashPayments->sum('amount');

            return [
                'manager_id' => $subAdmin->id,
                'manager_name' => $subAdmin->name,
                'manager_email' => $subAdmin->email,
                'branch_name' => $subAdmin->branches->first() ? $subAdmin->branches->first()->name : 'Unassigned',
                'total_cash_collected' => '₹'.number_format($totalCash),
                'total_cash_raw' => $totalCash,
                'transactions_count' => $cashPayments->count(),
                'recent_cash_entries' => $cashPayments->take(5)->map(function ($p) {
                    return [
                        'tx' => $p->tx_reference,
                        'student' => $p->student ? $p->student->full_name : 'Resident',
                        'amount' => '₹'.number_format($p->amount),
                        'date' => $p->created_at ? $p->created_at->format('d M Y, h:i A') : 'N/A',
                        'utr' => $p->proof ? $p->proof->utr_number : 'CASH',
                    ];
                }),
            ];
        });

        $formatUrl = function (?string $path) {
            if (!$path) return null;
            if (str_contains($path, 'Exception') || str_contains($path, 'Error') || str_contains($path, 'Failed') || str_contains($path, 'DioException')) return null;
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) return $path;
            $cleanPath = ltrim(str_replace('storage/', '', $path), '/');
            return asset('storage/' . $cleanPath);
        };

        $transactionsData = Payment::with(['student', 'branch', 'proof'])->latest()->get()->map(function ($payment) use ($formatUrl) {
            return [
                'id' => $payment->id,
                'tx_reference' => $payment->tx_reference,
                'student_name' => $payment->student ? $payment->student->full_name : 'Resident',
                'branch_name' => $payment->branch ? $payment->branch->name : 'N/A',
                'payment_type' => str_replace('_', ' ', ucwords(strtolower($payment->payment_type))),
                'amount_val' => $payment->amount,
                'amount' => '₹'.number_format($payment->amount),
                'payment_mode' => $payment->payment_mode ?? 'UPI',
                'utr' => $payment->payment_mode === 'CASH' ? 'N/A' : ($payment->proof ? $payment->proof->utr_number : 'N/A'),
                'proof_id' => $payment->proof?->id,
                'proof_image' => $this->formatPaymentProofUrl($payment->proof),
                'date' => $payment->payment_date ? \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') : 'N/A',
                'raw_date' => $payment->payment_date ? \Carbon\Carbon::parse($payment->payment_date)->format('Y-m-d') : '',
                'status' => $payment->status,
                'verified_at' => (($payment->status === 'VERIFIED' || $payment->status === 'PAID') && $payment->paid_at) ? $payment->paid_at->format('d M Y, h:i A') : 'N/A',
            ];
        });

        return view('super_admin.finance', compact('financeSummary', 'managerCashLedger'), ['transactions' => $transactionsData]);
    }

    public function updateTransaction(Request $request, $id)
    {
        $payment = Payment::findOrFail($id);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'payment_mode' => ['required', 'string'],
            'utr' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:PENDING,PAID,VERIFIED'],
        ]);

        DB::transaction(function () use ($payment, $validated) {
            $payment->update([
                'amount' => $validated['amount'],
                'due_date' => $validated['due_date'],
                'payment_mode' => $validated['payment_mode'],
                'status' => $validated['status'],
                'paid_at' => ($validated['status'] === 'VERIFIED' || $validated['status'] === 'PAID') ? ($payment->paid_at ?? now()) : null,
            ]);

            if ($payment->proof) {
                $payment->proof->update([
                    'utr_number' => $validated['utr'] ?? 'N/A',
                    'status' => $validated['status'] === 'VERIFIED' ? 'VERIFIED' : 'PENDING',
                ]);
            } else if ($validated['utr']) {
                PaymentProof::create([
                    'payment_id' => $payment->id,
                    'utr_number' => $validated['utr'],
                    'screenshot_path' => 'uploads/proofs/cash_receipt.png',
                    'status' => $validated['status'] === 'VERIFIED' ? 'VERIFIED' : 'PENDING',
                    'verified_by' => $validated['status'] === 'VERIFIED' ? Auth::id() : null,
                ]);
            }

            if ($student = $payment->student) {
                $student->update([
                    'rent_status' => $validated['status'] === 'VERIFIED' ? 'PAID' : 'PENDING',
                ]);
            }
        });

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Updated Payment ID: '.$payment->id,
            'module' => 'FINANCE',
            'record_id' => $payment->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Transaction record updated successfully.',
        ]);
    }

    public function destroyTransaction($id)
    {
        $payment = Payment::findOrFail($id);
        $payment->delete();

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Deleted Payment ID: '.$payment->id,
            'module' => 'FINANCE',
            'record_id' => $payment->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Transaction record deleted successfully.',
        ]);
    }

    public function toggleTransactionStatus(Request $request, $id)
    {
        $payment = Payment::findOrFail($id);
        
        $oldStatus = $payment->status;
        
        if ($oldStatus === 'PENDING') {
            $newStatus = 'VERIFIED';
        } elseif ($oldStatus === 'VERIFIED' || $oldStatus === 'PAID') {
            $newStatus = 'REJECTED';
        } else {
            $newStatus = 'PENDING';
        }

        DB::transaction(function () use ($payment, $newStatus) {
            $payment->update([
                'status' => $newStatus,
                'paid_at' => ($newStatus === 'VERIFIED') ? ($payment->paid_at ?? now()) : null,
            ]);

            if ($payment->proof) {
                $payment->proof->update([
                    'status' => $newStatus,
                    'verified_by' => $newStatus === 'VERIFIED' ? auth()->id() : null,
                ]);
            }

            if ($student = $payment->student) {
                $student->update([
                    'rent_status' => $newStatus === 'VERIFIED' ? 'PAID' : 'DUE',
                ]);
            }
        });

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Toggled Payment ID: '.$payment->id.' status from '.$oldStatus.' to '.$newStatus,
            'module' => 'FINANCE',
            'record_id' => $payment->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Status updated to ' . $newStatus,
            'new_status' => $newStatus,
            'verified_at' => $newStatus === 'VERIFIED' ? now()->format('d M Y, h:i A') : 'N/A'
        ]);
    }

    public function settings()
    {
        $auditLogs = AuditLog::with('user')->latest()->take(200)->get()->map(function ($log) {
            return [
                'id' => 'LOG-'.str_pad($log->id, 4, '0', STR_PAD_LEFT),
                'timestamp' => $log->created_at ? $log->created_at->format('d M Y H:i:s') : 'N/A',
                'user' => $log->user ? $log->user->name : 'System Auto',
                'action' => $log->action,
                'module' => $log->module ?? 'SYSTEM',
                'ip' => $log->ip_address ?? '127.0.0.1',
            ];
        });

        return view('super_admin.settings', compact('auditLogs'));
    }

    public function getSidebarCounts()
    {
        return response()->json([
            'pending_registrations' => \App\Models\RegistrationRequest::whereIn('status', ['PENDING', 'pending'])
                ->whereHas('student', fn ($sq) => $sq->whereNull('deleted_at'))
                ->count(),
            'pending_payments' => \App\Models\PaymentProof::whereIn('status', ['PENDING', 'pending'])->count(),
            'pending_complaints' => \App\Models\Complaint::whereNotIn('status', ['RESOLVED', 'CLOSED', 'Resolved', 'Solved'])->count(),
            'pending_password_resets' => \App\Models\PasswordResetRequest::where('status', 'PENDING')->count(),
        ]);
    }

    public function passwordRequests(Request $request)
    {
        $requests = PasswordResetRequest::with(['user', 'student.room', 'student.bed', 'branch', 'resolver'])
            ->latest()
            ->get();

        $allStudents = Student::with(['user', 'room', 'bed', 'branch'])
            ->where('status', 'APPROVED')
            ->orderBy('full_name')
            ->get();

        return view('super_admin.password_requests', compact('requests', 'allStudents'));
    }

    public function resetPasswordRequest($id, Request $request)
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:6'],
        ]);

        $resetReq = PasswordResetRequest::with(['user', 'student'])->findOrFail($id);

        $user = $resetReq->user;
        $user->password = Hash::make($validated['new_password']);
        $user->tokens()->delete();
        $user->save();

        $resetReq->update([
            'status' => 'RESOLVED',
            'resolved_by' => Auth::id(),
            'resolved_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Super Admin reset student password via request ID: '.$resetReq->id.' for User: '.$user->name.' ('.$user->phone.')',
            'module' => 'RESIDENT_SECURITY',
            'record_id' => $user->id,
            'ip_address' => request()->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Password updated successfully.',
                'new_password' => $validated['new_password'],
                'user_name' => $user->name,
                'phone' => $user->phone,
            ]);
        }

        return back()->with('success', "Password for {$user->name} ({$user->phone}) has been updated to: {$validated['new_password']}");
    }

    public function directResetPassword($studentId, Request $request)
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:6'],
        ]);

        $student = Student::with('user')->findOrFail($studentId);

        $last10 = $student->phone ? substr(preg_replace('/[^0-9]/', '', $student->phone), -10) : null;

        $matchingUsers = collect();
        if ($student->user && $student->user->role === 'STUDENT') {
            $matchingUsers->push($student->user);
        }
        if ($last10) {
            $byPhone = User::where('role', 'STUDENT')
                ->whereRaw('SUBSTR(REPLACE(REPLACE(REPLACE(phone, "+", ""), " ", ""), "-", ""), -10) = ?', [$last10])
                ->get();
            $matchingUsers = $matchingUsers->merge($byPhone);
        }
        if ($student->email) {
            $byEmail = User::where('role', 'STUDENT')->where('email', $student->email)->get();
            $matchingUsers = $matchingUsers->merge($byEmail);
        }
        $matchingUsers = $matchingUsers->unique('id');

        if ($matchingUsers->isEmpty()) {
            $user = User::create([
                'name' => $student->full_name,
                'email' => $student->email ?: ($student->phone . '@rudrapg.com'),
                'phone' => $student->phone,
                'password' => Hash::make($validated['new_password']),
                'role' => 'STUDENT',
                'status' => 'ACTIVE',
            ]);
            $student->user_id = $user->id;
            $student->save();
        } else {
            $primaryUser = $matchingUsers->firstWhere('id', $student->user_id) 
                        ?? $matchingUsers->firstWhere('role', 'STUDENT') 
                        ?? $matchingUsers->first();

            if ($student->user_id !== $primaryUser->id) {
                $student->user_id = $primaryUser->id;
                $student->save();
            }

            if (str_contains(strtolower($primaryUser->name), 'demo') || str_contains(strtolower($primaryUser->email), 'demo')) {
                $primaryUser->name = $student->full_name;
                if ($student->email && !str_contains($student->email, 'demo')) {
                    $primaryUser->email = $student->email;
                }
            }

            foreach ($matchingUsers as $u) {
                $u->password = Hash::make($validated['new_password']);
                $u->status = 'ACTIVE';
                $u->tokens()->delete();
                $u->save();
            }
            $user = $primaryUser;
        }

        $pendingReq = PasswordResetRequest::where('user_id', $user->id)
            ->where('status', 'PENDING')
            ->first();

        if ($pendingReq) {
            $pendingReq->update([
                'status' => 'RESOLVED',
                'resolved_by' => Auth::id(),
                'resolved_at' => now(),
                'notes' => 'Resolved directly by ' . Auth::user()->name,
            ]);
        } else {
            PasswordResetRequest::create([
                'user_id' => $user->id,
                'student_id' => $student->id,
                'branch_id' => $student->branch_id,
                'phone' => $user->phone ?? $student->phone,
                'status' => 'RESOLVED',
                'notes' => 'Direct password update by ' . Auth::user()->name,
                'resolved_by' => Auth::id(),
                'resolved_at' => now(),
            ]);
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Super Admin direct reset student password for: '.$user->name.' ('.$user->phone.')',
            'module' => 'RESIDENT_SECURITY',
            'record_id' => $user->id,
            'ip_address' => request()->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Password updated successfully.',
                'new_password' => $validated['new_password'],
                'user_name' => $user->name,
                'phone' => $user->phone,
            ]);
        }

        return back()->with('success', "Password for {$user->name} ({$user->phone}) has been updated to: {$validated['new_password']}");
    }

    protected function storedFileExists(?string $path): bool
    {
        if (!$path || str_contains($path, 'Exception') || str_contains($path, 'Error') || str_contains($path, 'Failed') || str_contains($path, 'DioException')) {
            return false;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return true;
        }
        $cleanPath = ltrim(str_replace('storage/', '', $path), '/');
        if ($cleanPath === '' || str_contains($cleanPath, '..')) {
            return false;
        }
        return \Illuminate\Support\Facades\Storage::disk('local')->exists($cleanPath)
            || \Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath);
    }

    protected function findSecondaryIdDocument($documents): ?StudentDocument
    {
        if (!$documents) {
            return null;
        }
        return $documents->first(function ($doc) {
            return in_array($doc->doc_type, ['PAN_CARD', 'ELECTION_CARD', 'DRIVING_LICENSE', 'AADHAAR_CARD'], true);
        });
    }

    protected function formatSecondaryIdLabel(?StudentDocument $doc): string
    {
        return match ($doc?->doc_type) {
            'ELECTION_CARD' => 'Election Card (Voter ID)',
            'DRIVING_LICENSE' => 'Driving License (DL)',
            'AADHAAR_CARD' => 'Aadhaar Card',
            'PAN_CARD' => 'PAN Card',
            default => 'PAN / Election Card / DL',
        };
    }

    protected function formatDocumentUrl(?StudentDocument $doc, string $docType = ''): ?string
    {
        if ($doc && $this->storedFileExists($doc->file_path)) {
            if (str_starts_with($doc->file_path, 'http://') || str_starts_with($doc->file_path, 'https://')) {
                return $doc->file_path;
            }
            return route('sub_admin.documents.view', ['id' => $doc->id]);
        }
        if ($docType === 'PROFILE_PHOTO') {
            return 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=400';
        }
        return null;
    }

    protected function formatPaymentProofUrl(?PaymentProof $proof): ?string
    {
        if (!$proof || !$this->storedFileExists($proof->screenshot_path)) {
            return null;
        }
        if (str_starts_with($proof->screenshot_path, 'http://') || str_starts_with($proof->screenshot_path, 'https://')) {
            return $proof->screenshot_path;
        }
        return route('sub_admin.payment_proofs.view', ['id' => $proof->id]);
    }

    protected function formatStorageUrl(?string $path, string $docType = ''): ?string
    {
        if (!$path || str_contains($path, 'Exception') || str_contains($path, 'Error') || str_contains($path, 'Failed') || str_contains($path, 'DioException')) {
            if ($docType === 'PROFILE_PHOTO') return 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=400';
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) return $path;
        $cleanPath = ltrim(str_replace('storage/', '', $path), '/');
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
            return asset('storage/' . $cleanPath);
        }
        return null;
    }

    public function leftResidents(Request $request)
    {
        $query = Student::withTrashed()
            ->with(['branch', 'room', 'bed', 'documents', 'vacatedByUser', 'roomAllocations' => function ($q) {
                $q->latest();
            }])
            ->where(function ($q) {
                $q->where('status', 'EXITED')
                  ->orWhereNotNull('exit_date')
                  ->orWhereNotNull('deleted_at');
            });

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->input('branch_id'));
        }

        if ($request->filled('reason')) {
            $query->where('exit_reason', $request->input('reason'));
        }

        if ($request->filled('deposit_status')) {
            $query->where('deposit_refund_status', $request->input('deposit_status'));
        }

        $exitedStudents = $query->latest('exit_date')->latest('updated_at')->get();

        $leftResidentsData = $exitedStudents->map(function ($student) {
            $profilePhotoDoc = $student->documents->firstWhere('doc_type', 'PROFILE_PHOTO');
            $aadhaarFrontDoc = $student->documents->firstWhere('doc_type', 'AADHAAR_FRONT');
            $aadhaarBackDoc = $student->documents->firstWhere('doc_type', 'AADHAAR_BACK');
            $panCardDoc = $this->findSecondaryIdDocument($student->documents);

            $exitDate = $student->exit_date ?? ($student->deleted_at ? Carbon::parse($student->deleted_at)->toDateString() : null);
            $joiningDate = $student->joining_date;

            $stayDuration = 'N/A';
            if ($joiningDate && $exitDate) {
                $jDate = Carbon::parse($joiningDate);
                $eDate = Carbon::parse($exitDate);
                $diffDays = $jDate->diffInDays($eDate);
                $diffMonths = $jDate->diffInMonths($eDate);
                if ($diffMonths >= 1) {
                    $remDays = $diffDays % 30;
                    $stayDuration = $diffMonths . ' mo' . ($remDays > 0 ? " {$remDays} d" : '');
                } else {
                    $stayDuration = $diffDays . ' days';
                }
            }

            return [
                'db_id' => $student->id,
                'app_reference' => $student->app_reference ?? ('REG-'.str_pad($student->id, 4, '0', STR_PAD_LEFT)),
                'full_name' => $student->full_name,
                'phone' => $student->phone,
                'email' => $student->email ?? 'N/A',
                'branch_id' => $student->branch_id,
                'branch_name' => $student->branch?->name ?? 'N/A',
                'room_number' => $student->last_room_number ?? ($student->room?->room_number ?? 'N/A'),
                'bed_code' => $student->last_bed_code ?? ($student->bed?->bed_code ?? 'N/A'),
                'joining_date' => $student->joining_date ? $student->joining_date->format('d M Y') : 'N/A',
                'raw_joining_date' => $student->joining_date ? $student->joining_date->format('Y-m-d') : '',
                'exit_date' => $exitDate ? Carbon::parse($exitDate)->format('d M Y') : 'N/A',
                'raw_exit_date' => $exitDate ? Carbon::parse($exitDate)->format('Y-m-d') : '',
                'stay_duration' => $stayDuration,
                'exit_reason' => $student->exit_reason ?? 'Relocated / Left PG',
                'exit_remarks' => $student->exit_remarks ?? 'No remarks recorded',
                'deposit_refund_status' => $student->deposit_refund_status ?? ($student->deposit_status === 'REFUNDED' ? 'REFUNDED' : 'PENDING'),
                'deposit_refund_amount' => (float)($student->deposit_refund_amount ?? 0),
                'formatted_refund_amount' => '₹' . number_format((float)($student->deposit_refund_amount ?? 0)),
                'deposit_refund_date' => $student->deposit_refund_date ? $student->deposit_refund_date->format('d M Y') : 'N/A',
                'deposit_refund_reference' => $student->deposit_refund_reference ?? 'N/A',
                'vacated_by_name' => $student->vacatedByUser?->name ?? 'Admin / Staff',
                'parent_name' => $student->parent_name ?? 'N/A',
                'parent_phone' => $student->parent_phone ?? 'N/A',
                'emergency_contact' => $student->emergency_contact ?? 'N/A',
                'current_address' => $student->current_address ?? 'N/A',
                'aadhaar_number' => $student->aadhaar_number ?? 'N/A',
                'pan_number' => $student->pan_number ?? 'N/A',
                'secondary_id_type' => $panCardDoc?->doc_type,
                'secondary_id_label' => $this->formatSecondaryIdLabel($panCardDoc),
                'rent_balance_due' => (float)($student->rent_balance_due ?? 0),
                'deposit_balance_due' => (float)($student->deposit_balance_due ?? 0),
                'profile_photo' => $this->formatDocumentUrl($profilePhotoDoc, 'PROFILE_PHOTO'),
                'aadhaar_front' => $this->formatDocumentUrl($aadhaarFrontDoc, 'AADHAAR_FRONT'),
                'aadhaar_back' => $this->formatDocumentUrl($aadhaarBackDoc, 'AADHAAR_BACK'),
                'pan_card' => $this->formatDocumentUrl($panCardDoc, $panCardDoc?->doc_type ?? 'PAN_CARD'),
                'is_deleted' => $student->trashed(),
            ];
        });

        $totalLeft = $exitedStudents->count();
        $totalRefunded = $exitedStudents->where('deposit_refund_status', 'REFUNDED')->sum('deposit_refund_amount');
        $pendingRefunds = $exitedStudents->where('deposit_refund_status', 'PENDING')->count();

        $activeStudents = Student::where('status', 'APPROVED')->with(['branch', 'room', 'bed'])->orderBy('full_name')->get();
        $allBranches = Branch::all();

        return view('super_admin.left_residents', [
            'leftResidents' => $leftResidentsData,
            'totalLeft' => $totalLeft,
            'totalRefunded' => $totalRefunded,
            'pendingRefunds' => $pendingRefunds,
            'activeStudents' => $activeStudents,
            'allBranches' => $allBranches,
        ]);
    }

    public function vacateStudent(Request $request, $id)
    {
        $student = Student::withTrashed()->findOrFail($id);

        $validated = $request->validate([
            'exit_date' => ['required', 'date'],
            'exit_reason' => ['required', 'string', 'max:255'],
            'exit_remarks' => ['nullable', 'string', 'max:1000'],
            'deposit_refund_status' => ['required', 'string', 'in:REFUNDED,PENDING,ADJUSTED,FORFEITED,PARTIAL'],
            'deposit_refund_amount' => ['nullable', 'numeric', 'min:0'],
            'deposit_refund_reference' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($student, $validated) {
            $lastRoom = $student->room?->room_number ?? $student->last_room_number;
            $lastBed = $student->bed?->bed_code ?? $student->last_bed_code;

            if ($student->bed_id) {
                $bed = Bed::find($student->bed_id);
                if ($bed) {
                    $bed->update(['status' => 'AVAILABLE']);
                }
            }

            $activeAlloc = RoomAllocation::where('student_id', $student->id)->where('status', 'ACTIVE')->first();
            if ($activeAlloc) {
                $activeAlloc->update([
                    'status' => 'COMPLETED',
                    'end_date' => $validated['exit_date'],
                ]);
            }

            $refundDate = ($validated['deposit_refund_status'] === 'REFUNDED') ? $validated['exit_date'] : null;

            $student->update([
                'status' => 'EXITED',
                'room_id' => null,
                'bed_id' => null,
                'last_room_number' => $lastRoom,
                'last_bed_code' => $lastBed,
                'exit_date' => $validated['exit_date'],
                'exit_reason' => $validated['exit_reason'],
                'exit_remarks' => $validated['exit_remarks'] ?? null,
                'deposit_refund_status' => $validated['deposit_refund_status'],
                'deposit_refund_amount' => $validated['deposit_refund_amount'] ?? 0.00,
                'deposit_refund_date' => $refundDate,
                'deposit_refund_reference' => $validated['deposit_refund_reference'] ?? null,
                'vacated_by' => Auth::id(),
            ]);

            if ($student->user) {
                $student->user->tokens()->delete();
            }
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Super Admin Vacated / Left PG: '.$student->full_name.' (Room '.$student->last_room_number.' Bed '.$student->last_bed_code.'). Reason: '.$validated['exit_reason'],
            'module' => 'RESIDENT_EXIT',
            'record_id' => $student->id,
            'ip_address' => request()->ip(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Resident successfully marked as Left PG and bed freed up.',
            ]);
        }

        return back()->with('success', 'Resident successfully marked as Left PG and bed freed up.');
    }

    public function updateExitSettlement(Request $request, $id)
    {
        $student = Student::withTrashed()->findOrFail($id);

        $validated = $request->validate([
            'deposit_refund_status' => ['required', 'string', 'in:REFUNDED,PENDING,ADJUSTED,FORFEITED,PARTIAL'],
            'deposit_refund_amount' => ['nullable', 'numeric', 'min:0'],
            'deposit_refund_reference' => ['nullable', 'string', 'max:255'],
            'deposit_refund_date' => ['nullable', 'date'],
            'exit_remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $student->update([
            'deposit_refund_status' => $validated['deposit_refund_status'],
            'deposit_refund_amount' => $validated['deposit_refund_amount'] ?? $student->deposit_refund_amount,
            'deposit_refund_reference' => $validated['deposit_refund_reference'] ?? $student->deposit_refund_reference,
            'deposit_refund_date' => $validated['deposit_refund_date'] ?? ($validated['deposit_refund_status'] === 'REFUNDED' ? now()->toDateString() : null),
            'exit_remarks' => $validated['exit_remarks'] ?? $student->exit_remarks,
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Super Admin Updated Exit Settlement for '.$student->full_name.' (Status: '.$validated['deposit_refund_status'].', Amount: ₹'.$student->deposit_refund_amount.')',
            'module' => 'RESIDENT_EXIT',
            'record_id' => $student->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Deposit refund and exit settlement updated successfully.',
        ]);
    }

    public function updateLeftResident(Request $request, $id)
    {
        $student = Student::withTrashed()->findOrFail($id);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'joining_date' => ['nullable', 'date'],
            'exit_date' => ['nullable', 'date'],
            'exit_reason' => ['nullable', 'string', 'max:255'],
            'exit_remarks' => ['nullable', 'string', 'max:1000'],
            'deposit_refund_status' => ['required', 'string', 'in:REFUNDED,PENDING,ADJUSTED,FORFEITED,PARTIAL'],
            'deposit_refund_amount' => ['nullable', 'numeric', 'min:0'],
            'deposit_refund_reference' => ['nullable', 'string', 'max:255'],
            'deposit_refund_date' => ['nullable', 'date'],
            'aadhaar_number' => ['nullable', 'string', 'max:30'],
            'pan_number' => ['nullable', 'string', 'max:40'],
            'parent_name' => ['nullable', 'string', 'max:255'],
            'parent_phone' => ['nullable', 'string', 'max:20'],
            'emergency_contact' => ['nullable', 'string', 'max:30'],
            'current_address' => ['nullable', 'string'],
        ]);

        $validated['aadhaar_number'] = (string) ($validated['aadhaar_number'] ?? '');
        $validated['deposit_refund_amount'] = (float) ($validated['deposit_refund_amount'] ?? 0);

        DB::transaction(function () use ($student, $validated) {
            $student->update($validated);

            if ($student->user) {
                $userUpdate = ['name' => $validated['full_name']];
                if (!empty($validated['email'])) {
                    $userUpdate['email'] = $validated['email'];
                }
                if (!empty($validated['phone'])) {
                    $userUpdate['phone'] = $validated['phone'];
                }
                $student->user->update($userUpdate);
            }
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Super Admin Edited Exited Resident: '.$student->full_name.' (ID: '.$student->id.')',
            'module' => 'RESIDENT_EXIT',
            'record_id' => $student->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Exited resident details updated successfully.',
        ]);
    }

    public function reinstateStudent(Request $request, $id)
    {
        $student = Student::withTrashed()->findOrFail($id);

        DB::transaction(function () use ($student) {
            if ($student->trashed()) {
                $student->restore();
            }
            if ($student->user_id) {
                $linkedUser = User::withTrashed()->find($student->user_id);
                if ($linkedUser && $linkedUser->trashed()) {
                    $linkedUser->restore();
                }
            }
            $student->update([
                'status' => 'APPROVED',
                'exit_date' => null,
                'exit_reason' => null,
                'exit_remarks' => null,
                'deposit_refund_status' => 'PENDING',
                'vacated_by' => null,
            ]);
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Super Admin Reinstated Exited Resident back to Active: '.$student->full_name,
            'module' => 'RESIDENT_EXIT',
            'record_id' => $student->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Resident successfully reinstated back to Active status.',
        ]);
    }

    public function sessions(Request $request, SessionMonitorService $monitor)
    {
        $payload = $monitor->buildSessionsPayload($request);
        $currentSessionId = $request->hasSession() ? $request->session()->getId() : '';
        $currentSessionRef = $currentSessionId !== '' ? $monitor->hashSessionRef($currentSessionId) : '';

        return response()
            ->view('super_admin.sessions', [
                'summary' => $payload['summary'],
                'usersSessions' => $payload['users'],
                'activeSessions' => $payload['sessions'],
                'initialDataHash' => $payload['data_hash'] ?? '',
                'currentSessionRef' => $currentSessionRef,
                'reverbConfig' => $monitor->getClientReverbConfig(),
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->header('Pragma', 'no-cache');
    }

    public function sessionsData(Request $request, SessionMonitorService $monitor)
    {
        $payload = $monitor->buildSessionsPayload($request);
        $clientHash = trim((string) $request->query('hash', ''));
        $currentHash = (string) ($payload['data_hash'] ?? '');

        if ($clientHash !== '' && $currentHash !== '' && hash_equals($currentHash, $clientHash)) {
            return response()->json([
                'status' => 'success',
                'unchanged' => true,
                'data_hash' => $currentHash,
                'server_time_ist' => $payload['summary']['server_time_ist'] ?? now()->timezone('Asia/Kolkata')->format('d M Y, h:i:s A') . ' IST',
            ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
              ->header('Pragma', 'no-cache');
        }

        return response()->json([
            'status' => 'success',
            'unchanged' => false,
            'data_hash' => $currentHash,
            'data' => $payload,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, private')
          ->header('Pragma', 'no-cache');
    }

    public function killSession(Request $request, SessionMonitorService $monitor)
    {
        $validated = $request->validate([
            'session_type' => ['required', 'string', 'in:web,api'],
            'session_ref' => ['required', 'string', 'max:128'],
        ]);

        $type = $validated['session_type'];
        $ref = $validated['session_ref'];

        if ($type === 'web') {
            $currentSessionId = $request->hasSession() ? $request->session()->getId() : null;
            $webData = $monitor->collectActiveWebSessions($currentSessionId, $request);
            $matched = null;
            foreach ($webData['sessions'] as $ws) {
                if (hash_equals($ws['session_ref'], $ref)) {
                    $matched = $ws;
                    break;
                }
            }

            if (!$matched) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Session was already expired or terminated.',
                    'data' => $monitor->buildSessionsPayload($request),
                ], 404);
            }

            if (!empty($matched['is_current'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cannot kill your own current browser session. Use Logout instead.',
                ], 422);
            }

            $deleted = $monitor->deleteWebSessionByRawId($matched['raw_id']);
            if (!$deleted) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed to terminate web session.',
                ], 500);
            }

            $targetUser = User::withTrashed()->find($matched['user_id']);
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'Killed Web Session (' . $matched['display_id'] . ') for ' . ($targetUser ? $targetUser->name . ' (' . $targetUser->email . ')' : 'User #' . $matched['user_id']),
                'module' => 'SECURITY',
                'record_id' => $matched['user_id'],
                'ip_address' => $request->ip(),
            ]);

            $freshPayload = $monitor->buildSessionsPayload($request);
            $monitor->broadcastSnapshot($freshPayload);

            return response()->json([
                'status' => 'success',
                'message' => 'Web session terminated successfully (no user data affected).',
                'data' => $freshPayload,
            ]);
        }

        if (!ctype_digit($ref) || (int) $ref <= 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid API token identifier.',
            ], 422);
        }

        $tokenId = (int) $ref;
        $tokenRow = DB::table('personal_access_tokens')->where('id', $tokenId)->first();
        if (!$tokenRow) {
            return response()->json([
                'status' => 'error',
                'message' => 'API session token was already revoked.',
                'data' => $monitor->buildSessionsPayload($request),
            ], 404);
        }

        DB::table('personal_access_tokens')->where('id', $tokenId)->delete();
        $targetUser = User::withTrashed()->find($tokenRow->tokenable_id);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Killed Mobile/API Token #' . $tokenId . ' for ' . ($targetUser ? $targetUser->name . ' (' . ($targetUser->phone ?: $targetUser->email) . ')' : 'User #' . $tokenRow->tokenable_id),
            'module' => 'SECURITY',
            'record_id' => $tokenRow->tokenable_id,
            'ip_address' => $request->ip(),
        ]);

        $freshPayload = $monitor->buildSessionsPayload($request);
        $monitor->broadcastSnapshot($freshPayload);

        return response()->json([
            'status' => 'success',
            'message' => 'Mobile/API session terminated successfully (no user data affected).',
            'data' => $freshPayload,
        ]);
    }

    public function logoutUserSessions(Request $request, $id, SessionMonitorService $monitor)
    {
        $targetUser = User::withTrashed()->findOrFail($id);
        $currentSessionId = $request->hasSession() ? $request->session()->getId() : null;
        $isSelf = (int) $targetUser->id === (int) auth()->id();

        $webKilled = 0;
        $webData = $monitor->collectActiveWebSessions($currentSessionId, $request);
        foreach ($webData['sessions'] as $ws) {
            if ((int) $ws['user_id'] !== (int) $targetUser->id) {
                continue;
            }
            if (!empty($ws['is_current'])) {
                continue;
            }
            if ($monitor->deleteWebSessionByRawId($ws['raw_id'])) {
                $webKilled++;
            }
        }

        $apiKilled = DB::table('personal_access_tokens')
            ->where('tokenable_id', $targetUser->id)
            ->delete();

        $rememberCleared = false;
        if (!empty($targetUser->remember_token)) {
            $targetUser->forceFill([
                'remember_token' => $isSelf ? Str::random(60) : null,
            ])->save();
            $rememberCleared = true;
        }

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'Logged out all sessions for ' . $targetUser->name . ' (ID #' . $targetUser->id . ') — Web killed: ' . $webKilled . ', API tokens revoked: ' . $apiKilled . ($rememberCleared ? ', Remember-Me invalidated' : ''),
            'module' => 'SECURITY',
            'record_id' => $targetUser->id,
            'ip_address' => $request->ip(),
        ]);

        $msg = $isSelf
            ? "Logged out all other devices for {$targetUser->name} ({$webKilled} web, {$apiKilled} app/API). Your current session remains active."
            : "Logged out {$targetUser->name} from all devices ({$webKilled} web, {$apiKilled} app/API).";

        $freshPayload = $monitor->buildSessionsPayload($request);
        $monitor->broadcastSnapshot($freshPayload);

        return response()->json([
            'status' => 'success',
            'message' => $msg,
            'web_killed' => $webKilled,
            'api_killed' => $apiKilled,
            'remember_cleared' => $rememberCleared,
            'data' => $freshPayload,
        ]);
    }

    public function termsConditions()
    {
        \App\Models\TermsCondition::seedDefaultsIfEmpty();
        $terms = \App\Models\TermsCondition::whereIn('language', ['en', 'hi', 'gu'])->get()->keyBy('language');
        return view('admin.terms_conditions', [
            'terms' => $terms,
            'layout' => 'layouts.admin',
            'updateRoute' => route('super_admin.terms_conditions.update'),
        ]);
    }

    public function updateTermsConditions(Request $request)
    {
        $validated = $request->validate([
            'en_title' => ['required', 'string', 'max:255'],
            'en_content' => ['required', 'string'],
            'hi_title' => ['required', 'string', 'max:255'],
            'hi_content' => ['required', 'string'],
            'gu_title' => ['required', 'string', 'max:255'],
            'gu_content' => ['required', 'string'],
        ]);

        foreach (['en', 'hi', 'gu'] as $lang) {
            \App\Models\TermsCondition::updateOrCreate(
                ['language' => $lang],
                [
                    'title' => $validated["{$lang}_title"],
                    'content' => $validated["{$lang}_content"],
                    'updated_by' => Auth::id(),
                ]
            );
        }

        return back()->with('success', 'Terms & Conditions updated successfully for English, Hindi, and Gujarati.');
    }

    public function dailySummary(Request $request)
    {
        $date = $request->input('date', now()->toDateString());
        $branches = Branch::orderBy('name')->get();

        $rows = $branches->map(function ($b) use ($date) {
            $totalBoys = Student::where('branch_id', $b->id)->whereNotIn('status', ['EXITED', 'VACATED', 'REJECTED'])->count();
            $emptyBeds = Bed::whereHas('room', fn ($q) => $q->where('branch_id', $b->id))
                ->where('status', 'AVAILABLE')
                ->count();
            $cash = Payment::where('branch_id', $b->id)
                ->whereDate('payment_date', $date)
                ->whereIn('status', ['VERIFIED', 'APPROVED', 'PAID'])
                ->where('payment_mode', 'CASH')
                ->sum('amount');
            $online = Payment::where('branch_id', $b->id)
                ->whereDate('payment_date', $date)
                ->whereIn('status', ['VERIFIED', 'APPROVED', 'PAID'])
                ->where('payment_mode', '!=', 'CASH')
                ->sum('amount');
            $depositReturn = Student::where('branch_id', $b->id)
                ->where('deposit_refund_status', 'REFUNDED')
                ->whereDate('updated_at', $date)
                ->sum('deposit_refund_amount');

            return [
                'id' => $b->id,
                'name' => $b->name,
                'code' => $b->code,
                'total_boys' => $totalBoys,
                'cash' => (float) $cash,
                'online' => (float) $online,
                'deposit_return' => (float) $depositReturn,
                'empty_beds' => $emptyBeds,
            ];
        });

        $totals = [
            'total_boys' => $rows->sum('total_boys'),
            'cash' => $rows->sum('cash'),
            'online' => $rows->sum('online'),
            'deposit_return' => $rows->sum('deposit_return'),
            'empty_beds' => $rows->sum('empty_beds'),
        ];

        return view('admin.daily_summary', [
            'date' => $date,
            'rows' => $rows,
            'totals' => $totals,
            'routeName' => 'super_admin.daily_summary',
        ]);
    }

    public function inquiries()
    {
        $branches = Branch::orderBy('name')->get();
        $inquiries = \App\Models\Inquiry::with(['branch', 'followUps'])->latest('inquiry_at')->get();
        $deposits = Student::with('branch')
            ->whereIn('status', ['EXITED', 'VACATED'])
            ->latest('updated_at')
            ->take(50)
            ->get();

        return view('admin.inquiries', [
            'branches' => $branches,
            'inquiries' => $inquiries,
            'deposits' => $deposits,
            'storeRoute' => route('super_admin.inquiries.store'),
            'followUpRoutePrefix' => url('/super-admin/inquiries'),
        ]);
    }

    public function storeInquiry(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'prospect_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'source' => ['required', 'string', 'in:WALK_IN,CALL,WHATSAPP'],
            'inquiry_at' => ['required', 'date'],
            'next_follow_up_at' => ['nullable', 'date'],
            'status' => ['required', 'string', 'in:HOT,FOLLOW_UP,CONVERTED,CLOSED'],
            'notes' => ['nullable', 'string'],
        ]);

        \App\Models\Inquiry::create([
            ...$validated,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Inquiry recorded successfully.');
    }

    public function storeInquiryFollowUp(Request $request, $id)
    {
        $inquiry = \App\Models\Inquiry::findOrFail($id);
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:HOT,FOLLOW_UP,CONVERTED,CLOSED'],
            'next_follow_up_at' => ['nullable', 'date'],
            'remarks' => ['required', 'string'],
        ]);

        \App\Models\InquiryFollowUp::create([
            'inquiry_id' => $inquiry->id,
            'followed_up_at' => now(),
            'next_follow_up_at' => $validated['next_follow_up_at'] ?? null,
            'status' => $validated['status'],
            'remarks' => $validated['remarks'],
            'created_by' => Auth::id(),
        ]);

        $inquiry->update([
            'status' => $validated['status'],
            'next_follow_up_at' => $validated['next_follow_up_at'] ?? $inquiry->next_follow_up_at,
        ]);

        return back()->with('success', 'Follow-up logged successfully.');
    }

    public function acBills()
    {
        $branches = Branch::orderBy('name')->get();
        $rooms = Room::with('branch')->orderBy('room_number')->get();
        $readings = \App\Models\AcMeterReading::with(['branch', 'room'])->latest()->get();

        return view('admin.ac_bills', [
            'branches' => $branches,
            'rooms' => $rooms,
            'readings' => $readings,
            'storeRoute' => route('super_admin.ac_bills.store'),
            'payRoutePrefix' => url('/super-admin/ac-bills'),
        ]);
    }

    public function storeAcBill(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'room_id' => ['required', 'exists:rooms,id'],
            'billing_month' => ['required', 'string', 'max:20'],
            'prev_reading' => ['required', 'numeric', 'min:0'],
            'curr_reading' => ['required', 'numeric', 'gte:prev_reading'],
            'rate_per_unit' => ['required', 'numeric', 'min:0'],
        ]);

        $units = (float) $validated['curr_reading'] - (float) $validated['prev_reading'];
        $totalAmount = round($units * (float) $validated['rate_per_unit'], 2);
        $residentCount = max(1, Student::where('room_id', $validated['room_id'])
            ->whereNotIn('status', ['EXITED', 'VACATED', 'REJECTED'])
            ->count());
        $perPerson = round($totalAmount / $residentCount, 2);

        \App\Models\AcMeterReading::create([
            'branch_id' => $validated['branch_id'],
            'room_id' => $validated['room_id'],
            'billing_month' => $validated['billing_month'],
            'prev_reading' => $validated['prev_reading'],
            'curr_reading' => $validated['curr_reading'],
            'units' => $units,
            'rate_per_unit' => $validated['rate_per_unit'],
            'total_amount' => $totalAmount,
            'resident_count' => $residentCount,
            'per_person_amount' => $perPerson,
            'paid_amount' => 0,
            'pending_amount' => $totalAmount,
            'status' => $totalAmount > 0 ? 'PENDING' : 'PAID',
            'recorded_by' => Auth::id(),
        ]);

        return back()->with('success', 'AC meter reading recorded and split across residents.');
    }

    public function payAcBill(Request $request, $id)
    {
        $reading = \App\Models\AcMeterReading::findOrFail($id);
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        $newPaid = min($reading->total_amount, $reading->paid_amount + (float) $validated['amount']);
        $pending = max(0, $reading->total_amount - $newPaid);

        $reading->update([
            'paid_amount' => $newPaid,
            'pending_amount' => $pending,
            'status' => $pending <= 0 ? 'PAID' : 'PARTIAL',
        ]);

        return back()->with('success', 'AC bill payment recorded.');
    }
}
