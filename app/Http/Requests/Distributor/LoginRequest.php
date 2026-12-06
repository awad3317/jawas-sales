<?php

namespace App\Http\Requests\Distributor;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class LoginRequest extends FormRequest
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
            'phone' => ['required', 'string', 'max:25'],
            'password' => ['required', 'string'],
            'device_id' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'رقم الهاتف مطلوب.',
            'phone.max' => 'رقم الهاتف يجب ألا يتجاوز 25 حرفاً.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'device_id.max' => 'معرف الجهاز يجب ألا يتجاوز 100 حرف.',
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

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendError('غير مصرح لك بتنفيذ هذا الإجراء.', [], 403)
        );
    }
}
