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

        $rawPaidCurrency = $this->input('paid_currency_code') ?? $this->input('currency_code');
        if (is_string($rawPaidCurrency)) {
            $trimmedCode = strtoupper(trim($rawPaidCurrency));
            $effective = $trimmedCode !== '' ? $trimmedCode : 'YER';
            $merged['currency_code'] = $effective;
            $merged['paid_currency_code'] = $effective;
        }

        if ($this->has('account_currency_code') && is_string($this->input('account_currency_code'))) {
            $trimmedAcc = strtoupper(trim($this->input('account_currency_code')));
            $merged['account_currency_code'] = $trimmedAcc !== '' ? $trimmedAcc : null;
        }

        if (! $this->has('amount') && $this->has('paid_amount')) {
            $merged['amount'] = $this->input('paid_amount');
        } elseif ($this->has('amount') && ! $this->has('paid_amount')) {
            $merged['paid_amount'] = $this->input('amount');
        }

        if ($this->has('is_full_settlement')) {
            $merged['is_full_settlement'] = filter_var(
                $this->input('is_full_settlement'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            ) ?? $this->input('is_full_settlement');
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
            'receipt_number' => ['nullable', 'string', 'max:60'],
            'customer_account_id' => ['nullable', 'integer', 'exists:customer_accounts,id'],
            'account_currency_code' => ['nullable', 'string', 'size:3', 'exists:currencies,code'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'paid_amount' => ['nullable', 'numeric', 'gt:0', 'max:99999999.99'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'paid_currency_code' => ['nullable', 'string', 'size:3', 'exists:currencies,code'],
            'client_exchange_rate' => ['nullable', 'numeric', 'gt:0', 'max:99999999'],
            'invoice_id' => ['nullable', 'integer'],
            'is_full_settlement' => ['nullable', 'boolean'],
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
            'customer_account_id.exists' => 'حساب البقالة المحدد غير موجود.',
            'account_currency_code.size' => 'رمز عملة الحساب يجب أن يتكون من 3 أحرف.',
            'account_currency_code.exists' => 'عملة الحساب المحددة غير صالحة.',
            'currency_code.size' => 'رمز العملة يجب أن يتكون من 3 أحرف (مثل YER أو SAR أو USD).',
            'paid_currency_code.exists' => 'عملة الدفع المحددة غير صالحة.',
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
