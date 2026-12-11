<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class RegisterStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $cleaned = preg_replace('/\D/', '', $this->phone);
            if (strlen($cleaned) === 12 && str_starts_with($cleaned, '91')) {
                $cleaned = substr($cleaned, 2);
            }
            $this->merge(['phone' => $cleaned]);
        }

        if ($this->has('parent_phone')) {
            $cleanedParent = preg_replace('/\D/', '', $this->parent_phone);
            if (strlen($cleanedParent) === 12 && str_starts_with($cleanedParent, '91')) {
                $cleanedParent = substr($cleanedParent, 2);
            }
            $this->merge(['parent_phone' => $cleanedParent]);
        }

        if ($this->has('aadhaar_number')) {
            $rawAadhaar = trim((string) $this->aadhaar_number);
            if ($rawAadhaar === '') {
                $this->merge(['aadhaar_number' => null]);
            } else {
                $digits = preg_replace('/\D/', '', $rawAadhaar);
                $this->merge(['aadhaar_number' => strlen($digits) === 12 ? $digits : $rawAadhaar]);
            }
        }

        if ($this->has('pan_number')) {
            $rawPan = strtoupper(trim((string) $this->pan_number));
            $this->merge(['pan_number' => $rawPan !== '' ? $rawPan : null]);
        }

        if ($this->has('secondary_id_type')) {
            $rawType = strtoupper(trim((string) $this->secondary_id_type));
            $this->merge(['secondary_id_type' => $rawType !== '' ? $rawType : null]);
        }
    }

    public function rules(): array
    {
        return [
            'branch_code' => ['required', 'string', 'exists:branches,code'],
            'full_name' => ['required', 'string', 'min:3', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^[6-9]\d{9}$/', 'unique:users,phone'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'aadhaar_number' => ['nullable', 'string', 'max:30'],
            'secondary_id_type' => ['nullable', 'string', 'in:PAN_CARD,ELECTION_CARD,DRIVING_LICENSE,AADHAAR_CARD'],
            'pan_number' => ['nullable', 'string', 'max:40'],
            'parent_name' => ['required', 'string', 'min:3', 'max:255'],
            'parent_phone' => ['required', 'string', 'regex:/^[6-9]\d{9}$/'],
            'joining_date' => ['nullable', 'date'],
            'current_address' => ['required', 'string', 'min:10'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'aadhaar_front' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'aadhaar_back' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'pan_card' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'meter_photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'starting_meter_reading' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $aadhaar = trim((string) $this->input('aadhaar_number', ''));
            $secondaryId = trim((string) $this->input('pan_number', ''));
            $hasAadhaarPhoto = $this->hasFile('aadhaar_front') || $this->hasFile('aadhaar_back');
            $hasSecondaryPhoto = $this->hasFile('pan_card');

            if ($aadhaar === '' && $secondaryId === '' && !$hasAadhaarPhoto && !$hasSecondaryPhoto) {
                $validator->errors()->add(
                    'aadhaar_number',
                    'Please provide at least one Government ID proof (Aadhaar Card, PAN Card, Election Card, or Driving License).'
                );
            }

            if ($aadhaar !== '') {
                $digits = preg_replace('/\D/', '', $aadhaar);
                if (strlen($digits) !== 12) {
                    $validator->errors()->add(
                        'aadhaar_number',
                        'If provided, Aadhaar Card number must be 12 digits.'
                    );
                }
            }

            if ($secondaryId !== '' && !preg_match('/^[A-Z0-9\/\-\s]{4,40}$/i', $secondaryId)) {
                $validator->errors()->add(
                    'pan_number',
                    'Please enter a valid ID number (PAN Card, Election Card, Driving License, or Aadhaar).'
                );
            }
        });
    }
}
