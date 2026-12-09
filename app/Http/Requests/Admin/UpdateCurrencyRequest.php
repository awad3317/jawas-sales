<?php

namespace App\Http\Requests\Admin;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateCurrencyRequest extends FormRequest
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
            'exchange_rate' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'is_active' => ['nullable', 'boolean'],
            'device_created_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'exchange_rate.required' => 'سعر الصرف مطلوب.',
            'exchange_rate.numeric' => 'سعر الصرف يجب أن يكون رقماً صحيحاً.',
            'exchange_rate.gt' => 'سعر الصرف يجب أن يكون أكبر من صفر.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                $validator->errors()->first() ?: 'بيانات سعر الصرف غير صالحة.',
                $validator->errors()->toArray(),
                422
            )
        );
    }
}
