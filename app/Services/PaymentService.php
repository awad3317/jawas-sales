<?php

namespace App\Services;

use App\Exceptions\DomainValidationException;
use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\CurrencyRateHistory;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Support\CurrencyMath;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class PaymentService
{
    /**
     * List payments belonging to the authenticated distributor, latest first, with optional filters.
     *
     * @param  array{customer_id?: mixed, settlement_cycle_id?: mixed, invoice_id?: mixed, current_cycle_only?: mixed}  $filters
     * @return Collection<int, Payment>
     */
    public function listDistributorPayments(User $distributor, array $filters = []): Collection
    {
        $query = Payment::query()
            ->where('distributor_id', $distributor->id)
            ->with([
                'customer:id,client_uuid,name,phone,region_id,address,current_balance,balance_yer',
                'invoice:id,invoice_number,currency_code',
                'currency:code,name_ar,symbol,is_base,exchange_rate',
            ]);

        if (isset($filters['customer_id']) && $filters['customer_id'] !== '') {
            $query->where('customer_id', (int) $filters['customer_id']);
        }

        if (isset($filters['invoice_id']) && $filters['invoice_id'] !== '') {
            $query->where('invoice_id', (int) $filters['invoice_id']);
        }

        if (isset($filters['settlement_cycle_id']) && $filters['settlement_cycle_id'] !== '') {
            $query->where('settlement_cycle_id', (int) $filters['settlement_cycle_id']);
        } elseif (isset($filters['current_cycle_only']) && filter_var($filters['current_cycle_only'], FILTER_VALIDATE_BOOLEAN)) {
            $openCycleId = SettlementCycle::query()
                ->where('distributor_id', $distributor->id)
                ->where('status', 'open')
                ->latest('opened_at')
                ->value('id');

            if ($openCycleId !== null) {
                $query->where('settlement_cycle_id', $openCycleId);
            }
        }

        return $query
            ->orderByDesc('device_created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Idempotently create a standalone (or invoice-linked) payment receipt inside an atomic DB transaction.
     *
     * @param  array{
     *     client_uuid: string,
     *     customer_id: int|string,
     *     amount: float|int|string,
     *     currency_code?: ?string,
     *     client_exchange_rate?: float|int|string|null,
     *     invoice_id?: int|string|null,
     *     note?: ?string,
     *     notes?: ?string,
     *     device_created_at?: ?string
     * }  $data
     * @param  array{allow_historical_rate?: bool}  $options
     * @return array{payment: Payment, created: bool}
     */
    public function createOrGet(User $distributor, array $data, array $options = []): array
    {
        $clientUuid = strtolower(trim((string) ($data['client_uuid'] ?? '')));

        if ($clientUuid === '') {
            throw DomainValidationException::withMessage('client_uuid', 'المعرف المحلي لسند القبض (client_uuid) مطلوب.');
        }

        // 1. Idempotency Check FIRST
        $existing = Payment::query()
            ->where('client_uuid', $clientUuid)
            ->with([
                'customer:id,client_uuid,name,phone,region_id,address,current_balance,balance_yer',
                'invoice:id,invoice_number,currency_code',
                'currency:code,name_ar,symbol,is_base,exchange_rate',
            ])
            ->first();

        if ($existing !== null) {
            if ((int) $existing->distributor_id !== (int) $distributor->id) {
                throw DomainValidationException::withMessage(
                    'client_uuid',
                    'المعرف المحلي لسند القبض (client_uuid) مستخدم مسبقاً.'
                );
            }

            return [
                'payment' => $existing,
                'created' => false,
            ];
        }

        // 2. Pre-Flight Amount & Currency Validation
        $amountOriginal = round((float) ($data['paid_amount_original'] ?? $data['amount'] ?? 0), 2);
        if ($amountOriginal <= 0) {
            throw DomainValidationException::withMessage('amount', 'يجب أن يكون مبلغ سند القبض أكبر من صفر.');
        }

        $currencyCode = strtoupper(trim((string) ($data['payment_currency_code'] ?? $data['currency_code'] ?? CurrencyMath::BASE_CURRENCY)));
        if ($currencyCode === '') {
            $currencyCode = CurrencyMath::BASE_CURRENCY;
        }

        $currency = Currency::query()
            ->where('code', $currencyCode)
            ->where('is_active', true)
            ->first();

        if ($currency === null) {
            throw DomainValidationException::withMessage('currency_code', 'العملة المحددة غير صالحة أو غير مفعلة.');
        }

        $rawTargetCurrency = $data['target_currency_code'] ?? null;
        $requestedTargetCurrency = ($rawTargetCurrency !== null && trim((string) $rawTargetCurrency) !== '')
            ? strtoupper(trim((string) $rawTargetCurrency))
            : null;
        if ($requestedTargetCurrency !== null && ! in_array($requestedTargetCurrency, [CurrencyMath::BASE_CURRENCY, 'YER'], true)) {
            throw DomainValidationException::withMessage('target_currency_code', 'الحساب المستهدف للسداد يجب أن يكون SAR أو YER.');
        }

        $yerCurrency = $currency->code === 'YER'
            ? $currency
            : Currency::query()->where('code', 'YER')->where('is_active', true)->first();

        $liveRate = round((float) $currency->exchange_rate, 4);
        $rateMode = $currency->resolvedRateMode();

        $submittedRateRaw = $data['exchange_rate_used'] ?? $data['client_exchange_rate'] ?? null;
        $hasClientRate = $submittedRateRaw !== null
            && $submittedRateRaw !== ''
            && is_numeric($submittedRateRaw);
        $clientRate = $hasClientRate ? round((float) $submittedRateRaw, 4) : null;
        $allowHistoricalRate = filter_var($options['allow_historical_rate'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $rawNote = trim((string) ($data['note'] ?? $data['notes'] ?? ''));
        $note = $rawNote !== '' ? $rawNote : null;

        $deviceCreatedAt = $this->parseDeviceTimestamp(
            isset($data['device_created_at']) ? (string) $data['device_created_at'] : null
        );

        // 3. Atomic Transaction with Pessimistic Row Locking
        try {
            $payment = DB::transaction(function () use (
                $distributor,
                $data,
                $clientUuid,
                $currency,
                $requestedTargetCurrency,
                $yerCurrency,
                $liveRate,
                $rateMode,
                $clientRate,
                $allowHistoricalRate,
                $amountOriginal,
                $note,
                $deviceCreatedAt
            ): Payment {
                $now = now('Asia/Aden');

                $customer = Customer::query()
                    ->where('id', (int) ($data['customer_id'] ?? 0))
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if ($customer === null) {
                    throw DomainValidationException::withMessage(
                        'customer_id',
                        'العميل المحدد غير موجود أو غير نشط.'
                    );
                }

                if (! $distributor->canAccessRegion((int) $customer->region_id)) {
                    throw new AccessDeniedHttpException('لا تملك صلاحية الوصول أو التعامل مع بقالة خارج مناطق خط سيرك.');
                }

                $cycle = SettlementCycle::query()
                    ->where('distributor_id', $distributor->id)
                    ->where('status', 'open')
                    ->latest('opened_at')
                    ->lockForUpdate()
                    ->first();

                if ($cycle === null) {
                    throw DomainValidationException::withMessage(
                        'settlement_cycle_id',
                        'لا توجد دورة تصفية مفتوحة للموزع حالياً.'
                    );
                }

                $targetInvoice = null;
                if (! empty($data['invoice_id'])) {
                    $targetInvoice = Invoice::query()
                        ->whereKey((int) $data['invoice_id'])
                        ->lockForUpdate()
                        ->first();

                    if (
                        $targetInvoice === null
                        || (int) $targetInvoice->customer_id !== (int) $customer->id
                        || (int) $targetInvoice->distributor_id !== (int) $distributor->id
                    ) {
                        throw DomainValidationException::withMessage(
                            'invoice_id',
                            'الفاتورة المحددة غير موجودة أو لا تتبع نفس العميل والموزع.'
                        );
                    }

                    $invoiceCurrencyCode = strtoupper((string) ($targetInvoice->currency_code ?: CurrencyMath::BASE_CURRENCY));
                    if ($requestedTargetCurrency !== null && $requestedTargetCurrency !== $invoiceCurrencyCode) {
                        throw DomainValidationException::withMessage(
                            'target_currency_code',
                            "الحساب المستهدف للسداد لا يطابق عملة الفاتورة المحددة ({$invoiceCurrencyCode})."
                        );
                    }
                    $targetCurrencyCode = in_array($invoiceCurrencyCode, ['SAR', 'YER'], true)
                        ? $invoiceCurrencyCode
                        : CurrencyMath::BASE_CURRENCY;
                } else {
                    $targetCurrencyCode = $requestedTargetCurrency ?? CurrencyMath::BASE_CURRENCY;
                }

                // Resolve effective exchange rate (with offline historical rate protection on sync)
                $effectivePayRate = $liveRate;
                $liveYerRate = $yerCurrency !== null ? round((float) $yerCurrency->exchange_rate, 4) : 530.0;
                $yerRateMode = $yerCurrency !== null ? $yerCurrency->resolvedRateMode() : CurrencyMath::MODE_UNITS_PER_SAR;
                $effectiveYerRate = $liveYerRate;

                $historicalRateAudit = null;
                $rateMismatchRedFlag = false;

                if ($clientRate !== null) {
                    $rateSubjectCurrency = $currency->code !== CurrencyMath::BASE_CURRENCY
                        ? $currency
                        : ($targetCurrencyCode === 'YER' && $yerCurrency !== null ? $yerCurrency : $currency);
                    $subjectLiveRate = round((float) $rateSubjectCurrency->exchange_rate, 4);

                    if (abs($clientRate - $subjectLiveRate) >= 0.0001) {
                        if ($allowHistoricalRate) {
                            if ($rateSubjectCurrency->code === CurrencyMath::BASE_CURRENCY || (bool) $rateSubjectCurrency->is_base) {
                                throw DomainValidationException::withMessage(
                                    'exchange_rate_used',
                                    'سعر الصرف للعملة الأساسية (SAR) ثابت عند 1.00 ولا يمكن تغييره.'
                                );
                            }

                            $matchedHistory = CurrencyRateHistory::findOverlappingRate(
                                (string) $rateSubjectCurrency->code,
                                $clientRate,
                                $cycle->opened_at ?? $now,
                                $now
                            );

                            if ($matchedHistory === null) {
                                throw DomainValidationException::withMessage(
                                    'exchange_rate_used',
                                    'سعر الصرف المرسل غير صالح ولم يكن معتمداً خلال هذه الدورة المفتوحة.'
                                );
                            }

                            $historicalRateAudit = [
                                'currency_code' => (string) $rateSubjectCurrency->code,
                                'history_id' => $matchedHistory->id,
                                'client_rate' => $clientRate,
                                'live_rate' => $subjectLiveRate,
                            ];

                            if ($rateSubjectCurrency->code === $currency->code) {
                                $effectivePayRate = $clientRate;
                            }
                            if ($rateSubjectCurrency->code === 'YER') {
                                $effectiveYerRate = $clientRate;
                            }
                        } else {
                            $rateMismatchRedFlag = true;
                        }
                    }
                }

                $amountSar = CurrencyMath::toSar($amountOriginal, (string) $currency->code, $effectivePayRate, $rateMode);

                if ((string) $currency->code === $targetCurrencyCode) {
                    $targetAmount = round($amountOriginal, 2);
                } elseif ($targetCurrencyCode === CurrencyMath::BASE_CURRENCY) {
                    $targetAmount = $amountSar;
                } else {
                    $targetAmount = CurrencyMath::fromSar($amountSar, 'YER', $effectiveYerRate, $yerRateMode, false);
                }

                if ($targetInvoice !== null) {
                    $invoiceRemaining = round((float) $targetInvoice->remaining_credit_base, 2);

                    if ($targetCurrencyCode === CurrencyMath::BASE_CURRENCY && $currency->code === 'YER') {
                        $yerSettle = CurrencyMath::calculateYerCashSettlement($invoiceRemaining, $effectivePayRate);
                        if (abs($amountOriginal - $yerSettle['payable_yer']) <= 0.01) {
                            $targetAmount = $invoiceRemaining;
                            $amountSar = $invoiceRemaining;
                        }
                    } elseif ($targetCurrencyCode === 'YER' && $currency->code !== 'YER') {
                        $invRemSar = CurrencyMath::toSar($invoiceRemaining, 'YER', $effectiveYerRate, $yerRateMode);
                        $exactPayNeeded = CurrencyMath::fromSar($invRemSar, (string) $currency->code, $effectivePayRate, $rateMode, false);
                        if (abs($amountOriginal - $exactPayNeeded) <= 0.01) {
                            $targetAmount = $invoiceRemaining;
                        }
                    }

                    if (($targetAmount - $invoiceRemaining) > 0.01) {
                        throw DomainValidationException::withMessage(
                            'amount',
                            'مبلغ السند يتجاوز الرصيد المتبقي على الفاتورة المحددة.'
                        );
                    }

                    $newPaidBase = round((float) $targetInvoice->paid_amount_base + $targetAmount, 2);
                    $grandBase = round((float) $targetInvoice->grand_total_base, 2);
                    $newRemainingBase = round(max(0.0, $grandBase - $newPaidBase), 2);
                    if ($newRemainingBase < 0.01) {
                        $newRemainingBase = 0.0;
                        $newPaidBase = $grandBase;
                    }

                    $invoiceCurr = (string) ($targetInvoice->payment_currency_code ?: $targetInvoice->currency_code ?: CurrencyMath::BASE_CURRENCY);
                    $invoiceExchangeRate = max(0.0001, (float) ($targetInvoice->exchange_rate_used ?? $targetInvoice->exchange_rate ?: 1.0));
                    if ($targetCurrencyCode === 'YER') {
                        if ($invoiceCurr === 'YER') {
                            $newPaidOriginal = $newPaidBase;
                        } else {
                            $newPaidSar = CurrencyMath::toSar($newPaidBase, 'YER', $effectiveYerRate, $yerRateMode);
                            $newPaidOriginal = CurrencyMath::fromSar($newPaidSar, $invoiceCurr, $invoiceExchangeRate, null, false);
                        }
                    } else {
                        $newPaidOriginal = CurrencyMath::fromSar($newPaidBase, $invoiceCurr, $invoiceExchangeRate, null, false);
                    }
                    $newPaymentType = $newRemainingBase < 0.01
                        ? 'cash'
                        : ($newPaidBase > 0 ? 'partial' : 'credit');

                    $targetInvoice->update([
                        'paid_amount_original' => number_format($newPaidOriginal, 2, '.', ''),
                        'paid_amount_base' => number_format($newPaidBase, 2, '.', ''),
                        'remaining_credit_base' => number_format($newRemainingBase, 2, '.', ''),
                        'payment_type' => $newPaymentType,
                    ]);
                }

                if ($amountSar <= 0.0 || $targetAmount <= 0.0) {
                    throw DomainValidationException::withMessage('amount', 'قيمة السند يجب أن تكون أكبر من صفر.');
                }

                $storedRate = ($currency->code === CurrencyMath::BASE_CURRENCY && $targetCurrencyCode === 'YER')
                    ? $effectiveYerRate
                    : $effectivePayRate;

                $receiptNumber = self::generateNextReceiptNumber($now);

                $payment = Payment::query()->create([
                    'client_uuid' => $clientUuid,
                    'receipt_number' => $receiptNumber,
                    'distributor_id' => $distributor->id,
                    'customer_id' => $customer->id,
                    'settlement_cycle_id' => $cycle->id,
                    'invoice_id' => $targetInvoice?->id,
                    'currency_code' => $currency->code,
                    'target_currency_code' => $targetCurrencyCode,
                    'exchange_rate' => number_format($storedRate, 4, '.', ''),
                    'amount_original' => number_format($amountOriginal, 2, '.', ''),
                    'amount_base' => number_format($amountSar, 2, '.', ''),
                    'amount_sar' => number_format($amountSar, 2, '.', ''),
                    'target_amount' => number_format($targetAmount, 2, '.', ''),
                    'note' => $note,
                    'print_count' => 0,
                    'device_created_at' => $deviceCreatedAt,
                    'synced_at' => $now,
                ]);

                if ($historicalRateAudit !== null) {
                    $auditCurr = $historicalRateAudit['currency_code'];
                    AuditLog::query()->create([
                        'user_id' => $distributor->id,
                        'action' => 'historical_exchange_rate_used',
                        'entity_type' => 'Payment',
                        'entity_id' => $payment->id,
                        'old_values' => [
                            'currency_code' => $auditCurr,
                            'historical_rate_id' => $historicalRateAudit['history_id'],
                        ],
                        'new_values' => [
                            'currency_code' => $auditCurr,
                            'exchange_rate_used' => number_format($historicalRateAudit['client_rate'], 4, '.', ''),
                            'current_live_rate' => number_format($historicalRateAudit['live_rate'], 4, '.', ''),
                            'receipt_number' => $payment->receipt_number,
                            'summary' => "اعتماد سعر صرف تاريخي محفوظ أوفلاين ({$auditCurr}: "
                                .CurrencyMath::formatRate($historicalRateAudit['client_rate']).") لسند قبض #{$payment->receipt_number}",
                        ],
                        'is_red_flag' => false,
                        'device_created_at' => $deviceCreatedAt,
                        'created_at' => $now,
                    ]);
                } elseif ($rateMismatchRedFlag && $clientRate !== null) {
                    AuditLog::query()->create([
                        'user_id' => $distributor->id,
                        'action' => 'exchange_rate_mismatch',
                        'entity_type' => 'Payment',
                        'entity_id' => $payment->id,
                        'old_values' => [
                            'currency_code' => $currency->code,
                            'client_exchange_rate' => number_format($clientRate, 4, '.', ''),
                        ],
                        'new_values' => [
                            'currency_code' => $currency->code,
                            'server_exchange_rate' => number_format($storedRate, 4, '.', ''),
                            'receipt_number' => $payment->receipt_number,
                            'amount_original' => number_format($amountOriginal, 2, '.', ''),
                            'amount_base' => number_format($amountSar, 2, '.', ''),
                        ],
                        'is_red_flag' => true,
                        'device_created_at' => $deviceCreatedAt,
                        'created_at' => $now,
                    ]);
                }

                $newExpectedCash = round((float) $cycle->expected_cash + $amountSar, 2);
                $cycle->update([
                    'expected_cash' => number_format($newExpectedCash, 2, '.', ''),
                ]);

                $balanceColumn = $targetCurrencyCode === 'YER' ? 'balance_yer' : 'current_balance';
                $newCustomerBalance = round((float) $customer->{$balanceColumn} - $targetAmount, 2);

                CustomerLedgerEntry::query()->create([
                    'customer_id' => $customer->id,
                    'distributor_id' => $distributor->id,
                    'settlement_cycle_id' => $cycle->id,
                    'entry_type' => 'payment',
                    'reference_id' => $payment->id,
                    'currency_code' => $currency->code,
                    'account_currency_code' => $targetCurrencyCode,
                    'exchange_rate' => number_format($storedRate, 4, '.', ''),
                    'amount_original' => number_format($amountOriginal, 2, '.', ''),
                    'debit' => '0.00',
                    'credit' => number_format($targetAmount, 2, '.', ''),
                    'balance_after' => number_format($newCustomerBalance, 2, '.', ''),
                    'note' => $note ?? "سند قبض #{$payment->receipt_number}",
                    'device_created_at' => $deviceCreatedAt,
                    'created_at' => $now,
                ]);

                $customer->update([
                    $balanceColumn => number_format($newCustomerBalance, 2, '.', ''),
                    'last_transaction_at' => $now,
                ]);

                return $payment;
            });
        } catch (UniqueConstraintViolationException $e) {
            $concurrentExisting = Payment::query()
                ->where('client_uuid', $clientUuid)
                ->where('distributor_id', $distributor->id)
                ->with([
                    'customer:id,client_uuid,name,phone,region_id,address,current_balance,balance_yer',
                    'invoice:id,invoice_number,currency_code',
                    'currency:code,name_ar,symbol,is_base,exchange_rate',
                ])
                ->first();

            if ($concurrentExisting !== null) {
                return [
                    'payment' => $concurrentExisting,
                    'created' => false,
                ];
            }

            throw $e;
        }

        $payment->load([
            'customer:id,client_uuid,name,phone,region_id,address,current_balance,balance_yer',
            'invoice:id,invoice_number,currency_code',
            'currency:code,name_ar,symbol,is_base,exchange_rate',
        ]);

        return [
            'payment' => $payment,
            'created' => true,
        ];
    }

    /**
     * Atomically increment payment receipt print_count and log payment_reprint when print_count > 1.
     */
    public function recordPrint(User $distributor, Payment $payment): Payment
    {
        if ((int) $payment->distributor_id !== (int) $distributor->id) {
            throw new AccessDeniedHttpException('غير مصرح لك بالوصول إلى سند القبض هذا.');
        }

        $updatedPayment = DB::transaction(function () use ($distributor, $payment): Payment {
            $now = now('Asia/Aden');

            $locked = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousCount = (int) $locked->print_count;
            $newCount = $previousCount + 1;

            $locked->update([
                'print_count' => $newCount,
            ]);

            if ($newCount > 1) {
                AuditLog::query()->create([
                    'user_id' => $distributor->id,
                    'action' => 'payment_reprint',
                    'entity_type' => 'Payment',
                    'entity_id' => $locked->id,
                    'old_values' => [
                        'print_count' => $previousCount,
                    ],
                    'new_values' => [
                        'payment_id' => $locked->id,
                        'receipt_number' => $locked->receipt_number,
                        'print_count' => $newCount,
                        'distributor_id' => $distributor->id,
                        'printed_at' => $now->copy()->setTimezone('Asia/Aden')->toIso8601String(),
                    ],
                    'is_red_flag' => true,
                    'device_created_at' => $now,
                    'created_at' => $now,
                ]);
            }

            return $locked;
        });

        $updatedPayment->load([
            'customer:id,client_uuid,name,phone,region_id,address,current_balance',
            'invoice:id,invoice_number',
            'currency:code,name_ar,symbol,is_base,exchange_rate',
        ]);

        return $updatedPayment;
    }

    /**
     * Generate the next unique sequential receipt number for the given date inside an active transaction.
     */
    public static function generateNextReceiptNumber(CarbonInterface $date): string
    {
        $prefix = 'PAY-'.$date->format('Ymd').'-';
        $prefixLen = strlen($prefix);

        $lastReceiptNumber = Payment::query()
            ->where('receipt_number', 'like', $prefix.'%')
            ->orderByRaw('CAST(SUBSTRING(receipt_number, ?) AS UNSIGNED) DESC', [$prefixLen + 1])
            ->lockForUpdate()
            ->value('receipt_number');

        $nextSeq = 1;
        if (is_string($lastReceiptNumber) && str_starts_with($lastReceiptNumber, $prefix)) {
            $nextSeq = ((int) substr($lastReceiptNumber, $prefixLen)) + 1;
        }

        return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    private function parseDeviceTimestamp(?string $value): Carbon
    {
        if (blank($value)) {
            return now('Asia/Aden');
        }

        $trimmed = trim($value);
        $hasTimezone = (bool) preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $trimmed);

        return $hasTimezone
            ? Carbon::parse($trimmed)->setTimezone('Asia/Aden')
            : Carbon::parse($trimmed, 'Asia/Aden');
    }
}
