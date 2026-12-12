<?php

namespace App\Http\Requests\Distributor;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if ($this->has('payment_currency_code') && is_string($this->input('payment_currency_code'))) {
            $trimmedPay = strtoupper(trim($this->input('payment_currency_code')));
            $merged['payment_currency_code'] = $trimmedPay !== '' ? $trimmedPay : null;
        }

        if ($this->has('invoice_currency_code') && is_string($this->input('invoice_currency_code')) && ! $this->has('currency_code')) {
            $trimmedInv = strtoupper(trim($this->input('invoice_currency_code')));
            if ($trimmedInv !== '') {
                $merged['currency_code'] = $trimmedInv;
            }
        }

        if ($this->has('currency_code') && is_string($this->input('currency_code'))) {
            $trimmedCode = strtoupper(trim($this->input('currency_code')));
            $merged['currency_code'] = $trimmedCode !== '' ? $trimmedCode : 'SAR';
        } elseif (! array_key_exists('currency_code', $merged) && ! $this->has('currency_code')) {
            $merged['currency_code'] = 'SAR';
        }

        if (! $this->has('paid_amount') && $this->has('paid_amount_original')) {
            $merged['paid_amount'] = $this->input('paid_amount_original');
        }

        if (! $this->has('client_exchange_rate') && $this->has('exchange_rate_used')) {
            $merged['client_exchange_rate'] = $this->input('exchange_rate_used');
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

                if (array_key_exists('apply_clearance', $item)) {
                    $item['apply_clearance'] = filter_var($item['apply_clearance'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $item['apply_clearance'];
                } elseif (array_key_exists('use_clearance_price', $item)) {
                    $item['apply_clearance'] = filter_var($item['use_clearance_price'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $item['use_clearance_price'];
                } elseif (array_key_exists('is_clearance', $item)) {
                    $item['apply_clearance'] = filter_var($item['is_clearance'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $item['is_clearance'];
                }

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
            'customer_id' => ['required', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.cartons_qty' => ['nullable', 'integer', 'min:0'],
            'items.*.small_units_qty' => ['nullable', 'integer', 'min:0'],
            'items.*.apply_clearance' => ['nullable', 'boolean'],
            'items.*.use_clearance_price' => ['nullable', 'boolean'],
            'items.*.is_clearance' => ['nullable', 'boolean'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount_original' => ['nullable', 'numeric', 'min:0'],
            'payment_type' => ['nullable', 'string', 'in:cash,partial,credit'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'invoice_currency_code' => ['nullable', 'string', 'in:SAR,YER'],
            'payment_currency_code' => ['nullable', 'string', 'size:3'],
            'client_exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'exchange_rate_used' => ['nullable', 'numeric', 'gt:0'],
            'payment_client_uuid' => ['nullable', 'uuid'],
            'gps_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'gps_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'note' => ['nullable', 'string', 'max:255'],
            'device_created_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_uuid.required' => 'المعرف المحلي للفاتورة (client_uuid) مطلوب.',
            'client_uuid.uuid' => 'صيغة المعرف المحلي للفاتورة (client_uuid) غير صحيحة.',
            'customer_id.required' => 'تحديد البقالة / العميل مطلوب.',
            'customer_id.integer' => 'معرف العميل غير صالح.',
            'items.required' => 'يجب إضافة صنف واحد على الأقل إلى الفاتورة.',
            'items.array' => 'قائمة أصناف الفاتورة يجب أن تكون مصفوفة.',
            'items.min' => 'يجب إضافة صنف واحد على الأقل إلى الفاتورة.',
            'items.*.product_id.required' => 'معرف الصنف مطلوب لكل سطر.',
            'items.*.product_id.integer' => 'معرف الصنف يجب أن يكون رقماً صحيحاً.',
            'items.*.product_id.distinct' => 'لا يمكن تكرار نفس الصنف في أكثر من سطر داخل الفاتورة.',
            'items.*.cartons_qty.integer' => 'كمية الكراتين يجب أن تكون رقماً صحيحاً.',
            'items.*.cartons_qty.min' => 'كمية الكراتين لا يمكن أن تكون سالبة.',
            'items.*.small_units_qty.integer' => 'كمية الوحدات الصغرى يجب أن تكون رقماً صحيحاً.',
            'items.*.small_units_qty.min' => 'كمية الوحدات الصغرى لا يمكن أن تكون سالبة.',
            'items.*.apply_clearance.boolean' => 'حقل تطبيق التصفية يجب أن يكون قيمة منطقية.',
            'paid_amount.numeric' => 'المبلغ المدفوع يجب أن يكون رقماً صالحاً.',
            'paid_amount.min' => 'المبلغ المدفوع لا يمكن أن يكون سالباً.',
            'currency_code.size' => 'رمز العملة يجب أن يتكون من 3 أحرف (مثل YER أو SAR أو USD).',
            'client_exchange_rate.numeric' => 'سعر الصرف المرسل غير صالح.',
            'client_exchange_rate.gt' => 'سعر الصرف يجب أن يكون أكبر من صفر.',
            'payment_client_uuid.uuid' => 'صيغة المعرف المحلي لسند الدفع غير صحيحة.',
            'gps_lat.between' => 'إحداثي خط العرض غير صالح.',
            'gps_lng.between' => 'إحداثي خط الطول غير صالح.',
            'note.max' => 'الملاحظة يجب ألا تتجاوز 255 حرفاً.',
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
                        'يجب أن تكون الكمية المباعة (كراتين أو وحدات صغرى) أكبر من صفر.'
                    );
                }
            }
        });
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
