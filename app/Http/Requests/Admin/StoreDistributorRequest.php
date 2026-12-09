<?php

namespace App\Http\Requests\Admin;

use App\Classes\ApiResponseClass;
use App\Models\Customer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreDistributorRequest extends FormRequest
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
            $raw = $this->input('phone');
            $merged['phone'] = is_string($raw) || is_numeric($raw)
                ? Customer::normalizeYemeniPhone((string) $raw)
                : $raw;
        }

        if ($this->has('email') && is_string($this->input('email'))) {
            $trimmed = trim($this->input('email'));
            $merged['email'] = $trimmed !== '' ? strtolower($trimmed) : null;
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
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^967\d{9}$/'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
            'region_ids' => ['nullable', 'array'],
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
            'client_uuid.uuid' => 'صيغة المعرف المحلي غير صحيحة.',
            'name.required' => 'اسم الموزع مطلوب.',
            'name.min' => 'اسم الموزع يجب ألا يقل عن حرفين.',
            'phone.required' => 'رقم هاتف الموزع مطلوب.',
            'phone.regex' => 'رقم الهاتف يجب أن يتكون من 9 أرقام صحيحة.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 6 أحرف.',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
            'region_ids.*.exists' => 'إحدى المناطق المختارة غير موجودة.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                $validator->errors()->first() ?: 'بيانات الموزع غير صالحة.',
                $validator->errors()->toArray(),
                422
            )
        );
    }
}
