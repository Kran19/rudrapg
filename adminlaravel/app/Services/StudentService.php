<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\Complaint;
use App\Models\ElectricityReading;
use App\Models\Payment;
use App\Models\PaymentProof;
use App\Models\RegistrationRequest;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StudentService
{
    public function registerFromQr(array $data): Student
    {
        return DB::transaction(function () use ($data) {
            $branch = Branch::where('code', $data['branch_code'])->firstOrFail();

            // Create Student User Account
            $user = User::create([
                'name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'role' => 'STUDENT',
                'status' => 'ACTIVE',
            ]);

            $appRef = 'REG-'.date('Y').'-'.rand(1000, 9999);

            $startingMeterReading = isset($data['starting_meter_reading']) && is_numeric($data['starting_meter_reading'])
                ? (float)$data['starting_meter_reading']
                : 0.0;
            $meterPhotoPath = $data['meter_photo_path'] ?? null;

            // Create Student Record (Rent and Deposit are NOT_APPLICABLE until Bed is Assigned)
            $student = Student::create([
                'user_id' => $user->id,
                'branch_id' => $branch->id,
                'app_reference' => $appRef,
                'full_name' => $data['full_name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'aadhaar_number' => (string) ($data['aadhaar_number'] ?? ''),
                'pan_number' => !empty($data['pan_number']) ? $data['pan_number'] : null,
                'parent_name' => $data['parent_name'],
                'parent_phone' => $data['parent_phone'],
                'emergency_contact' => $data['parent_phone'],
                'joining_date' => !empty($data['joining_date']) ? $data['joining_date'] : now()->toDateString(),
                'current_address' => $data['current_address'],
                'initial_meter_reading' => $startingMeterReading,
                'initial_meter_photo' => $meterPhotoPath,
                'kyc_status' => 'PENDING',
                'rent_status' => 'NOT_APPLICABLE',
                'deposit_status' => 'NOT_APPLICABLE',
                'status' => 'PENDING_APPROVAL',
            ]);

            // Save Document Records if attached
            if (!empty($data['profile_photo_path'])) {
                StudentDocument::create(['student_id' => $student->id, 'doc_type' => 'PROFILE_PHOTO', 'file_path' => $data['profile_photo_path']]);
            }
            if (!empty($data['aadhaar_front_path'])) {
                StudentDocument::create(['student_id' => $student->id, 'doc_type' => 'AADHAAR_FRONT', 'file_path' => $data['aadhaar_front_path']]);
            }
            if (!empty($data['aadhaar_back_path'])) {
                StudentDocument::create(['student_id' => $student->id, 'doc_type' => 'AADHAAR_BACK', 'file_path' => $data['aadhaar_back_path']]);
            }
            if (!empty($data['pan_card_path'])) {
                $allowedSecondaryTypes = ['PAN_CARD', 'ELECTION_CARD', 'DRIVING_LICENSE', 'AADHAAR_CARD'];
                $secondaryDocType = strtoupper((string) ($data['secondary_id_type'] ?? 'PAN_CARD'));
                if (!in_array($secondaryDocType, $allowedSecondaryTypes, true)) {
                    $secondaryDocType = 'PAN_CARD';
                }
                StudentDocument::create([
                    'student_id' => $student->id,
                    'doc_type' => $secondaryDocType,
                    'file_path' => $data['pan_card_path'],
                ]);
            }
            if (!empty($meterPhotoPath)) {
                StudentDocument::create(['student_id' => $student->id, 'doc_type' => 'INITIAL_METER_PHOTO', 'file_path' => $meterPhotoPath]);
            }

            // Create Initial Move-in Meter Baseline in electricity_readings
            if ($startingMeterReading > 0 || !empty($meterPhotoPath)) {
                ElectricityReading::create([
                    'branch_id' => $branch->id,
                    'room_id' => $branch->rooms()->first()?->id ?? 1,
                    'student_id' => $student->id,
                    'reading_month' => 'Move-in Baseline (Registration)',
                    'current_reading' => $startingMeterReading,
                    'previous_reading' => $startingMeterReading,
                    'units_consumed' => 0,
                    'unit_rate' => $branch->electricity_unit_rate ?? 10.0,
                    'total_amount' => 0,
                    'meter_photo_path' => $meterPhotoPath,
                    'status' => 'APPROVED',
                ]);
            }

            // Create Verification Queue Entry
            RegistrationRequest::create([
                'branch_id' => $branch->id,
                'student_id' => $student->id,
                'app_reference' => $appRef,
                'status' => 'PENDING',
            ]);

            return $student;
        });
    }

    public function getProfile(User $user): ?Student
    {
        return Student::with(['branch', 'room', 'bed', 'documents'])
            ->where('user_id', $user->id)
            ->first();
    }

    public function uploadPaymentProof(Student $student, array $data): Payment
    {
        $utrNumber = strtoupper(trim((string) ($data['utr_number'] ?? '')));

        return DB::transaction(function () use ($student, $data, $utrNumber) {
            if ($utrNumber !== '') {
                $duplicateProof = PaymentProof::with('payment')
                    ->whereRaw('UPPER(TRIM(utr_number)) = ?', [$utrNumber])
                    ->whereHas('payment', function ($q) {
                        $q->whereNotIn('status', ['REJECTED']);
                    })
                    ->whereNotIn('status', ['REJECTED'])
                    ->lockForUpdate()
                    ->first();

                if ($duplicateProof) {
                    $existingStatus = strtoupper((string) ($duplicateProof->payment?->status ?? $duplicateProof->status ?? 'PENDING'));
                    throw ValidationException::withMessages([
                        'utr_number' => ["Duplicate UTR: Transaction ID {$utrNumber} has already been submitted ({$existingStatus})."],
                    ]);
                }
            }

            $txRef = 'PAY-'.date('Y').'-'.rand(1000, 9999);

            $rentDue = (float)$student->effective_rent_due;
            $depositDue = (float)$student->effective_deposit_due;
            $expectedTotal = (float)($rentDue + $depositDue);
            if ($expectedTotal <= 0 && $student->bed) {
                $expectedTotal = (float)$student->bed->monthly_rent;
            }

            $amount = (isset($data['amount']) && is_numeric($data['amount']) && (float)$data['amount'] > 0)
                ? (float)$data['amount']
                : $expectedTotal;
            $totalDue = (isset($data['total_due']) && is_numeric($data['total_due']) && (float)$data['total_due'] > 0)
                ? (float)$data['total_due']
                : $expectedTotal;
            $remainingAmount = max(0, $totalDue - $amount);

            $payment = Payment::create([
                'student_id' => $student->id,
                'branch_id' => $student->branch_id,
                'tx_reference' => $txRef,
                'payment_type' => $data['payment_type'] ?? 'RENT_AND_DEPOSIT',
                'amount' => $amount,
                'total_due' => $totalDue,
                'remaining_amount' => $remainingAmount,
                'payment_mode' => 'UPI',
                'payment_date' => now()->toDateString(),
                'status' => 'PENDING',
            ]);

            PaymentProof::create([
                'payment_id' => $payment->id,
                'utr_number' => $utrNumber !== '' ? $utrNumber : $data['utr_number'],
                'screenshot_path' => $data['screenshot_path'] ?? 'uploads/proofs/proof.png',
                'status' => 'PENDING',
            ]);

            // Update student status to UNDER_VERIFICATION so they know payment is being audited
            $student->update([
                'rent_status' => 'UNDER_VERIFICATION',
                'deposit_status' => 'UNDER_VERIFICATION',
            ]);

            return $payment;
        });
    }

    public function submitElectricityReading(Student $student, array $data): ElectricityReading
    {
        $lastReading = ElectricityReading::where(function ($q) use ($student) {
            $q->where('student_id', $student->id);
            if ($student->room_id) {
                $q->orWhere('room_id', $student->room_id);
            }
        })
        ->latest('id')
        ->first();

        $currReading = (float) $data['current_reading'];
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

        return ElectricityReading::create([
            'branch_id' => $student->branch_id,
            'room_id' => $roomId ?? 1,
            'student_id' => $student->id,
            'reading_month' => date('F Y'),
            'current_reading' => $currReading,
            'previous_reading' => $prevReading,
            'units_consumed' => $units,
            'unit_rate' => $rate,
            'total_amount' => $total,
            'meter_photo_path' => $data['meter_photo_path'] ?? 'uploads/meter/reading.jpg',
            'status' => 'PENDING',
        ]);
    }

    public function createComplaint(Student $student, array $data): Complaint
    {
        do {
            $ticket = 'TKT-'.date('Y').'-'.rand(10000, 99999);
        } while (Complaint::where('ticket_number', $ticket)->exists());

        return Complaint::create([
            'branch_id' => $student->branch_id,
            'student_id' => $student->id,
            'room_id' => $student->room_id,
            'ticket_number' => $ticket,
            'category' => strtoupper(str_replace('-', '', $data['category'])),
            'subject' => $data['subject'],
            'description' => $data['description'],
            'priority' => strtoupper($data['priority'] ?? 'MEDIUM'),
            'status' => 'PENDING',
        ]);
    }

    public function getNotices(Student $student)
    {
        return Announcement::where('branch_id', $student->branch_id)
            ->orWhereNull('branch_id')
            ->latest()
            ->get();
    }
}
