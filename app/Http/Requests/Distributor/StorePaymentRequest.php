<?php

namespace App\Http\Requests\Distributor;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StorePaymentRequest extends FormRequest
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
            if ($trimmedPay !== '' && ! $this->has('currency_code')) {
                $merged['currency_code'] = $trimmedPay;
            }
        }

        if ($this->has('currency_code') && is_string($this->input('currency_code'))) {
            $trimmedCode = strtoupper(trim($this->input('currency_code')));
            $merged['currency_code'] = $trimmedCode !== '' ? $trimmedCode : 'SAR';
        }

        if ($this->has('target_currency_code') && is_string($this->input('target_currency_code'))) {
            $trimmedTarget = strtoupper(trim($this->input('target_currency_code')));
            $merged['target_currency_code'] = $trimmedTarget !== '' ? $trimmedTarget : null;
        }

        if (! $this->has('amount') && $this->has('paid_amount_original')) {
            $merged['amount'] = $this->input('paid_amount_original');
        }

        if (! $this->has('client_exchange_rate') && $this->has('exchange_rate_used')) {
            $merged['client_exchange_rate'] = $this->input('exchange_rate_used');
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
            'amount' => ['required', 'numeric', 'gt:0'],
            'paid_amount_original' => ['nullable', 'numeric', 'gt:0'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'payment_currency_code' => ['nullable', 'string', 'size:3'],
            'target_currency_code' => ['nullable', 'string', 'in:SAR,YER'],
            'client_exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'exchange_rate_used' => ['nullable', 'numeric', 'gt:0'],
            'invoice_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:255'],
            'device_created_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_uuid.required' => 'المعرف المحلي لسند القبض (client_uuid) مطلوب.',
            'client_uuid.uuid' => 'صيغة المعرف المحلي لسند القبض (client_uuid) غير صحيحة.',
            'customer_id.required' => 'تحديد البقالة / العميل مطلوب.',
            'customer_id.integer' => 'معرف العميل غير صالح.',
            'amount.required' => 'مبلغ سند القبض مطلوب.',
            'amount.numeric' => 'مبلغ سند القبض يجب أن يكون رقماً صالحاً.',
            'amount.gt' => 'يجب أن يكون مبلغ سند القبض أكبر من صفر.',
            'currency_code.size' => 'رمز العملة يجب أن يتكون من 3 أحرف (مثل YER أو SAR أو USD).',
            'client_exchange_rate.numeric' => 'سعر الصرف المرسل غير صالح.',
            'client_exchange_rate.gt' => 'سعر الصرف يجب أن يكون أكبر من صفر.',
            'invoice_id.integer' => 'معرف الفاتورة المرتبطة غير صالح.',
            'note.max' => 'الملاحظة يجب ألا تتجاوز 255 حرفاً.',
            'notes.max' => 'الملاحظة يجب ألا تتجاوز 255 حرفاً.',
            'device_created_at.date' => 'تاريخ الإنشاء على الجهاز غير صالح.',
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
