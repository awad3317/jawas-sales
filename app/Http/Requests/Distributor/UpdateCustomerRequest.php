<?php

namespace App\Http\Requests\Distributor;

use App\Classes\ApiResponseClass;
use App\Models\Customer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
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
     * Build shared validation rules for HTTP customer updates and offline batch sync updates.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public static function rulesFor(?int $ignoreCustomerId = null): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => [
                'nullable',
                'string',
                'max:25',
                'regex:/^967\d{9}$/',
                Rule::unique('customers', 'phone')->ignore($ignoreCustomerId),
            ],
            'region_id' => ['required', 'integer', 'exists:regions,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'device_created_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function validationMessages(): array
    {
        return [
            'name.required' => 'اسم البقالة / العميل مطلوب.',
            'name.min' => 'اسم البقالة / العميل يجب أن لا يقل عن حرفين.',
            'name.max' => 'اسم البقالة / العميل يجب ألا يتجاوز 120 حرفاً.',
            'phone.max' => 'رقم الهاتف غير صالح.',
            'phone.regex' => 'رقم الهاتف يجب أن يتكون من 9 أرقام صحيحة.',
            'phone.unique' => 'رقم الهاتف مسجل مسبقاً لبقالة أخرى.',
            'region_id.required' => 'المنطقة مطلوبة.',
            'region_id.integer' => 'معرف المنطقة غير صالح.',
            'region_id.exists' => 'المنطقة المحددة غير موجودة.',
            'address.max' => 'وصف المكان / المعلم القريب يجب ألا يتجاوز 255 حرفاً.',
            'device_created_at.date' => 'تاريخ التعديل على الجهاز غير صالح.',
        ];
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        $routeCustomer = $this->route('customer');
        $ignoreId = $routeCustomer instanceof Customer
            ? (int) $routeCustomer->id
            : (is_numeric($routeCustomer) ? (int) $routeCustomer : null);

        return self::rulesFor($ignoreId);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::validationMessages();
    }

    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors()->toArray();
        $message = isset($errors['phone'][0]) && count($errors) === 1
            ? $errors['phone'][0]
            : ($validator->errors()->first() ?: 'بيانات الإدخال غير صالحة.');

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
