<?php

namespace App\Http\Requests\Distributor;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreCustodyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $items = $this->input('items');

        if (is_string($items)) {
            $decoded = json_decode($items, true);
            if (is_array($decoded)) {
                $this->merge(['items' => $decoded]);
            }
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'client_uuid' => ['required', 'uuid'],
            'paper_invoice_number' => ['required', 'string', 'max:50'],
            'paper_invoice_total' => ['required', 'numeric', 'min:0'],
            'device_created_at' => ['required', 'date'],
            'paper_photo' => [
                'required_without:paper_photo_base64',
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'paper_photo_base64' => [
                'required_without:paper_photo',
                'nullable',
                'string',
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id')->where('is_active', true),
            ],
            'items.*.cartons_qty' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_uuid.required' => 'المعرف المحلي للعهدة (client_uuid) مطلوب.',
            'client_uuid.uuid' => 'صيغة المعرف المحلي للعهدة غير صحيحة.',
            'paper_invoice_number.required' => 'رقم الفاتورة الورقية مطلوب.',
            'paper_invoice_total.required' => 'إجمالي الفاتورة الورقية مطلوب.',
            'paper_invoice_total.numeric' => 'إجمالي الفاتورة الورقية يجب أن يكون رقماً.',
            'device_created_at.required' => 'وقت إنشاء العملية على الجهاز مطلوب.',
            'paper_photo.required_without' => 'تصوير الفاتورة الورقية إجباري (ملف أو Base64).',
            'paper_photo.mimes' => 'صيغة صورة الفاتورة يجب أن تكون JPG أو PNG أو WEBP.',
            'paper_photo.max' => 'حجم صورة الفاتورة يجب ألا يتجاوز 5 ميجابايت.',
            'paper_photo_base64.required_without' => 'تصوير الفاتورة الورقية إجباري (ملف أو Base64).',
            'items.required' => 'يجب إدخال أصناف العهدة المستلمة.',
            'items.min' => 'يجب إدخال صنف واحد على الأقل في العهدة.',
            'items.*.product_id.required' => 'معرف الصنف مطلوب.',
            'items.*.product_id.distinct' => 'لا يمكن تكرار نفس الصنف أكثر من مرة في نفس العهدة.',
            'items.*.product_id.exists' => 'أحد الأصناف المحددة غير موجود أو غير نشط.',
            'items.*.cartons_qty.required' => 'كمية الكراتين مطلوبة لكل صنف.',
            'items.*.cartons_qty.min' => 'كمية الكراتين يجب أن تكون 1 على الأقل.',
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
