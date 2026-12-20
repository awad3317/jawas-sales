<?php

namespace App\Http\Requests\Admin;

use App\Classes\ApiResponseClass;
use App\Models\CycleCashBox;
use App\Models\SettlementCycle;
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

        if (is_array($this->input('delivered_cash_boxes'))) {
            $normalizedBoxes = [];
            foreach ($this->input('delivered_cash_boxes') as $key => $value) {
                if (is_array($value)) {
                    $code = strtoupper(trim((string) ($value['currency_code'] ?? $key)));
                    $normalizedBoxes[] = [
                        'currency_code' => $code,
                        'delivered_amount' => $value['delivered_amount'] ?? $value['amount'] ?? 0,
                    ];
                } else {
                    $code = strtoupper(trim((string) $key));
                    $normalizedBoxes[] = [
                        'currency_code' => $code,
                        'delivered_amount' => $value ?? 0,
                    ];
                }
            }
            $this->merge(['delivered_cash_boxes' => $normalizedBoxes]);
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'actual_cash_yer' => ['required_without:delivered_cash_boxes', 'nullable', 'numeric', 'min:-99999999.99', 'max:99999999.99'],
            'delivered_cash_boxes' => ['nullable', 'array'],
            'delivered_cash_boxes.*.currency_code' => ['required_with:delivered_cash_boxes', 'string', 'size:3', 'exists:currencies,code'],
            'delivered_cash_boxes.*.delivered_amount' => ['required_with:delivered_cash_boxes', 'numeric', 'min:-99999999.99', 'max:99999999.99'],
            'remaining_stock_action' => ['nullable', 'string', 'in:none,return_to_warehouse,carry_over'],
            'open_next_cycle_immediately' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Allow negative actual/delivered cash strictly when settling a legacy open box that is already negative.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var SettlementCycle|int|string|null $routeCycle */
            $routeCycle = $this->route('cycle');
            $cycle = $routeCycle instanceof SettlementCycle
                ? $routeCycle
                : (is_numeric($routeCycle) ? SettlementCycle::query()->find((int) $routeCycle) : null);

            $deliveredBoxes = $this->input('delivered_cash_boxes');
            if (is_array($deliveredBoxes) && $deliveredBoxes !== []) {
                $existingBoxes = $cycle !== null
                    ? CycleCashBox::query()
                        ->where('settlement_cycle_id', $cycle->id)
                        ->get()
                        ->keyBy(static fn (CycleCashBox $box): string => strtoupper(trim((string) $box->currency_code)))
                    : collect();

                foreach ($deliveredBoxes as $index => $boxInput) {
                    if (! is_array($boxInput) || ! is_numeric($boxInput['delivered_amount'] ?? null)) {
                        continue;
                    }
                    $amount = round((float) $boxInput['delivered_amount'], 2);
                    if ($amount >= 0.0) {
                        continue;
                    }
                    $code = strtoupper(trim((string) ($boxInput['currency_code'] ?? '')));
                    /** @var CycleCashBox|null $existingBox */
                    $existingBox = $existingBoxes->get($code);
                    if ($existingBox === null || (float) $existingBox->expected_amount >= 0.0) {
                        $validator->errors()->add(
                            "delivered_cash_boxes.{$index}.delivered_amount",
                            'المبلغ المُسلّم لا يمكن أن يكون بالسالب.'
                        );
                    }
                }
            }

            $actualRaw = $this->input('actual_cash_yer');
            if ($actualRaw !== null && $actualRaw !== '' && is_numeric($actualRaw) && round((float) $actualRaw, 2) < 0.0) {
                $cycleExpected = $cycle !== null ? (float) $cycle->expected_cash : 0.0;
                $hasAnyNegativeBox = $cycle !== null && CycleCashBox::query()
                    ->where('settlement_cycle_id', $cycle->id)
                    ->where('expected_amount', '<', 0)
                    ->exists();
                if ($cycleExpected >= 0.0 && ! $hasAnyNegativeBox) {
                    $validator->errors()->add(
                        'actual_cash_yer',
                        'مبلغ النقد الفعلي لا يمكن أن يكون بالسالب.'
                    );
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'actual_cash_yer.required_without' => 'يرجى إدخال مبلغ النقد الفعلي المُسلّم أو تفاصيل صناديق العملات.',
            'actual_cash_yer.numeric' => 'مبلغ النقد الفعلي يجب أن يكون رقماً صحيحاً.',
            'actual_cash_yer.min' => 'مبلغ النقد الفعلي لا يمكن أن يكون بالسالب.',
            'delivered_cash_boxes.array' => 'تفاصيل صناديق العملات يجب أن تكون مصفوفة صالحة.',
            'delivered_cash_boxes.*.currency_code.exists' => 'رمز العملة في صندوق النقد غير صالح.',
            'delivered_cash_boxes.*.delivered_amount.numeric' => 'المبلغ المُسلّم لكل عملة يجب أن يكون رقماً صحيحاً.',
            'delivered_cash_boxes.*.delivered_amount.min' => 'المبلغ المُسلّم لا يمكن أن يكون بالسالب.',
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
