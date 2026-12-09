<?php

namespace App\Http\Requests\Admin;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AssignDistributorRegionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'region_ids' => ['present', 'array'],
            'region_ids.*' => ['integer', 'exists:regions,id'],
            'device_created_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'region_ids.present' => 'قائمة المناطق مطلوبة.',
            'region_ids.array' => 'صيغة قائمة المناطق غير صالحة.',
            'region_ids.*.exists' => 'إحدى المناطق المختارة غير موجودة.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                $validator->errors()->first() ?: 'بيانات المناطق غير صالحة.',
                $validator->errors()->toArray(),
                422
            )
        );
    }
}
