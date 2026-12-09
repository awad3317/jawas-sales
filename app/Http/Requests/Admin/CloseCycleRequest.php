<?php

namespace App\Http\Requests\Admin;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class CloseCycleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('notes') && is_string($this->input('notes'))) {
            $trimmed = trim($this->input('notes'));
            $this->merge(['notes' => $trimmed === '' ? null : $trimmed]);
        }

        if ($this->has('remaining_stock_action') && is_string($this->input('remaining_stock_action'))) {
            $trimmedAction = strtolower(trim($this->input('remaining_stock_action')));
            $this->merge(['remaining_stock_action' => $trimmedAction === '' ? null : $trimmedAction]);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'actual_cash_yer' => ['required', 'numeric', 'min:0', 'max:99999999999'],
            'remaining_stock_action' => ['nullable', 'string', 'in:none,return_to_warehouse,carry_over'],
            'open_next_cycle_immediately' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'actual_cash_yer.required' => 'يرجى إدخال مبلغ النقد الفعلي المُسلّم بالريال اليمني.',
            'actual_cash_yer.numeric' => 'مبلغ النقد الفعلي يجب أن يكون رقماً صحيحاً.',
            'actual_cash_yer.min' => 'مبلغ النقد الفعلي لا يمكن أن يكون بالسالب.',
            'remaining_stock_action.in' => 'إجراء المخزون المتبقي يجب أن يكون إرجاعاً للمستودع أو ترحيلاً للدورة القادمة.',
            'notes.max' => 'الملاحظات يجب ألا تتجاوز 500 حرف.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                $validator->errors()->first() ?: 'بيانات إغلاق وتصفية الدورة غير صالحة.',
                $validator->errors()->toArray(),
                422
            )
        );
    }
}
