<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class UploadPaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('utr_number')) {
            $this->merge([
                'utr_number' => strtoupper(trim((string) $this->utr_number)),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'utr_number' => ['required', 'string', 'max:50'],
            'amount' => ['nullable', 'numeric', 'min:1'],
            'payment_type' => ['nullable', 'string', 'in:RENT,DEPOSIT,ELECTRICITY,RENT_AND_DEPOSIT,RENT_AND_MAINTENANCE'],
            'screenshot_path' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
        ];
    }
}
