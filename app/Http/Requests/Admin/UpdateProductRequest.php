<?php

namespace App\Http\Requests\Admin;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'sku', 'major_unit_name', 'small_unit_name', 'large_unit_name'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $trimmed = trim($this->input($field));
                $this->merge([$field => $trimmed === '' ? null : $trimmed]);
            }
        }

        if ($this->has('currency_code') && is_string($this->input('currency_code'))) {
            $trimmedCurr = strtoupper(trim($this->input('currency_code')));
            $this->merge(['currency_code' => $trimmedCurr !== '' ? $trimmedCurr : null]);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'sku' => ['nullable', 'string', 'max:50'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'major_unit_name' => ['nullable', 'string', 'max:50'],
            'small_unit_name' => ['nullable', 'string', 'max:30'],
            'large_unit_name' => ['nullable', 'string', 'max:30'],
            'units_per_carton' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'is_carton_only' => ['nullable', 'boolean'],
            'carton_price' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'small_unit_price' => ['nullable', 'numeric', 'gt:0', 'max:99999999.99'],
            'currency_code' => ['nullable', 'string', 'size:3', 'exists:currencies,code'],
            'is_active' => ['nullable', 'boolean'],
            'has_clearance' => ['nullable', 'boolean'],
            'clearance_carton_price' => ['nullable', 'numeric', 'gt:0', 'max:99999999.99'],
            'clearance_max_cartons' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'clearance_ends_at' => ['nullable', 'date'],
            'device_created_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'اسم المنتج مطلوب.',
            'units_per_carton.required' => 'عدد الوحدات في الكرتون مطلوب.',
            'units_per_carton.min' => 'عدد الوحدات في الكرتون يجب أن يكون 1 على الأقل.',
            'carton_price.required' => 'سعر الكرتون مطلوب.',
            'carton_price.gt' => 'سعر الكرتون يجب أن يكون أكبر من صفر.',
            'small_unit_price.required' => 'سعر الوحدة الصغرى مطلوب.',
            'small_unit_price.gt' => 'سعر الوحدة الصغرى يجب أن يكون أكبر من صفر.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                $validator->errors()->first() ?: 'بيانات تحديث المنتج غير صالحة.',
                $validator->errors()->toArray(),
                422
            )
        );
    }
}
