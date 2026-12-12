<?php

namespace App\Http\Requests\Admin;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreOfficePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('currency_code') && is_string($this->input('currency_code'))) {
            $merged['currency_code'] = strtoupper(trim($this->input('currency_code')));
        }

        if ($this->has('target_currency_code') && is_string($this->input('target_currency_code'))) {
            $trimmedTarget = strtoupper(trim($this->input('target_currency_code')));
            $merged['target_currency_code'] = $trimmedTarget !== '' ? $trimmedTarget : null;
        }

        if ($this->has('notes') && is_string($this->input('notes'))) {
            $trimmed = trim($this->input('notes'));
            $merged['notes'] = $trimmed !== '' ? $trimmed : null;
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999999'],
            'currency_code' => ['required', 'string', 'size:3', 'exists:currencies,code'],
            'target_currency_code' => ['nullable', 'string', 'in:SAR,YER'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'يرجى إدخال مبلغ السداد.',
            'amount.numeric' => 'مبلغ السداد يجب أن يكون رقماً صحيحاً.',
            'amount.gt' => 'مبلغ السداد يجب أن يكون أكبر من صفر.',
            'currency_code.required' => 'يرجى اختيار العملة.',
            'currency_code.exists' => 'العملة المختارة غير صالحة.',
            'notes.max' => 'الملاحظات يجب ألا تتجاوز 500 حرف.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                $validator->errors()->first() ?: 'بيانات سند التسديد المباشر غير صالحة.',
                $validator->errors()->toArray(),
                422
            )
        );
    }
}
