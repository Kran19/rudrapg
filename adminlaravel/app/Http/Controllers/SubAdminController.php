<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Bed;
use App\Models\Branch;
use App\Models\Complaint;
use App\Models\ElectricityReading;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Models\RegistrationRequest;
use App\Models\Room;
use App\Models\RoomAllocation;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SubAdminController extends Controller
{
    protected function getActiveBranch(?Request $request = null): ?Branch
    {
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        // If Super Admin, allow query parameter branch_id or default to first branch
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            $reqBranchId = request()->query('branch_id');
            if ($reqBranchId) {
                $b = Branch::find($reqBranchId);
                if ($b) {
                    return $b;
                }
            }
            return Branch::first();
        }

        // For Sub Admin: prioritize their explicitly assigned branch from relationship
        if (method_exists($user, 'branches') && $user->branches()->exists()) {
            return $user->branches()->first();
        }

        // Direct DB query on pivot
        $pivot = DB::table('sub_admin_branch')->where('user_id', $user->id)->first();
        if ($pivot) {
            $branch = Branch::find($pivot->branch_id);
            if ($branch) {
                return $branch;
            }
        }

        return null;
    }

    protected function applyBranchScope($query, ?int $branchId, array $branchIds): void
    {
        if ($branchId) {
            $query->where('branch_id', $branchId);
        } elseif (!empty($branchIds)) {
            $query->whereIn('branch_id', $branchIds);
        } else {
            $query->whereRaw('1 = 0');
        }
    }

    protected function getAuthorizedBranchIds(): array
    {
        $user = Auth::user();
        if (!$user) {
            return [];
        }
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return Branch::pluck('id')->toArray();
        }

        $branchIds = $user->branches()->pluck('branches.id')->toArray();
        if (!empty($branchIds)) {
            return $branchIds;
        }

        $activeBranch = $this->getActiveBranch();
        return $activeBranch ? [$activeBranch->id] : [];
    }

    protected function storedFileExists(?string $path): bool
    {
        if (!$path) return false;
        if (str_contains($path, 'Exception') || str_contains($path, 'Error') || str_contains($path, 'Failed') || str_contains($path, 'DioException')) return false;
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) return true;
        $cleanPath = ltrim(str_replace('storage/', '', $path), '/');
        if ($cleanPath === '' || str_contains($cleanPath, '..')) return false;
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

    protected function formatDocumentUrl(?StudentDocument $doc): ?string
    {
        if (!$doc || !$this->storedFileExists($doc->file_path)) {
            return null;
        }
        if (str_starts_with($doc->file_path, 'http://') || str_starts_with($doc->file_path, 'https://')) {
            return $doc->file_path;
        }
        return route('sub_admin.documents.view', ['id' => $doc->id]);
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

    protected function formatMeterReadingUrl(?ElectricityReading $reading): ?string
    {
        if (!$reading || !$this->storedFileExists($reading->meter_photo_path)) {
            return null;
        }
        if (str_starts_with($reading->meter_photo_path, 'http://') || str_starts_with($reading->meter_photo_path, 'https://')) {
            return $reading->meter_photo_path;
        }
        return route('sub_admin.meter_photos.view', ['id' => $reading->id]);
    }

    protected function formatStorageUrl(?string $path): ?string
    {
        if (!$path) return null;
        if (str_contains($path, 'Exception') || str_contains($path, 'Error') || str_contains($path, 'Failed') || str_contains($path, 'DioException')) return null;
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) return $path;
        $cleanPath = ltrim(str_replace('storage/', '', $path), '/');
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
            return asset('storage/' . $cleanPath);
        }
        return null;
    }

    public function dashboard()
    {
        $branch = $this->getActiveBranch();
        $branchId = $branch ? $branch->id : null;
        $branchIds = $branchId ? [$branchId] : $this->getAuthorizedBranchIds();

        $branchInfo = [
            'name' => $branch ? $branch->name : 'Branch Operations',
            'code' => $branch ? $branch->code : 'PG-01',
            'manager' => $branch ? ($branch->manager_name ?: 'N/A') : 'N/A',
            'total_rooms' => $branchId ? Room::where('branch_id', $branchId)->count() : Room::whereIn('branch_id', $branchIds)->count(),
            'total_beds' => Bed::whereHas('room', function($q) use ($branchId, $branchIds) {
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                } else {
                    $q->whereIn('branch_id', $branchIds);
                }
            })->count(),
            'occupied_beds' => Bed::where('status', 'OCCUPIED')->whereHas('room', function($q) use ($branchId, $branchIds) {
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                } else {
                    $q->whereIn('branch_id', $branchIds);
                }
            })->count(),
            'available_beds' => Bed::where('status', 'AVAILABLE')->whereHas('room', function($q) use ($branchId, $branchIds) {
                if ($branchId) {
                    $q->where('branch_id', $branchId);
                } else {
                    $q->whereIn('branch_id', $branchIds);
                }
            })->count(),
            'pending_verifications' => RegistrationRequest::whereIn('status', ['PENDING', 'pending'])
                ->whereHas('student', function ($sq) {
                    $sq->whereNull('deleted_at');
                })
                ->where(function($q) use ($branchId, $branchIds) {
                    $this->applyBranchScope($q, $branchId, $branchIds);
                })->count()
                + PaymentProof::whereIn('status', ['PENDING', 'pending'])->whereHas('payment', function($q) use ($branchId, $branchIds) {
                    if ($branchId) $q->where('branch_id', $branchId);
                    else $q->whereIn('branch_id', $branchIds);
                })->count(),
            'overdue_rents' => Student::where('rent_status', 'DUE')
                ->where(function($q) use ($branchId, $branchIds) {
                    if ($branchId) $q->where('branch_id', $branchId);
                    else $q->whereIn('branch_id', $branchIds);
                })->count(),
            'open_complaints' => Complaint::whereIn('status', ['PENDING', 'IN_PROGRESS'])
                ->where(function($q) use ($branchId, $branchIds) {
                    if ($branchId) $q->where('branch_id', $branchId);
                    else $q->whereIn('branch_id', $branchIds);
                })->count(),
        ];

        // Add calculated stats
        $totalBeds = $branchInfo['total_beds'];
        $branchInfo['occupancy_rate'] = $totalBeds > 0 ? round(($branchInfo['occupied_beds'] / $totalBeds) * 100, 1) . '%' : '0%';
        
        $monthlyRevenue = Payment::where(function($q) use ($branchId, $branchIds) {
                if ($branchId) $q->where('branch_id', $branchId);
                else $q->whereIn('branch_id', $branchIds);
            })
            ->whereIn('status', ['PAID', 'VERIFIED'])
            ->whereMonth('payment_date', now()->month)
            ->whereYear('payment_date', now()->year)
            ->sum('amount');
        
        $branchInfo['monthly_revenue'] = '₹' . number_format($monthlyRevenue);

        // Historical collections performance (Last 6 Months)
        $collectionsTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $monthName = $date->format('M');
            $monthVal = $date->month;
            $yearVal = $date->year;

            $collected = Payment::where(function($q) use ($branchId, $branchIds) {
                    if ($branchId) $q->where('branch_id', $branchId);
                    else $q->whereIn('branch_id', $branchIds);
                })
                ->whereIn('status', ['PAID', 'VERIFIED'])
                ->whereMonth('payment_date', $monthVal)
                ->whereYear('payment_date', $yearVal)
                ->sum('amount');
            
            // Set a benchmark target (beds capacity * average rent)
            $target = $totalBeds > 0 ? $totalBeds * 6000 * 0.75 : 0;

            $collectionsTrend[] = [
                'month' => $monthName,
                'target' => round($target),
                'collected' => round($collected)
            ];
        }

        $pendingVerifications = RegistrationRequest::with(['student.documents', 'student.room', 'student.bed'])
            ->where('status', 'PENDING')
            ->whereHas('student', function ($sq) {
                $sq->whereNull('deleted_at');
            })
            ->where(function($q) use ($branchId, $branchIds) {
                $this->applyBranchScope($q, $branchId, $branchIds);
            })
            ->latest()
            ->get()
            ->map(function ($req) {
                $student = $this->resolveRegistrationStudent($req);
                $roomNumber = $student?->room?->room_number ?? $student?->last_room_number;
                $bedCode = $student?->bed?->bed_code ?? $student?->last_bed_code;
                return [
                    'id' => $req->app_reference,
                    'student_name' => $student && trim((string) $student->full_name) !== '' ? $student->full_name : 'Unlinked Applicant',
                    'phone' => $student && trim((string) $student->phone) !== '' ? $student->phone : 'N/A',
                    'room' => ($roomNumber ? 'Room '.$roomNumber : 'Unassigned').($bedCode ? ' ('.$bedCode.')' : ''),
                    'rent' => $student && $student->bed ? '₹'.number_format($student->bed->monthly_rent) : 'N/A',
                    'deposit' => $student && $student->bed ? '₹'.number_format($student->bed->security_deposit) : 'N/A',
                    'date' => $req->created_at ? $req->created_at->format('d M Y') : 'N/A',
                ];
            });

        // Rooms for Room Electricity Splitter & Operations
        $rooms = Room::with(['branch'])
            ->withCount(['beds', 'students' => function($q) {
                $q->whereIn('status', ['APPROVED', 'ACTIVE', 'BED_ALLOCATED', 'KYC_APPROVED']);
            }])
            ->where(function($q) use ($branchId, $branchIds) {
                $this->applyBranchScope($q, $branchId, $branchIds);
            })
            ->orderBy('room_number')
            ->get();

        return view('sub_admin.dashboard', compact('branchInfo', 'pendingVerifications', 'collectionsTrend', 'branch', 'rooms'));
    }

    protected function resolveRegistrationStudent(RegistrationRequest $req, bool $withDetails = false): ?Student
    {
        $student = $req->student;
        $relations = $withDetails
            ? ['documents', 'payments.proof', 'room', 'bed', 'roomAllocations.room', 'roomAllocations.bed']
            : ['room', 'bed'];

        if (!$student && $req->student_id) {
            $student = Student::withTrashed()->with($relations)->find($req->student_id);
        }

        if (!$student && !empty($req->app_reference)) {
            $student = Student::withTrashed()
                ->with($relations)
                ->where('app_reference', $req->app_reference)
                ->first();
        }

        return $student;
    }

    public function verifications()
    {
        $branch = $this->getActiveBranch();
        $branchIds = $this->getAuthorizedBranchIds();

        $queue = RegistrationRequest::with([
                'student.documents',
                'student.payments.proof',
                'student.room',
                'student.bed',
                'student.roomAllocations' => function ($q) {
                    $q->latest('id');
                },
                'student.roomAllocations.room',
                'student.roomAllocations.bed',
                'branch',
            ])
            ->where(function($q) use ($branch, $branchIds) {
                $this->applyBranchScope($q, $branch?->id, $branchIds);
            })
            ->latest()
            ->get()
            ->map(function ($req) {
                $student = $this->resolveRegistrationStudent($req, true);
                $isStudentDeleted = (bool) ($student && $student->trashed());
                $isStudentExited = (bool) ($student && strtoupper((string) ($student->status ?? '')) === 'EXITED');

                $profilePhotoDoc = $student ? $student->documents->firstWhere('doc_type', 'PROFILE_PHOTO') : null;
                $aadhaarFrontDoc = $student ? $student->documents->firstWhere('doc_type', 'AADHAAR_FRONT') : null;
                $aadhaarBackDoc = $student ? $student->documents->firstWhere('doc_type', 'AADHAAR_BACK') : null;
                $panCardDoc = $student ? $this->findSecondaryIdDocument($student->documents) : null;
                $meterPhotoDoc = $student ? $student->documents->firstWhere('doc_type', 'INITIAL_METER_PHOTO') : null;
                
                $latestPayment = $student ? $student->payments->first() : null;
                $paymentProof = $latestPayment ? $latestPayment->proof : null;
                $latestAlloc = $student && $student->relationLoaded('roomAllocations')
                    ? $student->roomAllocations->first()
                    : null;

                $resolvedRoomNumber = $student?->room?->room_number
                    ?? $student?->last_room_number
                    ?? $latestAlloc?->room?->room_number;
                $resolvedBedCode = $student?->bed?->bed_code
                    ?? $student?->last_bed_code
                    ?? $latestAlloc?->bed?->bed_code;
                $resolvedSharingType = $student?->room?->sharing_type
                    ?? $latestAlloc?->room?->sharing_type
                    ?? 'Standard';

                $numericRent = $student && $student->bed
                    ? (float) ($student->bed->monthly_rent ?? 0)
                    : ($latestAlloc ? (float) ($latestAlloc->monthly_rent ?? 0) : 0.0);
                $numericDeposit = $student && $student->bed
                    ? (float) ($student->bed->security_deposit ?? 0)
                    : ($latestAlloc ? (float) ($latestAlloc->security_deposit ?? 0) : 0.0);
                $hasRentInfo = ($student && $student->bed) || ($latestAlloc && $numericRent > 0);
                $hasDepositInfo = ($student && $student->bed) || ($latestAlloc && $numericDeposit > 0);

                $isRejected = strtoupper((string) ($req->status ?? '')) === 'REJECTED'
                    || ($student && strtoupper((string) ($student->status ?? '')) === 'REJECTED');
                $isKycApproved = !$isRejected && $student && ($student->kyc_status === 'APPROVED' || $student->status === 'KYC_APPROVED' || $student->status === 'BED_ALLOCATED' || $student->status === 'APPROVED' || $isStudentExited);
                $isBedAssigned = !$isRejected && $student && !is_null($student->bed_id);
                $isPaymentSubmitted = !$isRejected && (($paymentProof !== null) || ($latestPayment && $latestPayment->status === 'PENDING') || ($student && $student->rent_status === 'UNDER_VERIFICATION'));
                $isPaymentDone = !$isRejected && (($latestPayment && ($latestPayment->status === 'VERIFIED' || $latestPayment->status === 'PAID')) || ($student && $student->rent_status === 'PAID'));

                return [
                    'id' => $req->app_reference ?: ('REG-'.str_pad($req->id, 4, '0', STR_PAD_LEFT)),
                    'db_id' => $req->id,
                    'student_id' => $student ? $student->id : null,
                    'student_name' => $student && trim((string) $student->full_name) !== '' ? $student->full_name : 'Unlinked Applicant',
                    'phone' => $student && trim((string) $student->phone) !== '' ? $student->phone : 'N/A',
                    'email' => $student ? ($student->email ?? 'N/A') : 'N/A',
                    'aadhaar' => ($student && !empty($student->aadhaar_number)) ? $student->aadhaar_number : 'N/A',
                    'pan' => ($student && !empty($student->pan_number)) ? $student->pan_number : 'N/A',
                    'secondary_id_type' => $panCardDoc?->doc_type,
                    'secondary_id_label' => $this->formatSecondaryIdLabel($panCardDoc),
                    'parent_name' => $student ? ($student->parent_name ?? 'N/A') : 'N/A',
                    'parent_phone' => $student ? ($student->parent_phone ?? 'N/A') : 'N/A',
                    'address' => $student ? ($student->current_address ?? 'N/A') : 'N/A',
                    'room_number' => $resolvedRoomNumber ?: 'Pending',
                    'bed_code' => $resolvedBedCode ?: 'Pending',
                    'sharing_type' => $resolvedSharingType,
                    'rent' => $hasRentInfo ? '₹'.number_format($numericRent) : 'Pending Room Allocation',
                    'deposit' => $hasDepositInfo ? '₹'.number_format($numericDeposit) : 'Pending Room Allocation',
                    'numeric_rent' => $numericRent,
                    'numeric_deposit' => $numericDeposit,
                    'date' => $req->created_at ? $req->created_at->format('d M Y') : 'N/A',
                    'status' => $isRejected ? 'REJECTED' : ($isStudentDeleted ? 'ARCHIVED' : ($isStudentExited ? 'EXITED' : ($req->status == 'PENDING' ? 'Pending Verification' : $req->status))),
                    'rejection_reason' => $req->rejection_reason ?? '',
                    'processed_at' => $req->processed_at ? $req->processed_at->format('d M Y, h:i A') : null,
                    'deleted_at' => $isStudentDeleted && $student->deleted_at ? $student->deleted_at->format('d M Y, h:i A') : null,
                    'kyc_status' => $student ? $student->kyc_status : 'PENDING',
                    'rent_status' => $student ? $student->rent_status : 'NOT_APPLICABLE',
                    'deposit_status' => $student ? $student->deposit_status : 'NOT_APPLICABLE',
                    'student_status' => $student ? $student->status : 'PENDING_APPROVAL',
                    'is_student_deleted' => $isStudentDeleted,
                    'is_student_exited' => $isStudentExited,
                    'is_rejected' => $isRejected,
                    'is_kyc_approved' => $isKycApproved,
                    'is_bed_assigned' => $isBedAssigned,
                    'is_payment_submitted' => $isPaymentSubmitted,
                    'is_payment_done' => $isPaymentDone,
                    'profile_photo' => $this->formatDocumentUrl($profilePhotoDoc),
                    'aadhaar_front' => $this->formatDocumentUrl($aadhaarFrontDoc),
                    'aadhaar_back' => $this->formatDocumentUrl($aadhaarBackDoc),
                    'pan_card' => $this->formatDocumentUrl($panCardDoc),
                    'initial_meter_photo' => $this->formatDocumentUrl($meterPhotoDoc),
                    'initial_meter_reading' => $student ? (float)($student->initial_meter_reading ?? 0) : 0,
                    'payment_proof' => $this->formatPaymentProofUrl($paymentProof),
                    'payment_utr' => $paymentProof?->utr_number,
                    'payment_status' => $latestPayment ? $latestPayment->status : ($paymentProof ? 'UPLOADED' : 'PENDING_UPLOAD'),
                ];
            });

        $branchRooms = Room::with([
            'beds.student',
            'beds.activeAllocation.student',
            'students',
        ])
            ->where(function ($q) use ($branch, $branchIds) {
                $this->applyBranchScope($q, $branch?->id, $branchIds);
            })
            ->orderBy('floor_number')
            ->orderBy('room_number')
            ->get();

        $roomService = app(\App\Services\RoomService::class);
        $availableBeds = collect();

        foreach ($branchRooms as $rm) {
            $claimedIds = [];
            foreach ($rm->beds->sortBy('bed_code') as $b) {
                if (strtoupper((string) $b->status) === 'MAINTENANCE') {
                    continue;
                }
                $occupant = $roomService->resolveActiveStudentForBed($rm, $b, $claimedIds);
                if ($occupant !== null) {
                    continue;
                }
                // Heal stale OCCUPIED/RESERVED status on genuinely unallocated beds
                if (strtoupper((string) $b->status) !== 'AVAILABLE') {
                    $b->update(['status' => 'AVAILABLE']);
                }
                $availableBeds->push([
                    'id' => $b->id,
                    'label' => 'Room ' . $rm->room_number . ' (' . $b->bed_code . ') - ₹' . number_format($b->monthly_rent) . '/mo',
                    'monthly_rent' => (float) $b->monthly_rent,
                    'security_deposit' => (float) $b->security_deposit,
                ]);
            }
        }

        return view('sub_admin.verifications', [
            'queue' => $queue,
            'availableBeds' => $availableBeds,
            'activeBranch' => $branch,
        ]);
    }

    protected function findRegistrationRequest($id): RegistrationRequest
    {
        $rawId = trim((string) $id);
        return RegistrationRequest::where(function ($q) use ($rawId) {
            $q->where('app_reference', $rawId);
            if ($rawId !== '' && ctype_digit($rawId)) {
                $q->orWhere('id', (int) $rawId);
            }
        })->firstOrFail();
    }

    public function approveKycOnly($id)
    {
        $requestRecord = $this->findRegistrationRequest($id);
        if (!in_array($requestRecord->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to manage records for this branch.'], 403);
        }

        $student = $this->resolveRegistrationStudent($requestRecord);
        if (!$student) {
            return response()->json(['status' => 'error', 'message' => 'Applicant profile not found.'], 404);
        }
        if ($student->trashed()) {
            return response()->json(['status' => 'error', 'message' => 'This resident profile is archived/deleted. Please click "Restore Profile" first before approving KYC.'], 422);
        }

        DB::transaction(function () use ($requestRecord, $student) {
            $requestRecord->update(['status' => 'KYC_APPROVED', 'processed_by' => Auth::id()]);
            $student->update(['kyc_status' => 'APPROVED', 'status' => 'KYC_APPROVED']);
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Approved Student KYC Profile: '.$id,
            'module' => 'VERIFICATION',
            'record_id' => $requestRecord->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Step 1 Complete: Student KYC Profile Approved! Step 2 (Room & Bed Allocation) is now unlocked.',
        ]);
    }

    public function assignBedOnly(Request $request, $id)
    {
        $requestRecord = $this->findRegistrationRequest($id);
        if (!in_array($requestRecord->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to manage records for this branch.'], 403);
        }
        
        $student = $this->resolveRegistrationStudent($requestRecord);
        if (!$student) {
            return response()->json(['status' => 'error', 'message' => 'Applicant profile not found.'], 404);
        }
        if ($student->trashed()) {
            return response()->json(['status' => 'error', 'message' => 'This resident profile is archived/deleted. Please click "Restore Profile" first before assigning a bed.'], 422);
        }
        if ($student->kyc_status !== 'APPROVED' && $student->status !== 'KYC_APPROVED' && $student->status !== 'BED_ALLOCATED' && $student->status !== 'APPROVED') {
            return response()->json(['status' => 'error', 'message' => 'Cannot assign Bed. Complete Step 1 (KYC Document Verification) first.'], 422);
        }

        $selectedBedId = $request->input('bed_id');

        if (!$selectedBedId) {
            return response()->json(['status' => 'error', 'message' => 'Please select an available Room & Bed from the dropdown.'], 422);
        }

        $bed = Bed::with('room')
            ->whereHas('room', function ($q) use ($requestRecord) {
                $q->where('branch_id', $requestRecord->branch_id);
            })
            ->find($selectedBedId);
        if (!$bed || ($bed->status !== 'AVAILABLE' && $bed->id !== $student->bed_id)) {
            return response()->json(['status' => 'error', 'message' => 'Selected bed is not available in this branch.'], 422);
        }

        $monthlyRent = $request->filled('monthly_rent') ? (float)$request->input('monthly_rent') : (float)$bed->monthly_rent;
        $securityDeposit = $request->filled('security_deposit') ? (float)$request->input('security_deposit') : (float)$bed->security_deposit;

        DB::transaction(function () use ($requestRecord, $bed, $student, $monthlyRent, $securityDeposit) {
            app(\App\Services\RoomService::class)->releasePreviousBedForStudent($student, (int) $bed->id);

            $requestRecord->update(['status' => 'BED_ALLOCATED', 'processed_by' => Auth::id()]);
            
            $student->update([
                'room_id' => $bed->room_id,
                'bed_id' => $bed->id,
                'rent_status' => 'DUE',
                'deposit_status' => 'DUE',
                'status' => 'BED_ALLOCATED',
                'rent_balance_due' => $monthlyRent,
                'deposit_balance_due' => $securityDeposit,
            ]);
            $bed->update([
                'status' => 'RESERVED',
                'monthly_rent' => $monthlyRent,
                'security_deposit' => $securityDeposit,
            ]);

            $alloc = RoomAllocation::where('student_id', $student->id)->where('status', 'ACTIVE')->first();
            if ($alloc) {
                $alloc->update([
                    'room_id' => $bed->room_id,
                    'bed_id' => $bed->id,
                    'monthly_rent' => $monthlyRent,
                    'security_deposit' => $securityDeposit,
                ]);
            } else {
                RoomAllocation::create([
                    'branch_id' => $student->branch_id,
                    'student_id' => $student->id,
                    'room_id' => $bed->room_id,
                    'bed_id' => $bed->id,
                    'start_date' => now()->toDateString(),
                    'monthly_rent' => $monthlyRent,
                    'security_deposit' => $securityDeposit,
                    'status' => 'ACTIVE',
                    'allocated_by' => Auth::id(),
                ]);
            }
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Allocated Room & Bed for: '.$id.' (Rent: ₹'.$monthlyRent.', Deposit: ₹'.$securityDeposit.')',
            'module' => 'VERIFICATION',
            'record_id' => $requestRecord->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Step 2 Complete: Bed '.$bed->bed_code.' allocated! Rent & Deposit payment unlocked in resident app.',
            'monthly_rent' => $monthlyRent,
            'security_deposit' => $securityDeposit,
            'formatted_rent' => '₹'.number_format($monthlyRent),
            'formatted_deposit' => '₹'.number_format($securityDeposit),
            'room_number' => $bed->room ? $bed->room->room_number : 'N/A',
            'bed_code' => $bed->bed_code,
        ]);
    }

    public function updateVerificationAmounts(Request $request, $id)
    {
        $requestRecord = $this->findRegistrationRequest($id);
        if (!in_array($requestRecord->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to manage records for this branch.'], 403);
        }

        $student = $this->resolveRegistrationStudent($requestRecord);
        if (!$student) {
            return response()->json(['status' => 'error', 'message' => 'Student record not found for this request.'], 404);
        }
        if ($student->trashed()) {
            return response()->json(['status' => 'error', 'message' => 'This resident profile is archived/deleted. Please click "Restore Profile" first before editing amounts.'], 422);
        }

        $validated = $request->validate([
            'monthly_rent' => ['required', 'numeric', 'min:0'],
            'security_deposit' => ['required', 'numeric', 'min:0'],
        ]);

        $monthlyRent = (float)$validated['monthly_rent'];
        $securityDeposit = (float)$validated['security_deposit'];

        DB::transaction(function () use ($student, $requestRecord, $monthlyRent, $securityDeposit) {
            // Update Bed if assigned
            if ($student->bed) {
                $student->bed->update([
                    'monthly_rent' => $monthlyRent,
                    'security_deposit' => $securityDeposit,
                ]);
            }

            // Update student dues if unpaid/due
            $studentUpdate = [];
            if ($student->rent_status !== 'PAID') {
                $studentUpdate['rent_balance_due'] = $monthlyRent;
            }
            if ($student->deposit_status !== 'PAID') {
                $studentUpdate['deposit_balance_due'] = $securityDeposit;
            }
            if (!empty($studentUpdate)) {
                $student->update($studentUpdate);
            }

            // Update active room allocations
            $allocations = RoomAllocation::where('student_id', $student->id)->where('status', 'ACTIVE')->get();
            foreach ($allocations as $alloc) {
                $alloc->update([
                    'monthly_rent' => $monthlyRent,
                    'security_deposit' => $securityDeposit,
                ]);
            }
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Updated rent (₹'.$monthlyRent.') and deposit (₹'.$securityDeposit.') for applicant '.$requestRecord->app_reference,
            'module' => 'VERIFICATION',
            'record_id' => $requestRecord->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Rent and Security Deposit amounts updated successfully.',
            'monthly_rent' => $monthlyRent,
            'security_deposit' => $securityDeposit,
            'formatted_rent' => '₹'.number_format($monthlyRent),
            'formatted_deposit' => '₹'.number_format($securityDeposit),
        ]);
    }

    public function approveVerification(Request $request, $id)
    {
        $requestRecord = $this->findRegistrationRequest($id);

        if (!in_array($requestRecord->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to manage records for this branch.'], 403);
        }

        $student = $this->resolveRegistrationStudent($requestRecord);
        if (!$student) {
            return response()->json(['status' => 'error', 'message' => 'Applicant profile not found.'], 404);
        }
        if ($student->trashed()) {
            return response()->json(['status' => 'error', 'message' => 'This resident profile is archived/deleted. Please click "Restore Profile" first before completing approval.'], 422);
        }

        // Auto-assign first available bed if not yet allocated (scoped strictly to student's branch)
        $selectedBedId = $request->input('bed_id') ?? $student->bed_id;
        if (!$selectedBedId) {
            $availableBed = Bed::where('status', 'AVAILABLE')
                ->whereHas('room', function ($q) use ($student) {
                    $q->where('branch_id', $student->branch_id);
                })
                ->first();
            if ($availableBed) {
                $selectedBedId = $availableBed->id;
            } else {
                return response()->json(['status' => 'error', 'message' => 'No available beds in this branch. Please add or free a bed first.'], 422);
            }
        }

        $bed = Bed::with('room')
            ->whereHas('room', function ($q) use ($requestRecord) {
                $q->where('branch_id', $requestRecord->branch_id);
            })
            ->find($selectedBedId);
        if (!$bed) {
            return response()->json(['status' => 'error', 'message' => 'Selected bed does not belong to this branch.'], 403);
        }

        DB::transaction(function () use ($requestRecord, $student, $bed) {
            $requestRecord->update([
                'status' => 'APPROVED',
                'processed_by' => Auth::id(),
            ]);

            if ($bed) {
                app(\App\Services\RoomService::class)->releasePreviousBedForStudent($student, (int) $bed->id);
                $bed->update(['status' => 'OCCUPIED']);
                $student->update([
                    'room_id' => $bed->room_id,
                    'bed_id' => $bed->id,
                ]);

                RoomAllocation::updateOrCreate(
                    ['student_id' => $student->id, 'bed_id' => $bed->id],
                    [
                        'branch_id' => $student->branch_id,
                        'room_id' => $bed->room_id,
                        'start_date' => now()->toDateString(),
                        'end_date' => null,
                        'monthly_rent' => $bed->monthly_rent,
                        'security_deposit' => $bed->security_deposit,
                        'status' => 'ACTIVE',
                        'allocated_by' => Auth::id(),
                    ]
                );
            }

            $student->update([
                'status' => 'APPROVED',
                'kyc_status' => 'APPROVED',
                'rent_status' => 'PAID',
                'deposit_status' => 'PAID',
            ]);

            // If pending payment proof exists, mark it verified
            $latestPayment = Payment::where('student_id', $student->id)->latest()->first();
            if ($latestPayment) {
                $latestPayment->update(['status' => 'VERIFIED', 'paid_at' => now()]);
                if ($latestPayment->proof) {
                    $latestPayment->proof->update(['status' => 'VERIFIED', 'verified_by' => Auth::id()]);
                }
            } else {
                // Generate initial admission receipt
                $initRent = (float)$student->effective_rent_due;
                $initDeposit = (float)$student->effective_deposit_due;
                $initAmount = $initRent + $initDeposit;
                if ($initAmount <= 0 && $bed) {
                    $initAmount = (float)$bed->monthly_rent;
                }

                $payment = Payment::create([
                    'student_id' => $student->id,
                    'branch_id' => $student->branch_id,
                    'tx_reference' => 'PAY-'.date('Y').'-'.random_int(1000, 9999),
                    'payment_type' => 'RENT_AND_DEPOSIT',
                    'amount' => $initAmount,
                    'total_due' => $initAmount,
                    'remaining_amount' => 0,
                    'payment_mode' => 'UPI',
                    'payment_date' => now()->toDateString(),
                    'status' => 'VERIFIED',
                    'paid_at' => now(),
                ]);
            }
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Completed Step 3 Admission Approval & Key Handover for: '.$id,
            'module' => 'VERIFICATION',
            'record_id' => $requestRecord->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Step 3 Complete: Resident Admission Approved & Key Handover Confirmed!',
        ]);
    }

    public function rejectVerification(Request $request, $id)
    {
        $requestRecord = $this->findRegistrationRequest($id);
        if (!in_array($requestRecord->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to manage records for this branch.'], 403);
        }

        $reason = trim((string) $request->input('rejection_reason', ''));
        if ($reason === '') {
            $reason = 'Application rejected by branch manager.';
        }

        $releasedBedCode = null;

        DB::transaction(function () use ($requestRecord, $reason, &$releasedBedCode) {
            $requestRecord->update([
                'status' => 'REJECTED',
                'rejection_reason' => $reason,
                'processed_by' => Auth::id(),
                'processed_at' => now(),
            ]);

            if ($student = $this->resolveRegistrationStudent($requestRecord)) {
                $bedIdsToRelease = collect();
                if ($student->bed_id) {
                    $bedIdsToRelease->push($student->bed_id);
                }

                $activeAllocations = RoomAllocation::where('student_id', $student->id)
                    ->where('status', 'ACTIVE')
                    ->get();

                foreach ($activeAllocations as $alloc) {
                    if ($alloc->bed_id) {
                        $bedIdsToRelease->push($alloc->bed_id);
                    }
                    $alloc->update([
                        'status' => 'CANCELLED',
                        'end_date' => now()->toDateString(),
                    ]);
                }

                // Clear student's assignment and mark all onboarding statuses rejected
                $student->update([
                    'status' => 'REJECTED',
                    'kyc_status' => 'REJECTED',
                    'rent_status' => 'REJECTED',
                    'deposit_status' => 'REJECTED',
                    'rent_balance_due' => 0,
                    'deposit_balance_due' => 0,
                    'room_id' => null,
                    'bed_id' => null,
                ]);

                // Release any beds that are not occupied by another active student
                foreach ($bedIdsToRelease->unique()->filter() as $bedId) {
                    $otherOccupantExists = Student::where('bed_id', $bedId)
                        ->where('id', '!=', $student->id)
                        ->whereNotIn('status', ['REJECTED', 'EXITED'])
                        ->exists();
                    if (!$otherOccupantExists) {
                        $bed = Bed::find($bedId);
                        if ($bed) {
                            $bed->update(['status' => 'AVAILABLE']);
                            $releasedBedCode = $bed->bed_code;
                        }
                    }
                }

                // Mark any pending payments & proofs for this rejected application as REJECTED
                $pendingPayments = Payment::with('proof')
                    ->where('student_id', $student->id)
                    ->whereIn('status', ['PENDING', 'UNDER_VERIFICATION'])
                    ->get();
                foreach ($pendingPayments as $payment) {
                    $payment->update(['status' => 'REJECTED']);
                    if ($payment->proof) {
                        $payment->proof->update([
                            'status' => 'REJECTED',
                            'verified_by' => Auth::id(),
                        ]);
                    }
                }

                // Notify student in mobile app if linked to a user account
                if ($student->user_id) {
                    Notification::create([
                        'user_id' => $student->user_id,
                        'title' => 'Registration Application Rejected',
                        'body' => 'Your registration ('.($requestRecord->app_reference ?: '#'.$requestRecord->id).') was rejected. Reason: '.$reason,
                        'type' => 'REGISTRATION',
                        'read_at' => null,
                    ]);
                }
            }
        });

        $releasedBedLabel = $releasedBedCode
            ? (stripos($releasedBedCode, 'bed') === 0 ? $releasedBedCode : 'Bed '.$releasedBedCode)
            : null;

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Rejected Registration Request: '.($requestRecord->app_reference ?: $id).($releasedBedLabel ? ' (Released '.$releasedBedLabel.')' : '').' — Reason: '.$reason,
            'module' => 'VERIFICATION',
            'record_id' => $requestRecord->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => $releasedBedLabel
                ? 'Application rejected and '.$releasedBedLabel.' has been released back to Available.'
                : 'Application rejected successfully.',
        ]);
    }

    public function restoreVerificationStudent($id)
    {
        $requestRecord = $this->findRegistrationRequest($id);
        if (!in_array($requestRecord->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to manage records for this branch.'], 403);
        }

        $student = $this->resolveRegistrationStudent($requestRecord);
        if (!$student) {
            return response()->json(['status' => 'error', 'message' => 'No underlying resident profile exists for this registration record.'], 404);
        }

        DB::transaction(function () use ($requestRecord, $student) {
            if ($student->trashed()) {
                $student->restore();
            }

            if ($student->user_id) {
                $user = User::withTrashed()->find($student->user_id);
                if ($user && $user->trashed()) {
                    $user->restore();
                }
            }

            if ((int) $requestRecord->student_id !== (int) $student->id) {
                $requestRecord->update(['student_id' => $student->id]);
            }
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Restored Archived Student Profile from Verification Desk: '.$student->full_name.' ('.($requestRecord->app_reference ?: '#'.$requestRecord->id).')',
            'module' => 'VERIFICATION',
            'record_id' => $requestRecord->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Resident profile for '.$student->full_name.' restored cleanly without data loss.',
        ]);
    }

    public function bedMap(Request $request)
    {
        $branch = $this->getActiveBranch();
        $branchIds = $this->getAuthorizedBranchIds();

        $roomsPaginated = Room::with([
                'beds.student.documents',
                'beds.activeAllocation.student.documents',
                'students.documents',
                'branch'
            ])
            ->where(function($q) use ($branch, $branchIds) {
                $this->applyBranchScope($q, $branch?->id, $branchIds);
            })
            ->orderBy('floor_number')
            ->orderBy('room_number')
            ->paginate(100);

        $roomService = app(\App\Services\RoomService::class);

        $roomsData = collect($roomsPaginated->items())->map(function ($room) use ($roomService) {
            $totalBeds = $room->beds->count() > 0 ? $room->beds->count() : $room->max_beds;
            $claimedStudentIds = [];

            $bedsData = $room->beds->map(function ($bed) use ($room, $roomService, &$claimedStudentIds) {
                $student = $roomService->resolveActiveStudentForBed($room, $bed, $claimedStudentIds);
                $isOccupied = ($student !== null);

                // Extract profile photo url (authenticated route)
                $photoUrl = null;
                if ($student && $student->documents) {
                    $profileDoc = $student->documents->firstWhere('doc_type', 'PROFILE_PHOTO');
                    $photoUrl = $this->formatDocumentUrl($profileDoc);
                }

                $joiningDateFormatted = 'N/A';
                if ($student && $student->joining_date) {
                    $joiningDateFormatted = is_string($student->joining_date)
                        ? date('d M Y', strtotime($student->joining_date))
                        : $student->joining_date->format('d M Y');
                }

                return [
                    'id' => $bed->id,
                    'code' => $bed->bed_code,
                    'status' => $isOccupied ? 'occupied' : 'available',
                    'is_occupied' => $isOccupied,
                    'student_name' => $student ? $student->full_name : null,
                    'student_phone' => $student ? $student->phone : null,
                    'student_email' => $student ? ($student->email ?? 'N/A') : null,
                    'student_app_ref' => $student ? ($student->app_reference ?? 'REG-'.str_pad($student->id, 4, '0', STR_PAD_LEFT)) : null,
                    'student_id' => $student ? $student->id : null,
                    'student_kyc' => $student ? ($student->kyc_status ?? 'VERIFIED') : 'VERIFIED',
                    'student_rent_status' => $student ? ($student->rent_status ?? 'PAID') : 'PAID',
                    'student_rent_balance' => $student ? (float)$student->effective_rent_due : 0,
                    'student_amount_left' => $student ? (float)$student->effective_rent_due : 0,
                    'student_admission_date' => $joiningDateFormatted,
                    'student_raw_joining_date' => $student && $student->joining_date ? (is_string($student->joining_date) ? date('Y-m-d', strtotime($student->joining_date)) : $student->joining_date->format('Y-m-d')) : '',
                    'student_pan' => $student ? ($student->pan_number ?? '') : '',
                    'student_parent_phone' => $student ? ($student->parent_phone ?? '') : '',
                    'student_initial_meter_reading' => $student ? (float)($student->initial_meter_reading ?? 0) : 0,
                    'student_deposit_balance' => $student ? (float)($student->deposit_balance_due ?? 0) : 0,
                    'branch_id' => $room->branch_id,
                    'student_emergency_contact' => $student ? ($student->emergency_contact ?? $student->parent_phone ?? 'N/A') : null,
                    'student_parent_name' => $student ? ($student->parent_name ?? 'N/A') : null,
                    'student_aadhaar' => $student ? ($student->aadhaar_number ?? 'N/A') : null,
                    'student_address' => $student ? ($student->current_address ?? 'N/A') : null,
                    'student_photo' => $photoUrl,
                    'monthly_rent' => (int) $bed->monthly_rent,
                    'security_deposit' => (int) $bed->security_deposit,
                    'room_number' => (string) $room->room_number,
                    'branch_name' => $room->branch?->name ?? 'PG Branch',
                ];
            })->toArray();

            $occupiedBeds = collect($bedsData)->where('is_occupied', true)->count();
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
                'max_beds' => (int) ($room->max_beds ?: $totalBeds),
                'available_beds' => $availableBeds,
                'beds' => $bedsData,
            ];
        })->toArray();

        return view('sub_admin.bed_map', [
            'rooms' => $roomsData,
            'paginator' => $roomsPaginated,
            'activeBranch' => $branch,
            'branch' => $branch,
        ]);
    }

    public function updateRoom(Request $request, $id)
    {
        $branchIds = $this->getAuthorizedBranchIds();
        $room = Room::findOrFail($id);

        if (!in_array($room->branch_id, $branchIds)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to edit rooms for this branch.'], 403);
        }

        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:50'],
            'floor_number' => ['required', 'integer', 'min:0'],
            'sharing_type' => ['required', 'string', 'max:100'],
            'max_beds' => ['required', 'integer', 'min:1', 'max:20'],
            'is_ac' => ['required', 'boolean'],
            'rent' => ['required', 'numeric', 'min:0'],
            'deposit' => ['required', 'numeric', 'min:0'],
        ]);

        $validated['room_number'] = trim($validated['room_number']);

        $activeDuplicate = Room::where('branch_id', $room->branch_id)
            ->where('room_number', $validated['room_number'])
            ->where('id', '!=', $room->id)
            ->exists();
        if ($activeDuplicate) {
            return response()->json([
                'status' => 'error',
                'message' => "Room {$validated['room_number']} already exists in this branch.",
            ], 422);
        }

        $trashedDuplicate = Room::onlyTrashed()
            ->where('branch_id', $room->branch_id)
            ->where('room_number', $validated['room_number'])
            ->where('id', '!=', $room->id)
            ->exists();
        if ($trashedDuplicate) {
            return response()->json([
                'status' => 'error',
                'message' => "Room {$validated['room_number']} exists as a deleted room in this branch. Please choose a different room number.",
            ], 422);
        }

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
            'user_id' => Auth::id(),
            'action' => 'Sub Admin updated Room ' . $room->room_number . ' capacity to ' . $validated['max_beds'] . ' beds',
            'module' => 'ROOMS',
            'record_id' => (string) $room->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Room updated successfully!',
            'data' => $room->fresh()->load('beds'),
        ]);
    }

    public function rentLedger()
    {
        $branch = $this->getActiveBranch();
        $branchIds = $this->getAuthorizedBranchIds();

        $formatUrl = function (?string $path) {
            if (!$path) return null;
            if (str_contains($path, 'Exception') || str_contains($path, 'Error') || str_contains($path, 'Failed') || str_contains($path, 'DioException')) return null;
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) return $path;
            $cleanPath = ltrim(str_replace('storage/', '', $path), '/');
            return asset('storage/' . $cleanPath);
        };

        $duesData = Payment::with(['student.room', 'student.bed', 'branch', 'proof'])
            ->where(function($q) use ($branch, $branchIds) {
                $this->applyBranchScope($q, $branch?->id, $branchIds);
            })
            ->latest()
            ->get()
            ->map(function ($payment) use ($formatUrl) {
                $totalDue = $payment->total_due !== null ? (float)$payment->total_due : (float)$payment->amount;
                $amountPaid = (float)$payment->amount;
                $remainingAmount = (float)($payment->remaining_amount ?? 0);
                $isPartial = $payment->status === 'PARTIALLY_PAID' || ($remainingAmount > 0 && $payment->status !== 'REJECTED');

                $statusLabel = 'Pending Verification';
                if ($payment->status === 'VERIFIED' || $payment->status === 'PAID') {
                    $statusLabel = 'Paid';
                } elseif ($isPartial) {
                    $statusLabel = 'Partially Paid (₹' . number_format($remainingAmount) . ' Left)';
                } elseif ($payment->status === 'REJECTED') {
                    $statusLabel = 'Rejected';
                }

                $resolvedRoom = $payment->student?->room?->room_number ?? $payment->student?->last_room_number;
                $resolvedBed = $payment->student?->bed?->bed_code ?? $payment->student?->last_bed_code;

                return [
                    'id' => $payment->id,
                    'resident_id' => $payment->student ? ($payment->student->app_reference ?? 'N/A') : 'N/A',
                    'student_id' => $payment->student_id,
                    'student_name' => $payment->student ? $payment->student->full_name : 'Resident',
                    'room' => $resolvedRoom ? $resolvedRoom.' ('.($resolvedBed ?: 'Unassigned').')' : 'Unassigned',
                    'rent' => '₹'.number_format($amountPaid),
                    'amount' => $amountPaid,
                    'total_due' => $totalDue,
                    'formatted_total' => '₹'.number_format($totalDue),
                    'remaining_amount' => $remainingAmount,
                    'amount_left' => $remainingAmount,
                    'formatted_left' => '₹'.number_format($remainingAmount),
                    'is_partial' => $isPartial,
                    'due_date' => $payment->due_date ? $payment->due_date->format('d M Y') : 'N/A',
                    'raw_due_date' => $payment->due_date ? $payment->due_date->toDateString() : '',
                    'status' => $statusLabel,
                    'raw_status' => $payment->status,
                    'payment_mode' => $payment->payment_mode ?? 'UPI Transfer',
                    'utr' => $payment->proof ? $payment->proof->utr_number : 'N/A',
                    'proof_id' => $payment->proof?->id,
                    'proof_url' => $this->formatPaymentProofUrl($payment->proof),
                ];
            });

        $students = Student::with(['room', 'bed'])
            ->where('status', 'APPROVED')
            ->where(function($q) use ($branch, $branchIds) {
                $this->applyBranchScope($q, $branch?->id, $branchIds);
            })
            ->get()
            ->map(function ($st) {
                $monthlyRent = (float)($st->bed?->monthly_rent ?? 0);
                $balanceDue = (float)$st->effective_rent_due;
                return [
                    'id' => $st->id,
                    'full_name' => $st->full_name,
                    'app_reference' => $st->app_reference,
                    'room_number' => $st->room ? $st->room->room_number : 'Unassigned',
                    'bed_code' => $st->bed ? $st->bed->bed_code : 'Unassigned',
                    'monthly_rent' => $monthlyRent,
                    'security_deposit' => (float)($st->bed?->security_deposit ?? 0),
                    'rent_status' => $st->rent_status ?? 'DUE',
                    'rent_balance_due' => $balanceDue,
                    'amount_left' => $balanceDue,
                ];
            });

        return view('sub_admin.rent_ledger', [
            'dues' => $duesData,
            'students' => $students,
            'activeBranch' => $branch,
            'branch' => $branch,
        ]);
    }

    public function recordCashPayment(Request $request)
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'payment_type' => ['required', 'string', 'in:RENT,DEPOSIT,ELECTRICITY,OTHER'],
            'amount' => ['required', 'numeric', 'min:1'],
            'total_due' => ['nullable', 'numeric', 'min:0'],
            'remaining_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_mode' => ['nullable', 'string', 'in:CASH,UPI,BANK_TRANSFER,CHEQUE'],
            'payment_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string'],
        ]);

        $student = Student::with(['room', 'bed'])->findOrFail($validated['student_id']);
        if (!in_array($student->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to record payments for this branch.'], 403);
        }
        $amountPaid = (float) $validated['amount'];

        // Determine total expected bill/due
        if (isset($validated['total_due']) && (float)$validated['total_due'] > 0) {
            $totalDue = (float) $validated['total_due'];
        } elseif ($validated['payment_type'] === 'RENT') {
            $totalDue = (float) ($student->bed?->monthly_rent ?? $amountPaid);
        } elseif ($validated['payment_type'] === 'DEPOSIT') {
            $totalDue = (float) ($student->bed?->security_deposit ?? $amountPaid);
        } else {
            $totalDue = $amountPaid;
        }

        // Determine remaining balance left
        if (isset($validated['remaining_amount']) && is_numeric($validated['remaining_amount'])) {
            $remainingAmount = max(0, (float)$validated['remaining_amount']);
        } else {
            $remainingAmount = max(0, $totalDue - $amountPaid);
        }

        $status = $remainingAmount <= 0 ? 'PAID' : 'PARTIALLY_PAID';
        $paymentMode = $validated['payment_mode'] ?? 'CASH';

        DB::transaction(function () use ($validated, $student, $amountPaid, $totalDue, $remainingAmount, $status, $paymentMode) {
            $payment = Payment::create([
                'tx_reference' => 'PAY-'.date('Y').'-'.rand(1000, 9999),
                'student_id' => $student->id,
                'branch_id' => $student->branch_id,
                'payment_type' => $validated['payment_type'],
                'amount' => $amountPaid,
                'total_due' => $totalDue,
                'remaining_amount' => $remainingAmount,
                'payment_mode' => $paymentMode,
                'payment_date' => $validated['payment_date'] ?? now()->toDateString(),
                'status' => $status,
                'paid_at' => now(),
                'verification_remarks' => $validated['remarks'] ?? null,
            ]);

            PaymentProof::create([
                'payment_id' => $payment->id,
                'utr_number' => ($paymentMode === 'CASH' ? 'CASH/' : 'MANUAL/') . rand(100000000000, 999999999999),
                'screenshot_path' => 'uploads/proofs/cash_receipt.png',
                'status' => 'VERIFIED',
                'verified_by' => Auth::id(),
                'verified_at' => now(),
            ]);

            if ($validated['payment_type'] === 'RENT') {
                $student->update([
                    'rent_status' => $status,
                    'rent_balance_due' => $remainingAmount,
                ]);
            } elseif ($validated['payment_type'] === 'DEPOSIT') {
                $student->update([
                    'deposit_status' => $remainingAmount <= 0 ? 'VERIFIED' : 'PARTIALLY_PAID',
                    'deposit_balance_due' => $remainingAmount,
                ]);
            }
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Recorded Manual Payment: Paid ₹'.$amountPaid.', Left ₹'.$remainingAmount.' of Total ₹'.$totalDue.' for '.$student->full_name,
            'module' => 'FINANCE',
            'record_id' => $student->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Payment receipt recorded successfully! Paid: ₹'.number_format($amountPaid).' • Remaining Left: ₹'.number_format($remainingAmount),
        ]);
    }

    public function verifyPayment($id)
    {
        $payment = Payment::where('id', $id)->orWhere('tx_reference', $id)->firstOrFail();
        if (!in_array($payment->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to verify payments for this branch.'], 403);
        }

        DB::transaction(function () use ($payment) {
            $student = $payment->student;
            $paidAmount = max(0.0, (float) ($payment->amount ?? 0));

            $newRentDue = 0.0;
            $newDepositDue = 0.0;

            if ($student) {
                $currRentDue = max(0.0, (float) $student->effective_rent_due);
                $currDepositDue = max(0.0, (float) ($student->deposit_balance_due ?? 0));

                $rentDeduct = min($currRentDue, $paidAmount);
                $leftoverAfterRent = max(0.0, $paidAmount - $rentDeduct);
                $depositDeduct = min($currDepositDue, $leftoverAfterRent);

                $newRentDue = max(0.0, round($currRentDue - $rentDeduct, 2));
                $newDepositDue = max(0.0, round($currDepositDue - $depositDeduct, 2));

                $student->update([
                    'rent_balance_due' => $newRentDue,
                    'deposit_balance_due' => $newDepositDue,
                    'rent_status' => $newRentDue <= 0 ? 'PAID' : ($paidAmount > 0 ? 'PARTIALLY_PAID' : $student->rent_status),
                    'deposit_status' => $newDepositDue <= 0 ? 'PAID' : ($depositDeduct > 0 ? 'PARTIALLY_PAID' : $student->deposit_status),
                ]);
            }

            $totalRemainingAfter = $newRentDue + $newDepositDue;
            $newStatus = $totalRemainingAfter > 0 ? 'PARTIALLY_PAID' : 'VERIFIED';

            $payment->update([
                'status' => $newStatus,
                'remaining_amount' => $totalRemainingAfter,
                'paid_at' => now(),
            ]);

            if ($payment->proof) {
                $payment->proof->update([
                    'status' => 'VERIFIED',
                    'verified_by' => Auth::id(),
                    'verified_at' => now(),
                ]);
            }
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Verified Payment ID: '.$payment->id.' (₹'.$payment->amount.')',
            'module' => 'FINANCE',
            'record_id' => $payment->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Payment verified successfully!',
        ]);
    }

    public function rejectPayment($id)
    {
        $payment = Payment::where('id', $id)->orWhere('tx_reference', $id)->firstOrFail();
        if (!in_array($payment->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to verify payments for this branch.'], 403);
        }

        DB::transaction(function () use ($payment) {
            $payment->update([
                'status' => 'REJECTED',
                'paid_at' => null,
            ]);

            if ($payment->proof) {
                $payment->proof->update([
                    'status' => 'REJECTED',
                    'verified_by' => null,
                ]);
            }

            if ($student = $payment->student) {
                $student->load('bed');
                $student->update([
                    'rent_status' => 'DUE',
                    'rent_balance_due' => (float)($student->bed?->monthly_rent ?? 0),
                ]);
            }
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Rejected Payment ID: '.$payment->id.' (₹'.$payment->amount.')',
            'module' => 'FINANCE',
            'record_id' => $payment->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Payment rejected successfully!',
        ]);
    }

    public function updatePayment(Request $request, $id)
    {
        $payment = Payment::findOrFail($id);
        if (!in_array($payment->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to edit payments for this branch.'], 403);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'total_due' => ['nullable', 'numeric', 'min:0'],
            'remaining_amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'payment_mode' => ['required', 'string'],
            'utr' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:PENDING,PAID,VERIFIED,PARTIALLY_PAID,REJECTED'],
        ]);

        $amount = (float)$validated['amount'];
        $totalDue = isset($validated['total_due']) && (float)$validated['total_due'] > 0 
            ? (float)$validated['total_due'] 
            : (float)($payment->total_due ?? $amount);

        $remainingAmount = isset($validated['remaining_amount']) 
            ? max(0, (float)$validated['remaining_amount']) 
            : max(0, $totalDue - $amount);

        $finalStatus = $validated['status'];
        if (in_array($finalStatus, ['PAID', 'VERIFIED']) && $remainingAmount > 0) {
            $finalStatus = 'PARTIALLY_PAID';
        }

        DB::transaction(function () use ($payment, $validated, $amount, $totalDue, $remainingAmount, $finalStatus) {
            $payment->update([
                'amount' => $amount,
                'total_due' => $totalDue,
                'remaining_amount' => $remainingAmount,
                'due_date' => $validated['due_date'] ?? $payment->due_date,
                'payment_mode' => $validated['payment_mode'],
                'status' => $finalStatus,
                'paid_at' => in_array($finalStatus, ['VERIFIED', 'PAID', 'PARTIALLY_PAID']) ? ($payment->paid_at ?? now()) : null,
            ]);

            if ($payment->proof) {
                $payment->proof->update([
                    'utr_number' => $validated['utr'] ?? $request->input('utr_number') ?? $payment->proof->utr_number,
                    'status' => in_array($finalStatus, ['VERIFIED', 'PAID', 'PARTIALLY_PAID']) ? 'VERIFIED' : 'PENDING',
                ]);
            } else if (!empty($validated['utr']) || $request->filled('utr_number')) {
                PaymentProof::create([
                    'payment_id' => $payment->id,
                    'utr_number' => $validated['utr'] ?? $request->input('utr_number'),
                    'screenshot_path' => 'uploads/proofs/cash_receipt.png',
                    'status' => in_array($finalStatus, ['VERIFIED', 'PAID', 'PARTIALLY_PAID']) ? 'VERIFIED' : 'PENDING',
                    'verified_by' => in_array($finalStatus, ['VERIFIED', 'PAID', 'PARTIALLY_PAID']) ? Auth::id() : null,
                ]);
            }

            if ($student = $payment->student) {
                $student->update([
                    'rent_status' => $finalStatus === 'PARTIALLY_PAID' ? 'PARTIALLY_PAID' : (in_array($finalStatus, ['PAID', 'VERIFIED']) ? 'PAID' : 'DUE'),
                    'rent_balance_due' => $remainingAmount,
                ]);
            }
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Updated Payment ID: '.$payment->id.' (₹'.$validated['amount'].')',
            'module' => 'FINANCE',
            'record_id' => $payment->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Payment updated successfully!',
        ]);
    }

    public function electricityAudit()
    {
        $branch = $this->getActiveBranch();
        $branchIds = $this->getAuthorizedBranchIds();

        $formatUrl = function (?string $path) {
            if (!$path) return null;
            if (str_contains($path, 'Exception') || str_contains($path, 'Error') || str_contains($path, 'Failed') || str_contains($path, 'DioException')) return null;
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) return $path;
            $cleanPath = ltrim(str_replace('storage/', '', $path), '/');
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
                return asset('storage/' . $cleanPath);
            }
            return null;
        };

        $readingsData = ElectricityReading::with(['student.documents', 'room', 'branch'])
            ->where(function($q) use ($branch, $branchIds) {
                $this->applyBranchScope($q, $branch?->id, $branchIds);
            })
            ->latest('id')
            ->get()
            ->map(function ($reading) {
                $photo = $this->formatMeterReadingUrl($reading);
                if (!$photo) {
                    $photo = 'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=600&q=80';
                }

                $initialDoc = $reading->student?->documents?->firstWhere('doc_type', 'INITIAL_METER_PHOTO');
                $initialPhoto = $this->formatDocumentUrl($initialDoc);

                return [
                    'id' => $reading->id,
                    'code' => 'E-2026-'.str_pad($reading->id, 3, '0', STR_PAD_LEFT),
                    'student' => $reading->student ? $reading->student->full_name : 'Resident',
                    'student_id' => $reading->student_id,
                    'room' => $reading->room ? $reading->room->room_number : 'N/A',
                    'prev_reading' => (float)$reading->previous_reading,
                    'curr_reading' => (float)$reading->current_reading,
                    'units' => (float)$reading->units_consumed,
                    'rate' => '₹'.number_format($reading->unit_rate, 2),
                    'raw_rate' => (float)$reading->unit_rate,
                    'total' => '₹'.number_format($reading->total_amount),
                    'raw_total' => (float)$reading->total_amount,
                    'reading_month' => $reading->reading_month,
                    'photo_url' => $photo,
                    'initial_photo_url' => $initialPhoto,
                    'initial_reading' => (float)($reading->student?->initial_meter_reading ?? 0),
                    'date' => $reading->created_at ? $reading->created_at->format('d M Y') : 'N/A',
                    'status' => $reading->status == 'APPROVED' ? 'Approved' : ($reading->status == 'REJECTED' ? 'Rejected' : 'Pending Audit'),
                    'raw_status' => $reading->status,
                ];
            });

        $students = Student::with(['room', 'bed'])
            ->where('status', 'APPROVED')
            ->where(function($q) use ($branch, $branchIds) {
                $this->applyBranchScope($q, $branch?->id, $branchIds);
            })
            ->get();

        $rooms = Room::with(['branch'])
            ->withCount(['beds', 'students' => function($q) {
                $q->whereIn('status', ['APPROVED', 'ACTIVE', 'BED_ALLOCATED', 'KYC_APPROVED']);
            }])
            ->where(function($q) use ($branch, $branchIds) {
                $this->applyBranchScope($q, $branch?->id, $branchIds);
            })
            ->orderBy('room_number')
            ->get();

        return view('sub_admin.electricity_audit', [
            'readings' => $readingsData,
            'students' => $students,
            'rooms' => $rooms,
            'activeBranch' => $branch,
            'branch' => $branch,
        ]);
    }

    public function approveElectricityReading($id)
    {
        $reading = ElectricityReading::findOrFail($id);
        if (!in_array($reading->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to audit readings for this branch.'], 403);
        }

        DB::transaction(function () use ($reading) {
            $reading->update([
                'status' => 'APPROVED',
                'audited_by' => Auth::id(),
            ]);

            if ((float)$reading->total_amount > 0) {
                Payment::firstOrCreate(
                    [
                        'student_id' => $reading->student_id,
                        'payment_type' => 'ELECTRICITY',
                        'tx_reference' => 'ELEC-' . $reading->id . '-' . date('Ym'),
                    ],
                    [
                        'branch_id' => $reading->branch_id,
                        'amount' => $reading->total_amount,
                        'total_due' => $reading->total_amount,
                        'remaining_amount' => $reading->total_amount,
                        'payment_mode' => 'UPI',
                        'payment_date' => now()->toDateString(),
                        'due_date' => now()->addDays(7)->toDateString(),
                        'status' => 'PENDING',
                        'verification_remarks' => 'Electricity Bill for ' . $reading->reading_month . ' (' . $reading->units_consumed . ' units @ ₹' . $reading->unit_rate . ')',
                    ]
                );
            }
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Approved Electricity Bill ID: '.$id.' (₹'.$reading->total_amount.')',
            'module' => 'ELECTRICITY',
            'record_id' => $reading->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Electricity bill of ₹'.number_format($reading->total_amount).' approved and added to dues ledger!',
        ]);
    }

    public function recordMonthlyReading(Request $request)
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'current_reading' => ['required', 'numeric', 'min:0'],
            'reading_month' => ['nullable', 'string'],
            'meter_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        $student = Student::with(['room', 'branch'])->findOrFail($validated['student_id']);
        if (!in_array($student->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to record readings for this branch.'], 403);
        }
        
        $meterPhotoPath = null;
        if ($request->hasFile('meter_photo')) {
            $meterPhotoPath = $request->file('meter_photo')->store('uploads/meter', 'local');
        }

        $lastReading = ElectricityReading::where(function ($q) use ($student) {
            $q->where('student_id', $student->id);
            if ($student->room_id) {
                $q->orWhere('room_id', $student->room_id);
            }
        })->latest('id')->first();

        $currReading = (float) $validated['current_reading'];
        $prevReading = $lastReading 
            ? (float) $lastReading->current_reading 
            : (float) ($student->initial_meter_reading ?? 0.0);

        $units = max(0, round($currReading - $prevReading, 2));
        $rate = $student->branch ? (float) $student->branch->electricity_unit_rate : 10.0;
        $total = round($units * $rate, 2);

        $roomId = $student->room_id;
        if (!$roomId && $student->branch_id) {
            $roomId = \App\Models\Room::where('branch_id', $student->branch_id)->first()?->id;
        }

        $reading = ElectricityReading::create([
            'branch_id' => $student->branch_id,
            'room_id' => $roomId ?? 1,
            'student_id' => $student->id,
            'reading_month' => $validated['reading_month'] ?? date('F Y'),
            'current_reading' => $currReading,
            'previous_reading' => $prevReading,
            'units_consumed' => $units,
            'unit_rate' => $rate,
            'total_amount' => $total,
            'meter_photo_path' => $meterPhotoPath ?? 'uploads/meter/reading.jpg',
            'status' => 'APPROVED',
            'audited_by' => Auth::id(),
        ]);

        if ($total > 0) {
            Payment::create([
                'student_id' => $student->id,
                'branch_id' => $student->branch_id,
                'tx_reference' => 'ELEC-' . $reading->id . '-' . date('Ym'),
                'payment_type' => 'ELECTRICITY',
                'amount' => $total,
                'total_due' => $total,
                'remaining_amount' => $total,
                'payment_mode' => 'UPI',
                'payment_date' => now()->toDateString(),
                'due_date' => now()->addDays(7)->toDateString(),
                'status' => 'PENDING',
                'verification_remarks' => 'Electricity Bill for ' . $reading->reading_month . ' (' . $units . ' units @ ₹' . $rate . ')',
            ]);
        }

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Recorded Month-End Electricity Reading for ' . $student->full_name . ' (' . $units . ' units, ₹' . $total . ')',
            'module' => 'ELECTRICITY',
            'record_id' => $reading->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Monthly electricity reading recorded and bill of ₹' . number_format($total) . ' generated successfully!',
        ]);
    }

    public function rejectElectricityReading($id)
    {
        $reading = ElectricityReading::findOrFail($id);
        if (!in_array($reading->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to audit readings for this branch.'], 403);
        }

        $reading->update([
            'status' => 'REJECTED',
            'audited_by' => Auth::id(),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Rejected Electricity Meter Reading ID: '.$id,
            'module' => 'ELECTRICITY',
            'record_id' => $reading->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Electricity meter reading rejected.',
        ]);
    }

    public function updateElectricityReading(Request $request, $id)
    {
        $reading = ElectricityReading::findOrFail($id);
        if (!in_array($reading->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to edit readings for this branch.'], 403);
        }

        $validated = $request->validate([
            'previous_reading' => ['required', 'numeric', 'min:0'],
            'current_reading' => ['required', 'numeric', 'gte:previous_reading'],
            'unit_rate' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'string', 'in:PENDING,APPROVED,REJECTED'],
        ]);

        $unitsConsumed = $validated['current_reading'] - $validated['previous_reading'];
        $totalAmount = $unitsConsumed * $validated['unit_rate'];

        $reading->update([
            'previous_reading' => $validated['previous_reading'],
            'current_reading' => $validated['current_reading'],
            'units_consumed' => $unitsConsumed,
            'unit_rate' => $validated['unit_rate'],
            'total_amount' => $totalAmount,
            'status' => $validated['status'],
            'audited_by' => ($validated['status'] !== 'PENDING') ? Auth::id() : null,
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Updated Electricity Reading ID: '.$reading->id.' ('.$unitsConsumed.' Units)',
            'module' => 'ELECTRICITY',
            'record_id' => $reading->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Electricity reading updated successfully!',
        ]);
    }

    /**
     * Get Room Electricity Sub-Meter Reading Details (Baseline, Previous, and Active Residents).
     */
    public function getRoomElectricityInfo(Request $request, $roomId)
    {
        $room = Room::with(['branch', 'beds'])->findOrFail($roomId);
        if (!in_array($room->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action for this branch.'], 403);
        }

        $billingMonth = trim($request->query('billing_month', date('Y-m')));
        try {
            $monthDate = \Carbon\Carbon::parse($billingMonth . '-01');
        } catch (\Exception $e) {
            $monthDate = \Carbon\Carbon::now();
        }

        $unitRate = $room->branch && (float)$room->branch->electricity_unit_rate > 0 
            ? (float)$room->branch->electricity_unit_rate 
            : 10.0;

        // 1. Check if a reading for this exact billing month already exists for this room
        $currentMonthReading = ElectricityReading::where('room_id', $room->id)
            ->where(function ($q) use ($billingMonth, $monthDate) {
                $q->where('reading_month', $billingMonth)
                  ->orWhere('reading_month', 'like', '%' . $billingMonth . '%')
                  ->orWhere('reading_month', 'like', '%' . $monthDate->format('F Y') . '%');
            })
            ->latest('id')
            ->first();

        // 2. Find previous reading baseline
        $previousReading = null;
        $baselineSource = 'None';
        $baselinePhotoUrl = null;

        // Look for the most recent reading prior to this one
        $lastReading = ElectricityReading::where('room_id', $room->id)
            ->when($currentMonthReading, function($q) use ($currentMonthReading) {
                $q->where('id', '!=', $currentMonthReading->id);
            })
            ->latest('id')
            ->first();

        if ($lastReading) {
            $previousReading = (float)$lastReading->current_reading;
            $baselineSource = 'Previous Reading (' . $lastReading->reading_month . ')';
            $baselinePhotoUrl = $this->formatMeterReadingUrl($lastReading);
        } else {
            // Check student initial move-in meter readings for this room
            $baselineStudent = Student::with(['documents'])
                ->where('room_id', $room->id)
                ->where(function($q) {
                    $q->whereNotNull('initial_meter_reading')
                      ->orWhereNotNull('initial_meter_photo');
                })
                ->latest('id')
                ->first();

            if ($baselineStudent) {
                $previousReading = (float)($baselineStudent->initial_meter_reading ?? 0);
                $doc = $baselineStudent->documents->firstWhere('doc_type', 'INITIAL_METER_PHOTO');
                $baselinePhotoUrl = $this->formatDocumentUrl($doc);
                $baselineSource = 'Move-In Baseline by ' . ($baselineStudent->full_name ?: 'Resident');
            } else {
                $previousReading = 0.0;
                $baselineSource = 'Default Baseline (0.0 kWh)';
            }
        }

        // Active students in room
        $directStudents = Student::with(['bed'])
            ->where('room_id', $room->id)
            ->whereIn('status', ['APPROVED', 'ACTIVE', 'BED_ALLOCATED', 'KYC_APPROVED'])
            ->get();

        $bedStudents = Student::with(['bed'])
            ->whereHas('bed', function($q) use ($room) {
                $q->where('room_id', $room->id);
            })
            ->whereIn('status', ['APPROVED', 'ACTIVE', 'BED_ALLOCATED', 'KYC_APPROVED'])
            ->get();

        $allocationStudents = Student::with(['bed'])
            ->whereHas('bed.activeAllocation', function($q) use ($room) {
                $q->where('room_id', $room->id);
            })
            ->get();

        $allStudents = $directStudents->merge($bedStudents)->merge($allocationStudents)->unique('id');

        return response()->json([
            'status' => 'success',
            'data' => [
                'room_id' => $room->id,
                'room_number' => $room->room_number,
                'floor_number' => $room->floor_number,
                'sharing_type' => $room->sharing_type,
                'unit_rate' => $unitRate,
                'previous_reading' => $currentMonthReading ? (float)$currentMonthReading->previous_reading : (float)$previousReading,
                'current_reading' => $currentMonthReading ? (float)$currentMonthReading->current_reading : null,
                'units_consumed' => $currentMonthReading ? (float)$currentMonthReading->units_consumed : null,
                'total_bill' => $currentMonthReading ? (float)$currentMonthReading->total_amount : null,
                'meter_photo_url' => $currentMonthReading ? $this->formatMeterReadingUrl($currentMonthReading) : null,
                'baseline_photo_url' => $baselinePhotoUrl,
                'baseline_source' => $baselineSource,
                'has_saved_reading' => $currentMonthReading !== null,
                'active_residents' => $allStudents->map(function($st) {
                    return [
                        'id' => $st->id,
                        'name' => $st->full_name,
                        'phone' => $st->phone,
                        'bed_code' => $st->bed?->bed_code ?? 'Bed Unassigned',
                        'joining_date' => $st->joining_date ? $st->joining_date->format('d M Y') : ($st->created_at ? $st->created_at->format('d M Y') : 'N/A'),
                    ];
                })->values(),
            ]
        ]);
    }

    /**
     * Calculate Pro-Rata Room Electricity Split based on resident move-in dates & days stayed.
     */
    public function calculateElectricitySplit(Request $request)
    {
        $validated = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'billing_month' => ['required', 'string'],
            'previous_reading' => ['nullable', 'numeric', 'min:0'],
            'current_reading' => ['nullable', 'numeric', 'min:0'],
            'unit_rate' => ['nullable', 'numeric', 'min:0'],
            'total_bill' => ['nullable', 'numeric', 'min:0'],
        ]);

        $room = Room::with(['branch', 'beds'])->findOrFail($validated['room_id']);
        if (!in_array($room->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission for this branch.'], 403);
        }

        $monthStr = trim($validated['billing_month']);
        try {
            $dateObj = \Carbon\Carbon::parse($monthStr . '-01');
        } catch (\Exception $e) {
            $dateObj = \Carbon\Carbon::now();
        }

        $startOfMonth = $dateObj->copy()->startOfMonth();
        $endOfMonth = $dateObj->copy()->endOfMonth();
        $daysInMonth = (int) $startOfMonth->daysInMonth;

        $previousReading = isset($validated['previous_reading']) ? (float)$validated['previous_reading'] : 0.0;
        $currentReading = isset($validated['current_reading']) ? (float)$validated['current_reading'] : null;
        $unitRate = isset($validated['unit_rate']) && (float)$validated['unit_rate'] > 0
            ? (float)$validated['unit_rate']
            : ($room->branch && (float)$room->branch->electricity_unit_rate > 0 ? (float)$room->branch->electricity_unit_rate : 10.0);

        if ($currentReading !== null) {
            $unitsConsumed = max(0, round($currentReading - $previousReading, 2));
            $totalBill = round($unitsConsumed * $unitRate, 2);
        } else {
            $totalBill = isset($validated['total_bill']) && (float)$validated['total_bill'] > 0
                ? (float)$validated['total_bill']
                : 0.0;
            $unitsConsumed = $unitRate > 0 ? round($totalBill / $unitRate, 2) : 0.0;
        }

        // Auto-pull from latest electricity reading for room if total_bill not passed and current_reading not passed
        if ($totalBill <= 0) {
            $latestReading = ElectricityReading::where('room_id', $room->id)
                ->where(function ($q) use ($startOfMonth, $monthStr) {
                    $q->where('reading_month', $monthStr)
                      ->orWhere('reading_month', 'like', '%' . $startOfMonth->format('F Y') . '%')
                      ->orWhere('reading_month', 'like', '%' . $monthStr . '%');
                })
                ->latest('id')
                ->first();

            if ($latestReading && (float)$latestReading->total_amount > 0) {
                $totalBill = (float)$latestReading->total_amount;
                $previousReading = (float)$latestReading->previous_reading;
                $currentReading = (float)$latestReading->current_reading;
                $unitsConsumed = (float)$latestReading->units_consumed;
                $unitRate = (float)$latestReading->unit_rate;
            }
        }

        if ($totalBill <= 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please enter a Current Meter Reading (greater than Previous Reading) or a Total Room Bill amount greater than ₹0.'
            ], 422);
        }

        // Collect all active residents allocated to this room
        $directStudents = Student::with(['bed'])
            ->where('room_id', $room->id)
            ->whereIn('status', ['APPROVED', 'ACTIVE', 'BED_ALLOCATED', 'KYC_APPROVED'])
            ->get();

        $bedStudents = Student::with(['bed'])
            ->whereHas('bed', function($q) use ($room) {
                $q->where('room_id', $room->id);
            })
            ->whereIn('status', ['APPROVED', 'ACTIVE', 'BED_ALLOCATED', 'KYC_APPROVED'])
            ->get();

        $allocationStudents = Student::with(['bed'])
            ->whereHas('bed.activeAllocation', function($q) use ($room) {
                $q->where('room_id', $room->id);
            })
            ->get();

        $allStudents = $directStudents->merge($bedStudents)->merge($allocationStudents)->unique('id');

        if ($allStudents->isEmpty()) {
            return response()->json([
                'status' => 'error',
                'message' => "No active residents found in Room {$room->room_number}."
            ], 422);
        }

        // Build occupant stay intervals
        $occupants = [];
        foreach ($allStudents as $st) {
            $joinDate = $st->joining_date 
                ? \Carbon\Carbon::parse($st->joining_date) 
                : ($st->created_at ? \Carbon\Carbon::parse($st->created_at) : $startOfMonth->copy());

            if ($joinDate->gt($endOfMonth)) {
                $startDay = $daysInMonth + 1; // Not present this month
            } elseif ($joinDate->lt($startOfMonth)) {
                $startDay = 1;
            } else {
                $startDay = (int) $joinDate->day;
            }

            $endDay = $daysInMonth;

            $occupants[] = [
                'id' => $st->id,
                'name' => $st->full_name ?: 'Resident #' . $st->id,
                'phone' => $st->phone ?: 'N/A',
                'bed_code' => $st->bed ? $st->bed->bed_code : 'Bed N/A',
                'joining_date' => $joinDate->format('d M Y'),
                'raw_joining_date' => $joinDate->format('Y-m-d'),
                'start_day' => $startDay,
                'end_day' => $endDay,
            ];
        }

        $dailyCost = $totalBill / $daysInMonth;
        $studentDailyShares = [];
        $studentDaysActive = [];
        $activeSetsByDay = [];

        foreach ($occupants as $occ) {
            $studentDailyShares[$occ['id']] = 0.0;
            $studentDaysActive[$occ['id']] = 0;
        }

        // Day-by-Day Integration
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $activeOnDay = [];
            foreach ($occupants as $occ) {
                if ($day >= $occ['start_day'] && $day <= $occ['end_day']) {
                    $activeOnDay[] = $occ['id'];
                }
            }
            $activeSetsByDay[$day] = $activeOnDay;
            $count = count($activeOnDay);
            if ($count > 0) {
                $costPerPerson = $dailyCost / $count;
                foreach ($activeOnDay as $sid) {
                    $studentDailyShares[$sid] += $costPerPerson;
                    $studentDaysActive[$sid]++;
                }
            }
        }

        // Group consecutive days with identical occupant sets into Periods
        $periods = [];
        $currentPeriod = null;
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $occupantSet = $activeSetsByDay[$day];
            sort($occupantSet);
            $setKey = implode(',', $occupantSet);

            if ($currentPeriod === null || $currentPeriod['key'] !== $setKey) {
                if ($currentPeriod !== null) {
                    $periods[] = $currentPeriod;
                }
                $currentPeriod = [
                    'key' => $setKey,
                    'from_day' => $day,
                    'to_day' => $day,
                    'occupant_ids' => $occupantSet,
                    'count' => count($occupantSet),
                ];
            } else {
                $currentPeriod['to_day'] = $day;
            }
        }
        if ($currentPeriod !== null) {
            $periods[] = $currentPeriod;
        }

        // Format periods with human-readable dates and labels
        $occupantsById = collect($occupants)->keyBy('id');
        $formattedPeriods = [];
        foreach ($periods as $idx => $p) {
            $pDays = ($p['to_day'] - $p['from_day']) + 1;
            $fromDateStr = $startOfMonth->copy()->addDays($p['from_day'] - 1)->format('d M');
            $toDateStr = $startOfMonth->copy()->addDays($p['to_day'] - 1)->format('d M');
            $pTotalCost = round($pDays * $dailyCost, 2);
            $pCostPerPerson = $p['count'] > 0 ? round($pTotalCost / $p['count'], 2) : 0;

            $occupantNames = [];
            foreach ($p['occupant_ids'] as $sid) {
                if (isset($occupantsById[$sid])) {
                    $occupantNames[] = $occupantsById[$sid]['name'] . ' (' . $occupantsById[$sid]['bed_code'] . ')';
                }
            }

            $formattedPeriods[] = [
                'period_num' => $idx + 1,
                'label' => "Period " . ($idx + 1) . ": {$fromDateStr} - {$toDateStr} ({$pDays} Days)",
                'range' => "{$fromDateStr} - {$toDateStr}",
                'from_day' => $p['from_day'],
                'to_day' => $p['to_day'],
                'days' => $pDays,
                'count' => $p['count'],
                'occupant_names' => $occupantNames,
                'period_cost' => $pTotalCost,
                'cost_per_person' => $pCostPerPerson,
            ];
        }

        // Per-occupant calculations
        $shares = [];
        $totalRounded = 0;
        foreach ($occupants as $occ) {
            $sid = $occ['id'];
            $exact = $studentDailyShares[$sid];
            $rounded = (int) round($exact);
            $totalRounded += $rounded;

            $periodShares = [];
            foreach ($formattedPeriods as $fp) {
                $pObj = $periods[$fp['period_num'] - 1];
                if (in_array($sid, $pObj['occupant_ids'])) {
                    $periodShares[] = [
                        'period_num' => $fp['period_num'],
                        'period_label' => $fp['label'],
                        'days' => $fp['days'],
                        'occupants' => $fp['count'],
                        'share' => $fp['cost_per_person'],
                    ];
                }
            }

            $shares[$sid] = [
                'student_id' => $sid,
                'name' => $occ['name'],
                'phone' => $occ['phone'],
                'bed_code' => $occ['bed_code'],
                'joining_date' => $occ['joining_date'],
                'days_active' => $studentDaysActive[$sid],
                'exact_share' => round($exact, 2),
                'calculated_share' => $rounded,
                'period_shares' => $periodShares,
            ];
        }

        // Balance round-off difference with occupant who stayed the most days
        $diff = (int) round($totalBill) - $totalRounded;
        if ($diff !== 0 && !empty($shares)) {
            $highestKey = array_keys($shares)[0];
            $maxDays = -1;
            foreach ($shares as $k => $s) {
                if ($s['days_active'] > $maxDays) {
                    $maxDays = $s['days_active'];
                    $highestKey = $k;
                }
            }
            $shares[$highestKey]['calculated_share'] += $diff;
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'room' => [
                    'id' => $room->id,
                    'room_number' => $room->room_number,
                    'floor_number' => $room->floor_number,
                    'sharing_type' => $room->sharing_type,
                ],
                'billing_month' => $startOfMonth->format('F Y'),
                'billing_month_code' => $monthStr,
                'previous_reading' => $previousReading,
                'current_reading' => $currentReading,
                'units_consumed' => $unitsConsumed,
                'unit_rate' => $unitRate,
                'total_bill' => $totalBill,
                'days_in_month' => $daysInMonth,
                'daily_cost' => round($dailyCost, 2),
                'periods' => $formattedPeriods,
                'occupant_shares' => array_values($shares),
                'sum_shares' => array_sum(array_column($shares, 'calculated_share')),
            ]
        ]);
    }

    /**
     * Push Calculated Pro-Rata Electricity Bills to Residents' Dues Ledger.
     */
    public function pushElectricitySplitDues(Request $request)
    {
        $validated = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'billing_month' => ['required', 'string'],
            'total_bill' => ['required', 'numeric', 'min:0'],
            'previous_reading' => ['nullable', 'numeric', 'min:0'],
            'current_reading' => ['nullable', 'numeric', 'min:0'],
            'unit_rate' => ['nullable', 'numeric', 'min:0'],
            'units_consumed' => ['nullable', 'numeric', 'min:0'],
            'meter_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'splits' => ['required', 'array', 'min:1'],
            'splits.*.student_id' => ['required', 'exists:students,id'],
            'splits.*.amount' => ['required', 'numeric', 'min:0'],
            'splits.*.days_active' => ['nullable', 'numeric'],
        ]);

        $room = Room::findOrFail($validated['room_id']);
        if (!in_array($room->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action for this branch.'], 403);
        }

        $createdPayments = [];

        DB::transaction(function () use ($room, $request, $validated, &$createdPayments) {
            $meterPhotoPath = null;
            if ($request->hasFile('meter_photo')) {
                $meterPhotoPath = $request->file('meter_photo')->store('uploads/meter', 'local');
            }

            $primaryStudentId = !empty($validated['splits']) ? $validated['splits'][0]['student_id'] : null;

            $prevReading = (float)($request->previous_reading ?? 0);
            $currReading = $request->filled('current_reading') ? (float)$request->current_reading : $prevReading;
            $units = $request->filled('units_consumed') 
                ? (float)$request->units_consumed 
                : max(0, round($currReading - $prevReading, 2));
            $rate = $request->filled('unit_rate') ? (float)$request->unit_rate : 10.0;

            // Save / Update official ElectricityReading for this room & month
            ElectricityReading::updateOrCreate(
                [
                    'room_id' => $room->id,
                    'reading_month' => $validated['billing_month'],
                ],
                [
                    'branch_id' => $room->branch_id,
                    'student_id' => $primaryStudentId ?? ($room->students()->first()?->id ?? 1),
                    'previous_reading' => $prevReading,
                    'current_reading' => $currReading,
                    'units_consumed' => $units,
                    'unit_rate' => $rate,
                    'total_amount' => (float)$validated['total_bill'],
                    'meter_photo_path' => $meterPhotoPath ?? 'uploads/meter/room_reading.jpg',
                    'status' => 'APPROVED',
                    'audited_by' => Auth::id(),
                ]
            );

            foreach ($validated['splits'] as $split) {
                $amount = (float)$split['amount'];
                if ($amount <= 0) continue;

                $student = Student::where('branch_id', $room->branch_id)->find($split['student_id']);
                if (!$student) continue;

                $daysActive = $split['days_active'] ?? 30;
                $monthCode = preg_replace('/[^0-9]/', '', $validated['billing_month']);
                if (empty($monthCode)) {
                    $monthCode = date('Ym');
                }
                $txRef = 'ELEC-SPLIT-R' . $room->room_number . '-S' . $student->id . '-' . $monthCode;

                $payment = Payment::updateOrCreate(
                    [
                        'tx_reference' => $txRef,
                    ],
                    [
                        'student_id' => $student->id,
                        'branch_id' => $student->branch_id ?? $room->branch_id,
                        'payment_type' => 'ELECTRICITY',
                        'amount' => $amount,
                        'total_due' => $amount,
                        'remaining_amount' => $amount,
                        'payment_mode' => 'UPI',
                        'payment_date' => now()->toDateString(),
                        'due_date' => now()->addDays(7)->toDateString(),
                        'status' => 'PENDING',
                        'verification_remarks' => "Room {$room->room_number} Light Bill ({$validated['billing_month']}) - {$units} units @ ₹{$rate}/u, {$daysActive} days stay share: ₹" . number_format($amount),
                    ]
                );

                $createdPayments[] = $payment;
            }
        });

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Generated & Pushed Electricity Split Bills for Room ' . $room->room_number . ' (' . count($createdPayments) . ' residents, Total: ₹' . number_format($validated['total_bill']) . ')',
            'module' => 'ELECTRICITY',
            'record_id' => $room->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Successfully generated and pushed light bills for ' . count($createdPayments) . ' residents in Room ' . $room->room_number . '!',
            'count' => count($createdPayments),
        ]);
    }

    public function complaints()
    {
        $branch = $this->getActiveBranch();
        $branchIds = $this->getAuthorizedBranchIds();

        $ticketsData = Complaint::with(['student', 'room', 'branch'])
            ->where(function($q) use ($branch, $branchIds) {
                $this->applyBranchScope($q, $branch?->id, $branchIds);
            })
            ->latest()
            ->get()
            ->map(function ($complaint) {
                return [
                    'ticket' => $complaint->ticket_number,
                    'student' => $complaint->student ? $complaint->student->full_name : 'Resident',
                    'room' => $complaint->room ? $complaint->room->room_number : 'N/A',
                    'category' => $complaint->category,
                    'title' => $complaint->subject,
                    'priority' => ucfirst(strtolower($complaint->priority)),
                    'date' => $complaint->created_at ? $complaint->created_at->format('d M Y') : 'N/A',
                    'status' => in_array($complaint->status, ['RESOLVED', 'Resolved', 'SOLVED', 'Solved']) ? 'Resolved' : (in_array($complaint->status, ['IN_PROGRESS', 'In Progress']) ? 'In Progress' : (in_array($complaint->status, ['OPEN', 'Open']) ? 'Open' : 'Pending')),
                    'db_id' => $complaint->id,
                    'raw_status' => $complaint->status,
                    'raw_priority' => $complaint->priority,
                    'description' => $complaint->description,
                    'resolution_remarks' => $complaint->resolution_remarks,
                ];
            });

        return view('sub_admin.complaints', [
            'tickets' => $ticketsData,
            'activeBranch' => $branch,
            'branch' => $branch,
        ]);
    }

    public function updateComplaint(Request $request, $id)
    {
        $complaint = Complaint::findOrFail($id);
        if (!in_array($complaint->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to manage complaints for this branch.'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:PENDING,OPEN,IN_PROGRESS,RESOLVED'],
            'priority' => ['required', 'string', 'in:LOW,MEDIUM,HIGH'],
            'resolution_remarks' => ['nullable', 'string'],
        ]);

        $updateData = [
            'status' => $validated['status'],
            'priority' => $validated['priority'],
            'resolution_remarks' => $validated['resolution_remarks'] ?? null,
        ];

        if ($validated['status'] === 'RESOLVED') {
            $updateData['resolved_at'] = now();
            $updateData['resolved_by'] = Auth::id();
        } else {
            $updateData['resolved_at'] = null;
            $updateData['resolved_by'] = null;
        }

        $complaint->update($updateData);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Updated Complaint Status: '.$complaint->ticket_number.' to '.$validated['status'],
            'module' => 'COMPLAINT',
            'record_id' => $complaint->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Ticket updated successfully!',
        ]);
    }

    public function destroyComplaint($id)
    {
        $complaint = Complaint::findOrFail($id);
        if (!in_array($complaint->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to delete complaints for this branch.'], 403);
        }

        $complaint->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Deleted Complaint Ticket: '.$complaint->ticket_number,
            'module' => 'COMPLAINT',
            'record_id' => $complaint->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Ticket deleted successfully.',
        ]);
    }

    public function broadcastNotice(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'category' => ['required', 'string'],
            'is_important' => ['nullable', 'boolean'],
        ]);

        $branch = $this->getActiveBranch();
        if (!Auth::user()->isSuperAdmin() && !$branch) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: No branch assigned to your account.'], 403);
        }

        $announcement = Announcement::create([
            'branch_id' => $branch ? $branch->id : null,
            'title' => $validated['title'],
            'content' => $validated['content'],
            'category' => strtoupper(str_replace(' ', '_', $validated['category'])),
            'is_important' => $request->boolean('is_important', true),
            'created_by' => Auth::id(),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Broadcasted Branch Notice: '.$validated['title'],
            'module' => 'ANNOUNCEMENT',
            'record_id' => $announcement->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Notice broadcasted to Flutter Student Mobile App!',
            'data' => $announcement,
        ]);
    }

    public function destroyPayment($id)
    {
        $payment = Payment::findOrFail($id);
        if (!in_array($payment->branch_id, $this->getAuthorizedBranchIds())) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized action: You do not have permission to delete payments for this branch.'], 403);
        }
        $payment->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Deleted Payment ID: '.$payment->id,
            'module' => 'FINANCE',
            'record_id' => $payment->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Payment deleted successfully.',
        ]);
    }

    public function getSidebarCounts()
    {
        $branch = $this->getActiveBranch();
        $branchId = $branch ? $branch->id : null;
        $branchIds = $branchId ? [$branchId] : $this->getAuthorizedBranchIds();

        // Calculate counts strictly scoped to the active branch
        $totalBeds = Bed::whereHas('room', function($q) use ($branchId, $branchIds) {
            $this->applyBranchScope($q, $branchId, $branchIds);
        })->count();

        $occupiedBeds = Bed::where('status', 'OCCUPIED')->whereHas('room', function($q) use ($branchId, $branchIds) {
            $this->applyBranchScope($q, $branchId, $branchIds);
        })->count();

        $availableBeds = Bed::where('status', 'AVAILABLE')->whereHas('room', function($q) use ($branchId, $branchIds) {
            $this->applyBranchScope($q, $branchId, $branchIds);
        })->count();

        $pendingRegs = RegistrationRequest::whereIn('status', ['PENDING', 'pending'])
            ->whereHas('student', function ($sq) {
                $sq->whereNull('deleted_at');
            })
            ->where(function($q) use ($branchId, $branchIds) {
                $this->applyBranchScope($q, $branchId, $branchIds);
            })->count();

        $pendingProofs = PaymentProof::whereIn('status', ['PENDING', 'pending'])
            ->whereHas('payment', function($q) use ($branchId, $branchIds) {
                $this->applyBranchScope($q, $branchId, $branchIds);
            })->count();

        $overdueRents = Student::where('rent_status', 'DUE')
            ->where(function($q) use ($branchId, $branchIds) {
                $this->applyBranchScope($q, $branchId, $branchIds);
            })->count();

        $pendingPasswordResets = PasswordResetRequest::where('status', 'PENDING')
            ->where(function($q) use ($branchId, $branchIds) {
                $this->applyBranchScope($q, $branchId, $branchIds);
            })->count();

        $pendingComplaints = Complaint::whereNotIn('status', ['RESOLVED', 'CLOSED', 'Resolved', 'Solved'])
            ->where(function($q) use ($branchId, $branchIds) {
                $this->applyBranchScope($q, $branchId, $branchIds);
            })->count();

        $monthlyRevenue = Payment::where(function($q) use ($branchId, $branchIds) {
                $this->applyBranchScope($q, $branchId, $branchIds);
            })
            ->whereIn('status', ['PAID', 'VERIFIED'])
            ->whereMonth('payment_date', now()->month)
            ->whereYear('payment_date', now()->year)
            ->sum('amount');

        return response()->json([
            'pending_registrations' => $pendingRegs,
            'pending_payments' => $pendingProofs,
            'pending_complaints' => $pendingComplaints,
            'pending_password_resets' => $pendingPasswordResets,
            'occupied_beds' => $occupiedBeds,
            'available_beds' => $availableBeds,
            'total_beds' => $totalBeds,
            'occupancy_rate' => $totalBeds > 0 ? round(($occupiedBeds / $totalBeds) * 100, 1) . '%' : '0%',
            'pending_verifications' => $pendingRegs + $pendingProofs,
            'overdue_rents' => $overdueRents,
            'monthly_revenue' => '₹' . number_format($monthlyRevenue),
        ]);
    }

    public function getComplaintsData()
    {
        $branch = $this->getActiveBranch();
        $branchIds = $this->getAuthorizedBranchIds();

        $ticketsData = Complaint::with(['student', 'room', 'branch'])
            ->where(function($q) use ($branch, $branchIds) {
                $this->applyBranchScope($q, $branch?->id, $branchIds);
            })
            ->latest()
            ->get()
            ->map(function ($complaint) {
                return [
                    'ticket' => $complaint->ticket_number,
                    'student' => $complaint->student ? $complaint->student->full_name : 'Resident',
                    'room' => $complaint->room ? $complaint->room->room_number : 'N/A',
                    'category' => $complaint->category,
                    'title' => $complaint->subject,
                    'priority' => ucfirst(strtolower($complaint->priority)),
                    'date' => $complaint->created_at ? $complaint->created_at->format('d M Y') : 'N/A',
                    'status' => in_array($complaint->status, ['RESOLVED', 'Resolved', 'SOLVED', 'Solved']) ? 'Resolved' : (in_array($complaint->status, ['IN_PROGRESS', 'In Progress']) ? 'In Progress' : (in_array($complaint->status, ['OPEN', 'Open']) ? 'Open' : 'Pending')),
                    'db_id' => $complaint->id,
                    'raw_status' => $complaint->status,
                    'raw_priority' => $complaint->priority,
                    'description' => $complaint->description,
                    'resolution_remarks' => $complaint->resolution_remarks,
                ];
            });

        return response()->json($ticketsData);
    }

    public function viewDocument($id)
    {
        $doc = StudentDocument::with('student')->findOrFail($id);
        $student = $doc->student;
        if (!$student || !in_array($student->branch_id, $this->getAuthorizedBranchIds())) {
            abort(403, 'Unauthorized access to document.');
        }

        $cleanPath = ltrim(str_replace('storage/', '', (string) $doc->file_path), '/');
        if ($cleanPath === '' || str_contains($cleanPath, '..') || !str_starts_with($cleanPath, 'uploads/')) {
            abort(400, 'Invalid document path.');
        }

        $headers = ['Cache-Control' => 'private, no-store, max-age=0'];
        if (\Illuminate\Support\Facades\Storage::disk('local')->exists($cleanPath)) {
            return \Illuminate\Support\Facades\Storage::disk('local')->response($cleanPath, null, $headers);
        }
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
            return \Illuminate\Support\Facades\Storage::disk('public')->response($cleanPath, null, $headers);
        }

        abort(404, 'Document file not found.');
    }

    public function viewPaymentProof($id)
    {
        $proof = PaymentProof::with('payment')->findOrFail($id);
        $payment = $proof->payment;
        if (!$payment || !in_array($payment->branch_id, $this->getAuthorizedBranchIds())) {
            abort(403, 'Unauthorized access to payment proof.');
        }

        $cleanPath = ltrim(str_replace('storage/', '', (string) $proof->screenshot_path), '/');
        if ($cleanPath === '' || str_contains($cleanPath, '..') || !str_starts_with($cleanPath, 'uploads/')) {
            abort(400, 'Invalid payment proof path.');
        }

        $headers = ['Cache-Control' => 'private, no-store, max-age=0'];
        if (\Illuminate\Support\Facades\Storage::disk('local')->exists($cleanPath)) {
            return \Illuminate\Support\Facades\Storage::disk('local')->response($cleanPath, null, $headers);
        }
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
            return \Illuminate\Support\Facades\Storage::disk('public')->response($cleanPath, null, $headers);
        }

        abort(404, 'Payment proof file not found.');
    }

    public function viewMeterPhoto($id)
    {
        $reading = ElectricityReading::findOrFail($id);
        if (!in_array($reading->branch_id, $this->getAuthorizedBranchIds())) {
            abort(403, 'Unauthorized access to meter photo.');
        }

        $cleanPath = ltrim(str_replace('storage/', '', (string) $reading->meter_photo_path), '/');
        if ($cleanPath === '' || str_contains($cleanPath, '..') || !str_starts_with($cleanPath, 'uploads/')) {
            abort(400, 'Invalid meter photo path.');
        }

        $headers = ['Cache-Control' => 'private, no-store, max-age=0'];
        if (\Illuminate\Support\Facades\Storage::disk('local')->exists($cleanPath)) {
            return \Illuminate\Support\Facades\Storage::disk('local')->response($cleanPath, null, $headers);
        }
        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
            return \Illuminate\Support\Facades\Storage::disk('public')->response($cleanPath, null, $headers);
        }

        abort(404, 'Meter photo file not found.');
    }

    public function passwordRequests(Request $request)
    {
        $branchIds = $this->getAuthorizedBranchIds();
        $branch = $this->getActiveBranch();

        $requests = PasswordResetRequest::with(['user', 'student.room', 'student.bed', 'branch', 'resolver'])
            ->where(function ($q) use ($branchIds) {
                $q->whereIn('branch_id', $branchIds)
                  ->orWhereHas('student', function ($sq) use ($branchIds) {
                      $sq->whereIn('branch_id', $branchIds);
                  });
            })
            ->latest()
            ->get();

        $branchStudents = Student::with(['user', 'room', 'bed'])
            ->whereIn('branch_id', $branchIds)
            ->where('status', 'APPROVED')
            ->orderBy('full_name')
            ->get();

        return view('sub_admin.password_requests', [
            'requests' => $requests,
            'branchStudents' => $branchStudents,
            'activeBranch' => $branch,
            'branch' => $branch,
        ]);
    }

    public function resetPasswordRequest($id, Request $request)
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:6'],
        ]);

        $resetReq = PasswordResetRequest::with(['user', 'student'])->findOrFail($id);
        $branchIds = $this->getAuthorizedBranchIds();

        $reqBranchId = $resetReq->branch_id ?? $resetReq->student?->branch_id;
        if (!$reqBranchId || !in_array($reqBranchId, $branchIds)) {
            abort(403, 'Unauthorized access: Cannot reset password for resident of another branch.');
        }

        $user = $resetReq->user;
        if (!$user || $user->role !== 'STUDENT') {
            abort(403, 'Unauthorized action: Password reset requests are restricted to resident accounts.');
        }
        $user->password = Hash::make($validated['new_password']);
        $user->setRememberToken(Str::random(60));
        $user->tokens()->delete();
        $user->save();

        $resetReq->update([
            'status' => 'RESOLVED',
            'resolved_by' => Auth::id(),
            'resolved_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'Reset student password via request ID: '.$resetReq->id.' for User: '.$user->name.' ('.$user->phone.')',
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
        $branchIds = $this->getAuthorizedBranchIds();

        if (!in_array($student->branch_id, $branchIds)) {
            abort(403, 'Unauthorized access: Cannot reset password for resident of another branch.');
        }

        $user = ($student->user && $student->user->role === 'STUDENT') ? $student->user : null;

        if (!$user) {
            $last10 = $student->phone ? substr(preg_replace('/[^0-9]/', '', $student->phone), -10) : null;
            $candidateQuery = User::where('role', 'STUDENT')
                ->whereDoesntHave('studentProfile', function ($q) use ($student) {
                    $q->where('id', '!=', $student->id)
                      ->where('branch_id', '!=', $student->branch_id);
                })
                ->where(function ($q) use ($student, $last10) {
                    $hasCondition = false;
                    if ($last10) {
                        $q->whereRaw('SUBSTR(REPLACE(REPLACE(REPLACE(phone, "+", ""), " ", ""), "-", ""), -10) = ?', [$last10]);
                        $hasCondition = true;
                    }
                    if ($student->email) {
                        if ($hasCondition) {
                            $q->orWhere('email', $student->email);
                        } else {
                            $q->where('email', $student->email);
                            $hasCondition = true;
                        }
                    }
                    if (!$hasCondition) {
                        $q->whereRaw('1 = 0');
                    }
                });

            $user = $candidateQuery->first();
        }

        if (!$user) {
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
            if ($student->user_id !== $user->id) {
                $student->user_id = $user->id;
                $student->save();
            }

            $user->password = Hash::make($validated['new_password']);
            $user->status = 'ACTIVE';
            $user->setRememberToken(Str::random(60));
            $user->tokens()->delete();
            $user->save();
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
            'action' => 'Direct reset student password for: '.$user->name.' ('.$user->phone.')',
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

    public function students()
    {
        $branchIds = $this->getAuthorizedBranchIds();
        $branches = Branch::whereIn('id', $branchIds)->orderBy('name')->get();
        $students = Student::with(['branch', 'room', 'bed'])
            ->whereIn('branch_id', $branchIds)
            ->whereNotIn('status', ['EXITED', 'VACATED', 'REJECTED'])
            ->latest()
            ->get();

        $rooms = Room::with('beds')->whereIn('branch_id', $branchIds)->orderBy('room_number')->get();

        return view('sub_admin.students', [
            'students' => $students,
            'branches' => $branches,
            'rooms' => $rooms,
        ]);
    }

    public function storeStudent(Request $request)
    {
        $branchIds = $this->getAuthorizedBranchIds();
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
        ]);

        if (!in_array((int) $validated['branch_id'], $branchIds)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized branch selection.'], 403);
        }

        $newBed = null;
        if ($request->filled('bed_id')) {
            $newBed = Bed::with('room')->findOrFail((int) $request->input('bed_id'));
            if (!$newBed->room || (int) $newBed->room->branch_id !== (int) $validated['branch_id']) {
                return response()->json(['status' => 'error', 'message' => 'Selected bed does not belong to the selected PG branch.'], 422);
            }
            $occupiedByOther = Student::where('bed_id', $newBed->id)
                ->whereNotIn('status', ['EXITED', 'VACATED', 'REJECTED'])
                ->exists();
            if ($occupiedByOther || strtoupper((string) $newBed->status) === 'MAINTENANCE') {
                return response()->json(['status' => 'error', 'message' => "Bed {$newBed->bed_code} is already occupied or under maintenance."], 422);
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
                'app_reference' => 'REG-' . date('Y') . '-' . random_int(1000, 9999),
                'full_name' => $validated['full_name'],
                'phone' => $validated['phone'],
                'email' => !empty($validated['email']) ? $validated['email'] : ($validated['phone'] . '@student.rudrapg.in'),
                'joining_date' => $joiningDate,
                'aadhaar_number' => (string) ($validated['aadhaar_number'] ?? ''),
                'pan_number' => $validated['pan_number'] ?? null,
                'parent_name' => (string) ($validated['parent_name'] ?? ''),
                'parent_phone' => (string) ($validated['parent_phone'] ?? ''),
                'emergency_contact' => (string) ($validated['emergency_contact'] ?? ''),
                'current_address' => (string) ($validated['current_address'] ?? ''),
                'initial_meter_reading' => (float) ($validated['initial_meter_reading'] ?? 0),
                'stay_type' => $stayType,
                'daily_rate' => $dailyRate,
                'rent_balance_due' => $rentBalanceDue,
                'deposit_balance_due' => $securityDeposit,
                'kyc_status' => $newBed ? 'APPROVED' : 'PENDING',
                'rent_status' => 'PENDING',
                'status' => $newBed ? 'ACTIVE' : 'PENDING',
            ]);

            if ($newBed) {
                $newBed->update(['status' => 'OCCUPIED']);
            } else {
                \App\Models\RegistrationRequest::create([
                    'student_id' => $student->id,
                    'branch_id' => $student->branch_id,
                    'app_reference' => $student->app_reference,
                    'status' => 'PENDING',
                ]);
            }

            return $student;
        });

        return response()->json([
            'status' => 'success',
            'message' => "Student {$student->full_name} added successfully.",
        ]);
    }

    public function updateStudent(Request $request, $id)
    {
        $student = Student::findOrFail($id);
        $branchIds = $this->getAuthorizedBranchIds();

        if (!in_array($student->branch_id, $branchIds)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized access: Resident belongs to another branch.'], 403);
        }

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($student->user_id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->user_id)],
            'joining_date' => ['nullable', 'date'],
            'aadhaar_number' => ['nullable', 'string', 'max:30'],
            'pan_number' => ['nullable', 'string', 'max:40'],
            'parent_name' => ['nullable', 'string', 'max:255'],
            'parent_phone' => ['nullable', 'string', 'max:20'],
            'emergency_contact' => ['nullable', 'string', 'max:30'],
            'current_address' => ['nullable', 'string'],
            'initial_meter_reading' => ['nullable', 'numeric', 'min:0'],
            'kyc_status' => ['nullable', 'string', 'in:PENDING,APPROVED,VERIFIED,REJECTED'],
            'rent_status' => ['nullable', 'string', 'in:PENDING,DUE,PAID,PARTIALLY_PAID,UNDER_VERIFICATION,OVERDUE,NOT_APPLICABLE,REJECTED'],
            'rent_balance_due' => ['nullable', 'numeric', 'min:0'],
            'deposit_balance_due' => ['nullable', 'numeric', 'min:0'],
            'monthly_rent' => ['nullable', 'numeric', 'min:0'],
            'stay_type' => ['nullable', 'string', 'in:MONTHLY,FIFTEEN_DAYS,DAILY'],
            'daily_rate' => ['nullable', 'numeric', 'min:0'],
            'security_deposit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $studentUpdateData = collect($validated)->except(['monthly_rent', 'security_deposit'])->toArray();
        if (array_key_exists('aadhaar_number', $studentUpdateData)) {
            $studentUpdateData['aadhaar_number'] = (string) ($studentUpdateData['aadhaar_number'] ?? '');
        }
        $student->update($studentUpdateData);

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
            'user_id' => Auth::id(),
            'action' => 'Sub Admin updated student: '.$student->full_name.' (ID: '.$student->id.')',
            'module' => 'STUDENT',
            'record_id' => $student->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Resident record updated successfully.',
            'student' => $student,
        ]);
    }

    public function leftResidents(Request $request)
    {
        $branch = $this->getActiveBranch();
        $branchId = $branch ? $branch->id : null;
        $branchIds = $branchId ? [$branchId] : $this->getAuthorizedBranchIds();

        $query = Student::withTrashed()
            ->with(['branch', 'room', 'bed', 'documents', 'vacatedByUser', 'roomAllocations' => function ($q) {
                $q->latest();
            }])
            ->where(function ($q) use ($branchIds) {
                $this->applyBranchScope($q, null, $branchIds);
            })
            ->where(function ($q) {
                $q->where('status', 'EXITED')
                  ->orWhereNotNull('exit_date')
                  ->orWhereNotNull('deleted_at');
            });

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
                'vacated_by_name' => $student->vacatedByUser?->name ?? 'Branch Manager',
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
                'profile_photo' => $this->formatDocumentUrl($profilePhotoDoc) ?? 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&q=80&w=400',
                'aadhaar_front' => $this->formatDocumentUrl($aadhaarFrontDoc),
                'aadhaar_back' => $this->formatDocumentUrl($aadhaarBackDoc),
                'pan_card' => $this->formatDocumentUrl($panCardDoc),
                'is_deleted' => $student->trashed(),
            ];
        });

        $totalLeft = $exitedStudents->count();
        $totalRefunded = $exitedStudents->where('deposit_refund_status', 'REFUNDED')->sum('deposit_refund_amount');
        $pendingRefunds = $exitedStudents->where('deposit_refund_status', 'PENDING')->count();

        // Active branch residents who can be vacated
        $activeStudents = Student::where('status', 'APPROVED')
            ->where(function ($q) use ($branchIds) {
                $this->applyBranchScope($q, null, $branchIds);
            })
            ->with(['branch', 'room', 'bed'])
            ->orderBy('full_name')
            ->get();

        return view('sub_admin.left_residents', [
            'leftResidents' => $leftResidentsData,
            'totalLeft' => $totalLeft,
            'totalRefunded' => $totalRefunded,
            'pendingRefunds' => $pendingRefunds,
            'activeStudents' => $activeStudents,
            'activeBranch' => $branch,
            'branch' => $branch,
        ]);
    }

    public function vacateStudent(Request $request, $id)
    {
        $student = Student::withTrashed()->findOrFail($id);
        $branchIds = $this->getAuthorizedBranchIds();

        if (!in_array($student->branch_id, $branchIds)) {
            abort(403, 'Unauthorized access: Cannot vacate resident belonging to another branch.');
        }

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
            'action' => 'Sub Admin Vacated / Left PG: '.$student->full_name.' (Room '.$student->last_room_number.' Bed '.$student->last_bed_code.'). Reason: '.$validated['exit_reason'],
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
        $branchIds = $this->getAuthorizedBranchIds();

        if (!in_array($student->branch_id, $branchIds)) {
            abort(403, 'Unauthorized access: Cannot update settlement for resident of another branch.');
        }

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
            'action' => 'Sub Admin Updated Exit Settlement for '.$student->full_name.' (Status: '.$validated['deposit_refund_status'].', Amount: ₹'.$student->deposit_refund_amount.')',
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
        $branchIds = $this->getAuthorizedBranchIds();

        if (!in_array($student->branch_id, $branchIds)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized access: Cannot edit resident of another branch.'], 403);
        }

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
            'action' => 'Sub Admin Edited Exited Resident: '.$student->full_name.' (ID: '.$student->id.')',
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
        $branchIds = $this->getAuthorizedBranchIds();

        if (!in_array($student->branch_id, $branchIds)) {
            abort(403, 'Unauthorized access: Cannot reinstate resident of another branch.');
        }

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
            'action' => 'Sub Admin Reinstated Exited Resident back to Active: '.$student->full_name,
            'module' => 'RESIDENT_EXIT',
            'record_id' => $student->id,
            'ip_address' => request()->ip(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Resident successfully reinstated back to Active status.',
        ]);
    }

    public function termsConditions()
    {
        \App\Models\TermsCondition::seedDefaultsIfEmpty();
        $terms = \App\Models\TermsCondition::whereIn('language', ['en', 'hi', 'gu'])->get()->keyBy('language');
        return view('admin.terms_conditions', [
            'terms' => $terms,
            'layout' => 'layouts.admin',
            'updateRoute' => route('sub_admin.terms_conditions.update'),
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
        $branches = Branch::whereIn('id', $this->getAuthorizedBranchIds())->orderBy('name')->get();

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
            'routeName' => 'sub_admin.daily_summary',
        ]);
    }

    public function inquiries()
    {
        $branchIds = $this->getAuthorizedBranchIds();
        $branches = Branch::whereIn('id', $branchIds)->orderBy('name')->get();
        $inquiries = \App\Models\Inquiry::with(['branch', 'followUps'])
            ->whereIn('branch_id', $branchIds)
            ->latest('inquiry_at')
            ->get();
        $deposits = Student::with('branch')
            ->whereIn('branch_id', $branchIds)
            ->whereIn('status', ['EXITED', 'VACATED'])
            ->latest('updated_at')
            ->take(50)
            ->get();

        return view('admin.inquiries', [
            'branches' => $branches,
            'inquiries' => $inquiries,
            'deposits' => $deposits,
            'storeRoute' => route('sub_admin.inquiries.store'),
            'followUpRoutePrefix' => url('/sub-admin/inquiries'),
        ]);
    }

    public function storeInquiry(Request $request)
    {
        $branchIds = $this->getAuthorizedBranchIds();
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

        if (!in_array((int) $validated['branch_id'], $branchIds)) {
            abort(403, 'Unauthorized branch.');
        }

        \App\Models\Inquiry::create([
            ...$validated,
            'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Inquiry recorded successfully.');
    }

    public function storeInquiryFollowUp(Request $request, $id)
    {
        $branchIds = $this->getAuthorizedBranchIds();
        $inquiry = \App\Models\Inquiry::whereIn('branch_id', $branchIds)->findOrFail($id);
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
        $branchIds = $this->getAuthorizedBranchIds();
        $branches = Branch::whereIn('id', $branchIds)->orderBy('name')->get();
        $rooms = Room::with('branch')->whereIn('branch_id', $branchIds)->orderBy('room_number')->get();
        $readings = \App\Models\AcMeterReading::with(['branch', 'room'])
            ->whereIn('branch_id', $branchIds)
            ->latest()
            ->get();

        return view('admin.ac_bills', [
            'branches' => $branches,
            'rooms' => $rooms,
            'readings' => $readings,
            'storeRoute' => route('sub_admin.ac_bills.store'),
            'payRoutePrefix' => url('/sub-admin/ac-bills'),
        ]);
    }

    public function storeAcBill(Request $request)
    {
        $branchIds = $this->getAuthorizedBranchIds();
        $validated = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'room_id' => ['required', 'exists:rooms,id'],
            'billing_month' => ['required', 'string', 'max:20'],
            'prev_reading' => ['required', 'numeric', 'min:0'],
            'curr_reading' => ['required', 'numeric', 'gte:prev_reading'],
            'rate_per_unit' => ['required', 'numeric', 'min:0'],
        ]);

        if (!in_array((int) $validated['branch_id'], $branchIds)) {
            abort(403, 'Unauthorized branch.');
        }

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
        $branchIds = $this->getAuthorizedBranchIds();
        $reading = \App\Models\AcMeterReading::whereIn('branch_id', $branchIds)->findOrFail($id);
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
