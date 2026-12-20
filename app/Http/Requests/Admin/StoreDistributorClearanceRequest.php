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

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach ([
            'clearance_price',
            'clearance_unit_price',
            'max_cartons',
            'max_units',
            'max_small_units',
            'max_base_units',
            'clearance_id',
        ] as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $normalized[$field] = null;
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'clearance_id' => ['nullable', 'integer', 'min:1'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'clearance_price' => ['nullable', 'numeric', 'gt:0', 'max:99999999.99'],
            'clearance_unit_price' => ['nullable', 'numeric', 'gt:0', 'max:99999999.99'],
            'max_cartons' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'max_units' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'max_small_units' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'max_base_units' => ['nullable', 'integer', 'min:1', 'max:1000000'],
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
            'clearance_price.numeric' => 'سعر تصفية الكرتون يجب أن يكون رقماً صالحاً.',
            'clearance_price.gt' => 'سعر تصفية الكرتون يجب أن يكون أكبر من صفر.',
            'clearance_unit_price.numeric' => 'سعر تصفية الوحدة الصغرى يجب أن يكون رقماً صالحاً.',
            'clearance_unit_price.gt' => 'سعر تصفية الوحدة الصغرى يجب أن يكون أكبر من صفر.',
            'max_cartons.integer' => 'عدد الكراتين يجب أن يكون رقماً صحيحاً.',
            'max_cartons.min' => 'عدد الكراتين لا يمكن أن يكون سالباً.',
            'max_units.integer' => 'عدد الوحدات الصغرى يجب أن يكون رقماً صحيحاً.',
            'max_units.min' => 'عدد الوحدات الصغرى لا يمكن أن يكون سالباً.',
            'max_small_units.integer' => 'عدد الوحدات الصغرى يجب أن يكون رقماً صحيحاً.',
            'max_small_units.min' => 'عدد الوحدات الصغرى لا يمكن أن يكون سالباً.',
            'max_base_units.integer' => 'إجمالي الوحدات الصغرى يجب أن يكون رقماً صحيحاً.',
            'max_base_units.min' => 'الحد الأقصى للكمية يجب أن يكون وحدة واحدة على الأقل.',
            'reason.max' => 'السبب يجب ألا يتجاوز 255 حرفاً.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $hasCartonPrice = $this->input('clearance_price') !== null && $this->input('clearance_price') !== '';
            $hasUnitPrice = $this->input('clearance_unit_price') !== null && $this->input('clearance_unit_price') !== '';

            if (! $hasCartonPrice && ! $hasUnitPrice) {
                $validator->errors()->add(
                    'clearance_price',
                    'سعر التصفية مطلوب (سعر الكرتون أو سعر الوحدة الصغرى).'
                );
            }

            $hasBaseUnits = $this->input('max_base_units') !== null && $this->input('max_base_units') !== '';
            $maxCartons = (int) ($this->input('max_cartons') ?? 0);
            $maxUnits = (int) ($this->input('max_units') ?? $this->input('max_small_units') ?? 0);

            if (! $hasBaseUnits && $maxCartons <= 0 && $maxUnits <= 0) {
                $validator->errors()->add(
                    'max_cartons',
                    'الحد الأقصى للكمية يجب أن يكون وحدة واحدة على الأقل.'
                );
            }
        });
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
