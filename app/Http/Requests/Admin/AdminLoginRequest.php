<?php

namespace App\Http\Requests\Admin;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AdminLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('identifier')) {
            $fallback = $this->input('phone') ?? $this->input('email');
            if ($fallback !== null) {
                $this->merge(['identifier' => (string) $fallback]);
            }
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'identifier.required' => 'رقم الهاتف أو البريد الإلكتروني مطلوب.',
            'identifier.max' => 'بيانات المعرف يجب ألا تتجاوز 150 حرفاً.',
            'password.required' => 'كلمة المرور مطلوبة.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                'بيانات الإدخال غير صالحة.',
                $validator->errors()->toArray(),
                422
            )
        );
    }
}
