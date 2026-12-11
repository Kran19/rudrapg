<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $monthlyRent = (float)($this->bed?->monthly_rent ?? 0);
        $rentBalance = (float)$this->effective_rent_due;
        $isPartiallyPaid = strtoupper($this->rent_status ?? '') === 'PARTIALLY_PAID' || ($rentBalance > 0 && $rentBalance < $monthlyRent);
        $amountPaid = max(0, $monthlyRent - $rentBalance);

        $rentStatusDisplay = $isPartiallyPaid
            ? 'Partially Paid (₹' . number_format($rentBalance) . ' Left)'
            : (strtoupper($this->rent_status ?? '') === 'PAID'
                ? 'Paid'
                : (strtoupper($this->rent_status ?? '') === 'UNDER_VERIFICATION' ? 'Under Verification' : 'Due'));

        $branch = $this->branch;
        $managerName = ($branch && !empty($branch->manager_name)) ? $branch->manager_name : ($branch?->subAdmins()->first()?->name ?? 'Branch Manager');
        $managerPhone = ($branch && !empty($branch->manager_phone)) ? $branch->manager_phone : ($branch?->subAdmins()->first()?->phone ?? ($branch?->phone ?? 'N/A'));

        $secondaryDoc = $this->relationLoaded('documents')
            ? $this->documents->first(fn ($doc) => in_array($doc->doc_type, ['PAN_CARD', 'ELECTION_CARD', 'DRIVING_LICENSE', 'AADHAAR_CARD'], true))
            : null;
        $secondaryIdType = $secondaryDoc?->doc_type;
        $secondaryIdLabel = match ($secondaryIdType) {
            'ELECTION_CARD' => 'Election Card (Voter ID)',
            'DRIVING_LICENSE' => 'Driving License (DL)',
            'AADHAAR_CARD' => 'Aadhaar Card',
            'PAN_CARD' => 'PAN Card',
            default => 'PAN / Election Card / DL',
        };

        return [
            'id' => $this->id,
            'app_reference' => $this->app_reference,
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'aadhaar_number' => !empty($this->aadhaar_number) ? $this->aadhaar_number : 'N/A',
            'pan_number' => !empty($this->pan_number) ? $this->pan_number : null,
            'secondary_id_type' => $secondaryIdType,
            'secondary_id_label' => $secondaryIdLabel,
            'parent_name' => $this->parent_name,
            'parent_phone' => $this->parent_phone,
            'emergency_contact' => $this->emergency_contact,
            'branch_manager_name' => $managerName,
            'branch_manager_phone' => $managerPhone,
            'manager_name' => $managerName,
            'manager_phone' => $managerPhone,
            'current_address' => $this->current_address,
            'joining_date' => $this->joining_date?->format('d M Y'),
            'raw_joining_date' => $this->joining_date?->format('Y-m-d'),
            'kyc_status' => $this->kyc_status ?? 'PENDING',
            'rent_status' => $this->rent_status ?? 'NOT_APPLICABLE',
            'rent_status_display' => $rentStatusDisplay,
            'rent_balance_due' => $rentBalance,
            'amount_left' => $rentBalance,
            'total_rent_due' => $monthlyRent,
            'amount_paid' => $amountPaid,
            'is_partially_paid' => $isPartiallyPaid,
            'deposit_status' => $this->deposit_status ?? 'NOT_APPLICABLE',
            'deposit_balance_due' => (float)($this->deposit_balance_due ?? 0),
            'initial_meter_reading' => (float)($this->initial_meter_reading ?? 0),
            'initial_meter_photo' => $this->initial_meter_photo ? asset('storage/' . ltrim(str_replace('storage/', '', $this->initial_meter_photo), '/')) : null,
            'status' => $this->status ?? 'PENDING_APPROVAL',
            'is_kyc_approved' => in_array(strtoupper($this->kyc_status ?? ''), ['APPROVED', 'VERIFIED']) || in_array(strtoupper($this->status ?? ''), ['KYC_APPROVED', 'BED_ALLOCATED', 'APPROVED']),
            'is_room_assigned' => !is_null($this->bed_id),
            'is_bed_assigned' => !is_null($this->bed_id),
            'is_payment_submitted' => in_array(strtoupper($this->rent_status ?? ''), ['UNDER_VERIFICATION', 'PAID', 'PARTIALLY_PAID']),
            'is_fully_approved' => strtoupper($this->status ?? '') === 'APPROVED' && strtoupper($this->rent_status ?? '') === 'PAID',
            'allocation_status' => is_null($this->bed_id) ? 'PENDING_ROOM_ALLOCATION' : 'ROOM_ALLOCATED',
            'branch' => new BranchResource($this->whenLoaded('branch')),
            'room' => $this->whenLoaded('room', function () {
                return [
                    'floor_number' => $this->room->floor_number,
                    'room_number' => $this->room->room_number,
                    'sharing_type' => $this->room->sharing_type,
                    'is_ac' => $this->room->is_ac,
                ];
            }),
            'bed' => $this->whenLoaded('bed', function () {
                return [
                    'bed_code' => $this->bed->bed_code,
                    'monthly_rent' => $this->bed->monthly_rent,
                    'security_deposit' => $this->bed->security_deposit,
                ];
            }),
        ];
    }
}
