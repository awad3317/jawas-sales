<?php

namespace App\Http\Requests\Distributor;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreSalesReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('settlement_type') && is_string($this->input('settlement_type'))) {
            $merged['settlement_type'] = strtolower(trim($this->input('settlement_type')));
        }

        if (! $this->has('notes') && $this->has('note') && is_string($this->input('note'))) {
            $trimmed = trim($this->input('note'));
            $merged['notes'] = $trimmed !== '' ? $trimmed : null;
        }

        if (is_array($this->input('items'))) {
            $items = [];
            foreach ($this->input('items') as $item) {
                if (! is_array($item)) {
                    $items[] = $item;

                    continue;
                }
                $item['cartons_qty'] = isset($item['cartons_qty']) && $item['cartons_qty'] !== ''
                    ? $item['cartons_qty']
                    : 0;
                $item['small_units_qty'] = isset($item['small_units_qty']) && $item['small_units_qty'] !== ''
                    ? $item['small_units_qty']
                    : 0;
                $items[] = $item;
            }
            $merged['items'] = $items;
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
            'invoice_id' => ['required', 'integer', 'min:1'],
            'return_number' => ['nullable', 'string', 'max:60'],
            'settlement_type' => ['required', 'string', 'in:credit,cash'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.invoice_item_id' => ['required', 'integer', 'distinct', 'min:1'],
            'items.*.cartons_qty' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'items.*.small_units_qty' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:500'],
            'returned_at' => ['nullable', 'date'],
            'device_created_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_uuid.required' => 'المعرف المحلي للمرتجع (client_uuid) مطلوب.',
            'client_uuid.uuid' => 'صيغة المعرف المحلي للمرتجع (client_uuid) غير صحيحة.',
            'invoice_id.required' => 'تحديد الفاتورة الأصلية مطلوب.',
            'invoice_id.integer' => 'معرف الفاتورة غير صالح.',
            'settlement_type.required' => 'تحديد طريقة التسوية (آجل أو نقدي) مطلوب.',
            'settlement_type.in' => 'طريقة التسوية يجب أن تكون credit (خصم من المديونية) أو cash (رد نقدي).',
            'items.required' => 'يجب تحديد صنف واحد على الأقل للإرجاع.',
            'items.array' => 'قائمة أصناف المرتجع يجب أن تكون مصفوفة.',
            'items.min' => 'يجب تحديد صنف واحد على الأقل للإرجاع.',
            'items.*.invoice_item_id.required' => 'معرف بند الفاتورة مطلوب لكل سطر.',
            'items.*.invoice_item_id.distinct' => 'لا يمكن تكرار نفس بند الفاتورة أكثر من مرة داخل نفس المرتجع.',
            'items.*.cartons_qty.integer' => 'عدد الكراتين المرتجعة يجب أن يكون رقماً صحيحاً.',
            'items.*.cartons_qty.min' => 'عدد الكراتين المرتجعة لا يمكن أن يكون سالباً.',
            'items.*.small_units_qty.integer' => 'عدد الوحدات الصغرى المرتجعة يجب أن يكون رقماً صحيحاً.',
            'items.*.small_units_qty.min' => 'عدد الوحدات الصغرى المرتجعة لا يمكن أن يكون سالباً.',
            'notes.max' => 'الملاحظة يجب ألا تتجاوز 500 حرف.',
            'returned_at.date' => 'تاريخ الإرجاع غير صالح.',
            'device_created_at.date' => 'تاريخ الإنشاء على الجهاز غير صالح.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $items = $this->input('items');
            if (! is_array($items)) {
                return;
            }

            foreach ($items as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }
                $cartons = (int) ($item['cartons_qty'] ?? 0);
                $smalls = (int) ($item['small_units_qty'] ?? 0);
                if (($cartons + $smalls) <= 0) {
                    $validator->errors()->add(
                        "items.{$index}",
                        'يجب أن تكون الكمية المرتجعة (كراتين أو وحدات صغرى) أكبر من صفر.'
                    );
                }
            }
        });
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                $validator->errors()->first() ?: 'بيانات مرتجع المبيعات غير صالحة.',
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
