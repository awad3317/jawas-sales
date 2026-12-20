<?php

namespace App\Http\Requests\Distributor;

use App\Classes\ApiResponseClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class SyncBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('include_bootstrap')) {
            $parsed = filter_var(
                $this->input('include_bootstrap'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );

            if ($parsed !== null) {
                $this->merge(['include_bootstrap' => $parsed]);
            }
        }
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'batch_uuid' => ['nullable', 'uuid'],
            'include_bootstrap' => ['nullable', 'boolean'],
            'customers' => ['nullable', 'array', 'max:100'],
            'customer_updates' => ['nullable', 'array', 'max:100'],
            'custodies' => ['nullable', 'array', 'max:100'],
            'invoices' => ['nullable', 'array', 'max:100'],
            'payments' => ['nullable', 'array', 'max:100'],
            'returns' => ['nullable', 'array', 'max:100'],
            'prints' => ['nullable', 'array', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'batch_uuid.uuid' => 'صيغة معرف دفعة المزامنة (batch_uuid) غير صحيحة.',
            'include_bootstrap.boolean' => 'حقل include_bootstrap يجب أن يكون قيمة منطقية.',
            'customers.array' => 'قائمة البقالات يجب أن تكون مصفوفة.',
            'customers.max' => 'الحد الأقصى للبقالات في الدفعة الواحدة هو 100 سجل.',
            'customer_updates.array' => 'قائمة تعديلات البقالات يجب أن تكون مصفوفة.',
            'customer_updates.max' => 'الحد الأقصى لتعديلات البقالات في الدفعة الواحدة هو 100 سجل.',
            'custodies.array' => 'قائمة العهد يجب أن تكون مصفوفة.',
            'custodies.max' => 'الحد الأقصى للعهد في الدفعة الواحدة هو 100 سجل.',
            'invoices.array' => 'قائمة الفواتير يجب أن تكون مصفوفة.',
            'invoices.max' => 'الحد الأقصى للفواتير في الدفعة الواحدة هو 100 سجل.',
            'payments.array' => 'قائمة سندات القبض يجب أن تكون مصفوفة.',
            'payments.max' => 'الحد الأقصى لسندات القبض في الدفعة الواحدة هو 100 سجل.',
            'returns.array' => 'قائمة مرتجعات المبيعات يجب أن تكون مصفوفة.',
            'returns.max' => 'الحد الأقصى لمرتجعات المبيعات في الدفعة الواحدة هو 100 سجل.',
            'prints.array' => 'قائمة أحداث الطباعة يجب أن تكون مصفوفة.',
            'prints.max' => 'الحد الأقصى لأحداث الطباعة في الدفعة الواحدة هو 100 سجل.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponseClass::sendValidationError(
                'بيانات دفعة المزامنة غير صالحة.',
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
