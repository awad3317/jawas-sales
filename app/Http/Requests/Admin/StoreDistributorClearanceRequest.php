<?php

namespace App\Http\Requests\Admin;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreDistributorClearanceRequest extends FormRequest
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
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'clearance_price' => ['required', 'numeric', 'gt:0'],
            'max_cartons' => ['required', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_id.required' => 'تحديد المنتج مطلوب.',
            'product_id.exists' => 'المنتج المحدد غير موجود.',
            'clearance_price.required' => 'سعر التصفية مطلوب.',
            'clearance_price.gt' => 'سعر التصفية يجب أن يكون أكبر من صفر.',
            'max_cartons.required' => 'الحد الأقصى للكمية مطلوب.',
            'max_cartons.min' => 'الحد الأقصى للكمية يجب أن يكون 1 على الأقل.',
            'reason.max' => 'السبب يجب ألا يتجاوز 255 حرفاً.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                $validator->errors()->first() ?: 'بيانات عرض التصفية للموزع غير صالحة.',
                $validator->errors()->toArray(),
                422
            )
        );
    }
}
