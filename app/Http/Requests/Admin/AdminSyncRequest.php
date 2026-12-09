<?php

namespace App\Http\Requests\Admin;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AdminSyncRequest extends FormRequest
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
            'include_bootstrap' => ['nullable', 'boolean'],
            'operations' => ['required', 'array', 'max:200'],
            'operations.*.client_uuid' => ['nullable'],
            'operations.*.action_type' => ['nullable', 'string', 'max:60'],
            'operations.*.payload' => ['nullable', 'array'],
            'operations.*.device_created_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'operations.required' => 'قائمة العمليات المطلوبة للمزامنة مفقودة.',
            'operations.array' => 'صيغة قائمة العمليات غير صالحة.',
            'operations.max' => 'الحد الأقصى للعمليات في الدفعة الواحدة هو 200 عملية.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                $validator->errors()->first() ?: 'بيانات دفعة المزامنة غير صالحة.',
                $validator->errors()->toArray(),
                422
            )
        );
    }
}
