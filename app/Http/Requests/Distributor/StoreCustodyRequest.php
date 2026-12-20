<?php

namespace App\Http\Requests\Distributor;

use App\Classes\ApiResponseClass;
use App\Models\Custody;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreCustodyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        $clientUuid = $this->input('client_uuid');
        if (is_string($clientUuid)) {
            $merged['client_uuid'] = trim($clientUuid);
        }

        $paperInvoiceNumber = $this->input('paper_invoice_number');
        if (is_string($paperInvoiceNumber)) {
            $merged['paper_invoice_number'] = Custody::normalizePaperInvoiceNumber($paperInvoiceNumber);
        }

        $currencyCode = $this->input('currency_code');
        if (is_string($currencyCode)) {
            $trimmedCurrency = strtoupper(trim($currencyCode));
            $merged['currency_code'] = $trimmedCurrency !== '' ? $trimmedCurrency : null;
        }

        $items = $this->input('items');
        if (is_string($items)) {
            $decoded = json_decode($items, true);
            if (is_array($decoded)) {
                $items = $decoded;
            }
        }

        if (is_array($items)) {
            foreach ($items as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                if (! array_key_exists('cartons_qty', $item) || $item['cartons_qty'] === null || $item['cartons_qty'] === '') {
                    $items[$index]['cartons_qty'] = 0;
                }

                if (! array_key_exists('small_units_qty', $item) || $item['small_units_qty'] === null || $item['small_units_qty'] === '') {
                    $items[$index]['small_units_qty'] = 0;
                }
            }

            $merged['items'] = $items;
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|object|string>>
     */
    public function rules(): array
    {
        $uniquePaperInvoiceRule = Rule::unique('custodies', 'paper_invoice_number');
        $incomingUuid = $this->input('client_uuid');

        if (is_string($incomingUuid) && Str::isUuid($incomingUuid)) {
            $uniquePaperInvoiceRule->ignore($incomingUuid, 'client_uuid');
        }

        return [
            'client_uuid' => ['required', 'uuid'],
            'currency_code' => [
                'nullable',
                'string',
                'size:3',
                Rule::exists('currencies', 'code')->where('is_active', true),
            ],
            'paper_invoice_number' => ['required', 'string', 'max:50', $uniquePaperInvoiceRule],
            'paper_invoice_total' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'device_created_at' => ['required', 'date'],
            'paper_photo' => [
                'required_without:paper_photo_base64',
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:10240',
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
            'items.*.cartons_qty' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'items.*.small_units_qty' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /**
     * Validate that each line item has at least 1 carton or 1 small unit.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $items = $this->input('items');

                if (! is_array($items)) {
                    return;
                }

                foreach ($items as $index => $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $cartons = filter_var($item['cartons_qty'] ?? 0, FILTER_VALIDATE_INT);
                    $smallUnits = filter_var($item['small_units_qty'] ?? 0, FILTER_VALIDATE_INT);

                    if ($cartons === false || $smallUnits === false) {
                        continue;
                    }

                    if ($cartons < 0 || $smallUnits < 0) {
                        continue;
                    }

                    if (($cartons + $smallUnits) < 1) {
                        $validator->errors()->add(
                            "items.{$index}",
                            'يجب إدخال كمية أكبر من صفر (كرتون أو وحدة صغرى) لهذا الصنف.'
                        );
                    }
                }
            },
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
            'currency_code.size' => 'رمز عملة العهدة يجب أن يتكون من 3 أحرف (مثل SAR أو YER أو USD).',
            'currency_code.exists' => 'عملة العهدة المختارة غير صالحة أو غير مفعّلة.',
            'paper_invoice_number.required' => 'رقم الفاتورة الورقية مطلوب.',
            'paper_invoice_number.unique' => 'رقم الفاتورة الورقية مسجّل مسبقاً في النظام.',
            'paper_invoice_total.required' => 'إجمالي الفاتورة الورقية مطلوب.',
            'paper_invoice_total.numeric' => 'إجمالي الفاتورة الورقية يجب أن يكون رقماً.',
            'device_created_at.required' => 'وقت إنشاء العملية على الجهاز مطلوب.',
            'paper_photo.required_without' => 'تصوير الفاتورة الورقية إجباري (ملف أو Base64).',
            'paper_photo.mimes' => 'صيغة صورة الفاتورة يجب أن تكون JPG أو PNG أو WEBP.',
            'paper_photo.max' => 'حجم صورة الفاتورة يجب ألا يتجاوز 10 ميجابايت.',
            'paper_photo_base64.required_without' => 'تصوير الفاتورة الورقية إجباري (ملف أو Base64).',
            'items.required' => 'يجب إدخال أصناف العهدة المستلمة.',
            'items.min' => 'يجب إدخال صنف واحد على الأقل في العهدة.',
            'items.*.product_id.required' => 'معرف الصنف مطلوب.',
            'items.*.product_id.distinct' => 'لا يمكن تكرار نفس الصنف أكثر من مرة في نفس العهدة.',
            'items.*.product_id.exists' => 'أحد الأصناف المحددة غير موجود أو غير نشط.',
            'items.*.cartons_qty.integer' => 'كمية الكراتين يجب أن تكون رقماً صحيحاً.',
            'items.*.cartons_qty.min' => 'كمية الكراتين لا يمكن أن تكون سالبة.',
            'items.*.small_units_qty.integer' => 'كمية الوحدات الصغرى يجب أن تكون رقماً صحيحاً.',
            'items.*.small_units_qty.min' => 'كمية الوحدات الصغرى لا يمكن أن تكون سالبة.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors()->toArray();
        $message = isset($errors['paper_invoice_number'][0]) && count($errors) === 1
            ? $errors['paper_invoice_number'][0]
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
