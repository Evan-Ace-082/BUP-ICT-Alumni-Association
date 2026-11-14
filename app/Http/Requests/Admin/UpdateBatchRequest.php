<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route-level auth already enforced by EnsureUserIsAdmin.
        return true;
    }

    public function rules(): array
    {
        $batchId = $this->route('batch')->id;

        return [
            'batch_name' => ['required', 'string', 'max:255', Rule::unique('batches', 'batch_name')->ignore($batchId)],
            'batch_code' => ['required', 'string', 'max:255', Rule::unique('batches', 'batch_code')->ignore($batchId)],
            'session' => ['nullable', 'string', 'max:255'],
            'admission_year' => ['required', 'integer', 'digits:4', 'min:1900', 'max:2100'],
            'graduation_year' => ['required', 'integer', 'digits:4', 'gte:admission_year', 'max:2100'],
            'duration_exception_reason' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $admissionYear = (int) $this->input('admission_year');
            $graduationYear = (int) $this->input('graduation_year');
            $reason = trim((string) $this->input('duration_exception_reason'));

            if ($admissionYear && $graduationYear) {
                $expectedGraduationYear = $admissionYear + 3;
                if ($graduationYear !== $expectedGraduationYear && empty($reason)) {
                    $validator->errors()->add(
                        'graduation_year',
                        "Standard academic duration for BSc in ICE is 4 years (expected graduation year: {$expectedGraduationYear}). To confirm an exceptional graduation year, an administrative exception reason is required."
                    );
                    $validator->errors()->add(
                        'duration_exception_reason',
                        'Please provide an administrative reason explaining this exceptional academic duration.'
                    );
                }
            }
        });
    }
}
