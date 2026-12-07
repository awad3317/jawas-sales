<?php

namespace App\Http\Requests\Distributor;

use App\Classes\ApiResponseClass;
use App\Models\Customer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('phone')) {
            $rawPhone = $this->input('phone');
            $merged['phone'] = is_string($rawPhone) || is_numeric($rawPhone)
                ? Customer::normalizeYemeniPhone((string) $rawPhone)
                : $rawPhone;
        }

        if ($this->has('address')) {
            $rawAddress = $this->input('address');
            if (is_string($rawAddress)) {
                $trimmedAddress = trim($rawAddress);
                $merged['address'] = $trimmedAddress !== '' ? $trimmedAddress : null;
            }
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
            'client_uuid' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'regex:/^967\d{9}$/'],
            'region_id' => ['required', 'integer', 'exists:regions,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'device_created_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_uuid.required' => 'المعرف المحلي للعميل (client_uuid) مطلوب.',
            'client_uuid.uuid' => 'صيغة المعرف المحلي للعميل (client_uuid) غير صحيحة.',
            'name.required' => 'اسم البقالة / العميل مطلوب.',
            'name.max' => 'اسم البقالة / العميل يجب ألا يتجاوز 150 حرفاً.',
            'phone.regex' => 'رقم الهاتف يجب أن يتكون من 9 أرقام صحيحة.',
            'region_id.required' => 'المنطقة مطلوبة.',
            'region_id.exists' => 'المنطقة المحددة غير موجودة.',
            'address.max' => 'وصف المكان / المعلم القريب يجب ألا يتجاوز 255 حرفاً.',
            'device_created_at.date' => 'تاريخ الإنشاء على الجهاز غير صالح.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors()->toArray();
        $message = isset($errors['phone'][0]) && count($errors) === 1
            ? $errors['phone'][0]
            : 'بيانات الإدخال غير صالحة.';

        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                $message,
                $errors,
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
