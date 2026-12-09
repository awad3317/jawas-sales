<?php

namespace App\Http\Requests\Admin;

use App\Classes\ApiResponseClass;
use App\Models\Customer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateAdminCustomerRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['nullable', 'string', 'regex:/^967\d{9}$/'],
            'region_id' => ['required', 'integer', 'exists:regions,id'],
            'address' => ['nullable', 'string', 'max:255'],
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
            'phone.regex' => 'رقم الهاتف يجب أن يتكون من 9 أرقام يمنية صحيحة.',
            'region_id.required' => 'يرجى تحديد المنطقة.',
            'region_id.exists' => 'المنطقة المختارة غير موجودة.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                $validator->errors()->first() ?: 'بيانات تحديث البقالة غير صالحة.',
                $validator->errors()->toArray(),
                422
            )
        );
    }
}
