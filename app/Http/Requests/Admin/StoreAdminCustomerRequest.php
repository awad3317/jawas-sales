<?php

namespace App\Http\Requests\Admin;

use App\Classes\ApiResponseClass;
use App\Models\Customer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreAdminCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('name') && is_string($this->input('name'))) {
            $merged['name'] = trim($this->input('name'));
        }

        if ($this->has('phone')) {
            $rawPhone = $this->input('phone');
            if ($rawPhone === null || trim((string) $rawPhone) === '') {
                $merged['phone'] = null;
            } elseif (is_string($rawPhone) || is_numeric($rawPhone)) {
                $merged['phone'] = Customer::normalizeYemeniPhone((string) $rawPhone);
            }
        }

        if ($this->has('address') && is_string($this->input('address'))) {
            $trimmed = trim($this->input('address'));
            $merged['address'] = $trimmed !== '' ? $trimmed : null;
        }

        if ($this->has('currency_code') && is_string($this->input('currency_code'))) {
            $trimmed = strtoupper(trim($this->input('currency_code')));
            $merged['currency_code'] = $trimmed !== '' ? $trimmed : null;
        }

        if ($this->has('opening_balance_currency') && is_string($this->input('opening_balance_currency'))) {
            $trimmed = strtoupper(trim($this->input('opening_balance_currency')));
            $merged['opening_balance_currency'] = $trimmed !== '' ? $trimmed : null;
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
            'client_uuid' => ['nullable', 'uuid'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['nullable', 'string', 'regex:/^967\d{9}$/'],
            'region_id' => ['required', 'integer', 'exists:regions,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'opening_balance' => ['nullable', 'numeric', 'min:0', 'max:99999999999'],
            'opening_balance_currency' => ['nullable', 'string', 'size:3', 'exists:currencies,code'],
            'currency_code' => ['nullable', 'string', 'size:3', 'exists:currencies,code'],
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
            'name.required' => 'اسم البقالة / العميل مطلوب.',
            'name.min' => 'اسم البقالة يجب ألا يقل عن حرفين.',
            'phone.regex' => 'رقم الهاتف يجب أن يتكون من 9 أرقام يمنية صحيحة.',
            'region_id.required' => 'يرجى تحديد المنطقة.',
            'region_id.exists' => 'المنطقة المختارة غير موجودة.',
            'opening_balance.numeric' => 'الرصيد الافتتاحي يجب أن يكون رقماً صحيحاً.',
            'opening_balance.min' => 'الرصيد الافتتاحي لا يمكن أن يكون سالباً.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                $validator->errors()->first() ?: 'بيانات البقالة غير صالحة.',
                $validator->errors()->toArray(),
                422
            )
        );
    }
}
