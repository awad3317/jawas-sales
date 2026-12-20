<?php

namespace App\Http\Requests\Admin;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreOfficePaymentRequest extends FormRequest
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
            $trimmed = strtoupper(trim($rawPaidCurrency));
            $merged['currency_code'] = $trimmed;
            $merged['paid_currency_code'] = $trimmed;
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

        $rawNote = $this->input('notes') ?? $this->input('note');
        if (is_string($rawNote)) {
            $trimmedNote = trim($rawNote);
            $merged['notes'] = $trimmedNote !== '' ? $trimmedNote : null;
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
            'customer_account_id' => ['nullable', 'integer', 'exists:customer_accounts,id'],
            'account_currency_code' => ['nullable', 'string', 'size:3', 'exists:currencies,code'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'paid_amount' => ['nullable', 'numeric', 'gt:0', 'max:99999999.99'],
            'currency_code' => ['required', 'string', 'size:3', 'exists:currencies,code'],
            'paid_currency_code' => ['nullable', 'string', 'size:3', 'exists:currencies,code'],
            'invoice_id' => ['nullable', 'integer', 'exists:invoices,id'],
            'is_full_settlement' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'يرجى إدخال مبلغ السداد.',
            'amount.numeric' => 'مبلغ السداد يجب أن يكون رقماً صحيحاً.',
            'amount.gt' => 'مبلغ السداد يجب أن يكون أكبر من صفر.',
            'currency_code.required' => 'يرجى اختيار العملة.',
            'currency_code.exists' => 'العملة المختارة غير صالحة.',
            'notes.max' => 'الملاحظات يجب ألا تتجاوز 500 حرف.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                $validator->errors()->first() ?: 'بيانات سند التسديد المباشر غير صالحة.',
                $validator->errors()->toArray(),
                422
            )
        );
    }
}
