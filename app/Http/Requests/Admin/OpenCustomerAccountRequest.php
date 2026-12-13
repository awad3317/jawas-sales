<?php

namespace App\Http\Requests\Admin;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class OpenCustomerAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('currency_code') && is_string($this->input('currency_code'))) {
            $this->merge([
                'currency_code' => strtoupper(trim($this->input('currency_code'))),
            ]);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'currency_code' => ['required', 'string', 'size:3', 'exists:currencies,code'],
            'opening_balance' => ['nullable', 'numeric', 'min:0', 'max:99999999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'currency_code.required' => 'يرجى تحديد رمز العملة المراد فتح حساب لها.',
            'currency_code.size' => 'رمز العملة يجب أن يتكون من 3 أحرف (مثل USD أو SAR أو YER).',
            'currency_code.exists' => 'العملة المختارة غير صالحة.',
            'opening_balance.numeric' => 'الرصيد الافتتاحي يجب أن يكون رقماً صحيحاً.',
            'opening_balance.min' => 'الرصيد الافتتاحي لا يمكن أن يكون سالباً.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                $validator->errors()->first() ?: 'بيانات فتح الحساب غير صالحة.',
                $validator->errors()->toArray(),
                422
            )
        );
    }
}
