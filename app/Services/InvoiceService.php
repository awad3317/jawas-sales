<?php

namespace App\Services;

use App\Exceptions\DomainValidationException;
use App\Models\AuditLog;
use App\Models\ClearanceDiscount;
use App\Models\Currency;
use App\Models\CurrencyRateHistory;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\DistributorProductClearance;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SettlementCycle;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VanStock;
use App\Support\CurrencyMath;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class InvoiceService
{
    /**
     * List invoices belonging to the authenticated distributor, latest first, with optional filters.
     *
     * @param  array{customer_id?: mixed, settlement_cycle_id?: mixed, payment_type?: mixed, current_cycle_only?: mixed}  $filters
     * @return Collection<int, Invoice>
     */
    public function listDistributorInvoices(User $distributor, array $filters = []): Collection
    {
        $query = Invoice::query()
            ->where('distributor_id', $distributor->id)
            ->with($this->defaultInvoiceRelations());

        if (isset($filters['customer_id']) && $filters['customer_id'] !== '') {
            $query->where('customer_id', (int) $filters['customer_id']);
        }

        if (isset($filters['payment_type']) && $filters['payment_type'] !== '') {
            $query->where('payment_type', (string) $filters['payment_type']);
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
     * Load a single invoice ensuring it belongs to the authenticated distributor.
     */
    public function getDistributorInvoice(User $distributor, Invoice $invoice): Invoice
    {
        if ((int) $invoice->distributor_id !== (int) $distributor->id) {
            throw new AccessDeniedHttpException('غير مصرح لك بالوصول إلى هذه الفاتورة.');
        }

        return $invoice->loadMissing($this->defaultInvoiceRelations());
    }

    /**
     * Idempotently create a mixed-unit invoice with server-side pricing, clearance discounts,
     * pessimistic van-stock deduction, optional immediate multi-currency payment, and customer ledger entries.
     *
     * @param  array{
     *     client_uuid: string,
     *     customer_id: int|string,
     *     items: list<array{
     *         product_id: int|string,
     *         cartons_qty?: int|string|null,
     *         small_units_qty?: int|string|null,
     *         apply_clearance?: bool|int|string|null
     *     }>,
     *     paid_amount?: float|int|string|null,
     *     currency_code?: ?string,
     *     client_exchange_rate?: float|int|string|null,
     *     payment_client_uuid?: ?string,
     *     gps_lat?: float|string|null,
     *     gps_lng?: float|string|null,
     *     note?: ?string,
     *     device_created_at?: ?string
     * }  $data
     * @param  array{allow_historical_rate?: bool}  $options
     * @return array{invoice: Invoice, created: bool}
     */
    public function createOrGet(User $distributor, array $data, array $options = []): array
    {
        $clientUuid = strtolower(trim((string) ($data['client_uuid'] ?? '')));

        if ($clientUuid === '') {
            throw DomainValidationException::withMessage('client_uuid', 'المعرف المحلي للفاتورة (client_uuid) مطلوب.');
        }

        // 1. Idempotency Check FIRST
        $existing = Invoice::query()
            ->where('client_uuid', $clientUuid)
            ->with($this->defaultInvoiceRelations())
            ->first();

        if ($existing !== null) {
            if ((int) $existing->distributor_id !== (int) $distributor->id) {
                throw DomainValidationException::withMessage(
                    'client_uuid',
                    'المعرف المحلي للفاتورة (client_uuid) مستخدم مسبقاً.'
                );
            }

            return [
                'invoice' => $existing,
                'created' => false,
            ];
        }

        // 2. Pre-Flight Validation on Items, Currency, and Payment Inputs
        $rawItems = $data['items'] ?? [];
        if (! is_array($rawItems) || $rawItems === []) {
            throw DomainValidationException::withMessage('items', 'يجب إضافة صنف واحد على الأقل إلى الفاتورة.');
        }

        $seenProducts = [];
        $normalizedItems = [];

        foreach (array_values($rawItems) as $index => $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            if ($productId <= 0) {
                throw DomainValidationException::withMessage(
                    "items.{$index}.product_id",
                    'معرف الصنف غير صالح.'
                );
            }

            if (isset($seenProducts[$productId])) {
                throw DomainValidationException::withMessage(
                    "items.{$index}.product_id",
                    'لا يمكن تكرار نفس الصنف في أكثر من سطر داخل نفس الفاتورة.'
                );
            }
            $seenProducts[$productId] = true;

            $cartonsQty = (int) ($item['cartons_qty'] ?? 0);
            $smallUnitsQty = (int) ($item['small_units_qty'] ?? 0);
            $applyClearance = filter_var(
                $item['apply_clearance'] ?? $item['use_clearance_price'] ?? $item['is_clearance'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );

            if ($cartonsQty < 0 || $smallUnitsQty < 0 || ($cartonsQty + $smallUnitsQty) <= 0) {
                throw DomainValidationException::withMessage(
                    "items.{$index}",
                    'يجب أن تكون الكمية المباعة (كراتين أو وحدات صغرى) أكبر من صفر.'
                );
            }

            if ($applyClearance && $cartonsQty <= 0) {
                throw DomainValidationException::withMessage(
                    "items.{$index}.apply_clearance",
                    'عرض التصفية يطبق على الكراتين فقط (يجب أن تكون كمية الكراتين أكبر من صفر).'
                );
            }

            $normalizedItems[] = [
                'original_index' => $index,
                'product_id' => $productId,
                'cartons_qty' => $cartonsQty,
                'small_units_qty' => $smallUnitsQty,
                'apply_clearance' => $applyClearance,
            ];
        }

        $paidOriginalRaw = $data['paid_amount_original'] ?? $data['paid_amount'] ?? 0;
        $paidAmountOriginal = ($paidOriginalRaw !== '' && $paidOriginalRaw !== null)
            ? round((float) $paidOriginalRaw, 2)
            : 0.0;

        if ($paidAmountOriginal < 0) {
            throw DomainValidationException::withMessage('paid_amount', 'المبلغ المدفوع لا يمكن أن يكون سالباً.');
        }

        $rawInvCurrency = $data['invoice_currency_code'] ?? $data['currency_code'] ?? CurrencyMath::BASE_CURRENCY;
        $requestedInvCode = ($rawInvCurrency !== null && trim((string) $rawInvCurrency) !== '')
            ? strtoupper(trim((string) $rawInvCurrency))
            : CurrencyMath::BASE_CURRENCY;

        $rawPayCurrency = $data['payment_currency_code'] ?? null;
        $requestedPayCode = ($rawPayCurrency !== null && trim((string) $rawPayCurrency) !== '')
            ? strtoupper(trim((string) $rawPayCurrency))
            : null;

        // Backward compatibility: legacy callers sending currency_code=USD without payment_currency_code
        if ($requestedInvCode === 'USD' && $requestedPayCode === null) {
            $requestedInvCode = CurrencyMath::BASE_CURRENCY;
            $requestedPayCode = 'USD';
        }

        if (! in_array($requestedInvCode, [CurrencyMath::BASE_CURRENCY, 'YER'], true)) {
            throw DomainValidationException::withMessage('currency_code', 'العملة المحددة غير صالحة أو غير مفعلة.');
        }

        $invoiceCurrencyObj = Currency::query()
            ->where('code', $requestedInvCode)
            ->where('is_active', true)
            ->first();

        if ($invoiceCurrencyObj === null) {
            throw DomainValidationException::withMessage('currency_code', 'العملة المحددة غير صالحة أو غير مفعلة.');
        }

        $targetPayCode = $paidAmountOriginal > 0.0
            ? ($requestedPayCode ?? $requestedInvCode)
            : $requestedInvCode;

        $paymentCurrency = Currency::query()
            ->where('code', $targetPayCode)
            ->where('is_active', true)
            ->first();

        if ($paymentCurrency === null) {
            $errorKey = $requestedPayCode !== null ? 'payment_currency_code' : 'currency_code';
            throw DomainValidationException::withMessage($errorKey, 'العملة المحددة غير صالحة أو غير مفعلة.');
        }

        $yerCurrency = $requestedInvCode === 'YER'
            ? $invoiceCurrencyObj
            : ($targetPayCode === 'YER'
                ? $paymentCurrency
                : Currency::query()->where('code', 'YER')->where('is_active', true)->first());

        $submittedRateRaw = $data['exchange_rate_used'] ?? $data['client_exchange_rate'] ?? null;
        $hasClientRate = $submittedRateRaw !== null
            && $submittedRateRaw !== ''
            && is_numeric($submittedRateRaw);
        $clientRate = $hasClientRate ? round((float) $submittedRateRaw, 4) : null;
        $allowHistoricalRate = filter_var($options['allow_historical_rate'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $paymentClientUuid = ! empty($data['payment_client_uuid'])
            ? strtolower(trim((string) $data['payment_client_uuid']))
            : $this->derivePaymentUuid($clientUuid);

        $deviceCreatedAt = $this->parseDeviceTimestamp(
            isset($data['device_created_at']) ? (string) $data['device_created_at'] : null
        );

        // 3. Atomic DB Transaction with Pessimistic Row Locking
        try {
            $invoice = DB::transaction(function () use (
                $distributor,
                $data,
                $clientUuid,
                $paymentClientUuid,
                $normalizedItems,
                $requestedInvCode,
                $invoiceCurrencyObj,
                $paymentCurrency,
                $yerCurrency,
                $paidAmountOriginal,
                $clientRate,
                $allowHistoricalRate,
                $deviceCreatedAt
            ): Invoice {
                $now = now('Asia/Aden');

                // A. Lock Active Customer and verify route authorization BEFORE checking cycle state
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

                // B. Require Open SettlementCycle (locked)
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

                // C. Resolve effective exchange rates (live vs validated historical offline rates) BEFORE line conversion
                $invoiceCurrencyCode = $requestedInvCode;
                $livePayRate = round((float) $paymentCurrency->exchange_rate, 4);
                $payRateMode = $paymentCurrency->resolvedRateMode();
                $effectivePayRate = $livePayRate;

                $liveYerRate = $yerCurrency !== null ? round((float) $yerCurrency->exchange_rate, 4) : 530.0;
                $yerRateMode = $yerCurrency !== null ? $yerCurrency->resolvedRateMode() : CurrencyMath::MODE_UNITS_PER_SAR;
                $effectiveYerRate = $liveYerRate;

                $historicalRateAudit = null;
                $rateMismatchRedFlag = false;

                if ($clientRate !== null && ($paidAmountOriginal > 0.0 || $invoiceCurrencyCode === 'YER')) {
                    $rateTargetCurrency = ($paidAmountOriginal > 0.0 && $paymentCurrency->code !== CurrencyMath::BASE_CURRENCY)
                        ? $paymentCurrency
                        : ($invoiceCurrencyCode === 'YER' && $yerCurrency !== null ? $yerCurrency : $invoiceCurrencyObj);

                    $subjectLiveRate = round((float) $rateTargetCurrency->exchange_rate, 4);

                    if (abs($clientRate - $subjectLiveRate) >= 0.0001) {
                        if ($allowHistoricalRate) {
                            if ($rateTargetCurrency->code === CurrencyMath::BASE_CURRENCY || (bool) $rateTargetCurrency->is_base) {
                                throw DomainValidationException::withMessage(
                                    'exchange_rate_used',
                                    'سعر الصرف للعملة الأساسية (SAR) ثابت عند 1.00 ولا يمكن تغييره.'
                                );
                            }

                            $matchedHistory = CurrencyRateHistory::findOverlappingRate(
                                (string) $rateTargetCurrency->code,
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
                                'currency_code' => (string) $rateTargetCurrency->code,
                                'history_id' => $matchedHistory->id,
                                'client_rate' => $clientRate,
                                'live_rate' => $subjectLiveRate,
                            ];

                            if ($rateTargetCurrency->code === $paymentCurrency->code) {
                                $effectivePayRate = $clientRate;
                            }
                            if ($rateTargetCurrency->code === 'YER') {
                                $effectiveYerRate = $clientRate;
                            }
                        } else {
                            $rateMismatchRedFlag = true;
                        }
                    }
                }

                // D. Sort items by product_id ascending to prevent deadlocks during row locking
                $sortedItems = $normalizedItems;
                usort(
                    $sortedItems,
                    fn (array $a, array $b): int => $a['product_id'] <=> $b['product_id']
                );

                $productIds = array_map(
                    fn (array $item): int => $item['product_id'],
                    $sortedItems
                );

                /** @var Collection<int, Product> $products */
                $products = Product::query()
                    ->whereIn('id', $productIds)
                    ->where('is_active', true)
                    ->get()
                    ->keyBy('id');

                $subtotalBase = 0.0;
                $discountTotalBase = 0.0;
                $grandTotalBase = 0.0;
                $preparedLines = [];
                $hasConvertedSarItem = false;
                $hasConvertedYerItem = false;

                // E. Lock VanStock & ClearanceDiscount rows, validate stock/discounts, and compute server prices in $invoiceCurrencyCode
                foreach ($sortedItems as $item) {
                    $productId = $item['product_id'];
                    $origIndex = $item['original_index'];

                    /** @var Product|null $product */
                    $product = $products->get($productId);
                    if ($product === null) {
                        throw DomainValidationException::withMessage(
                            "items.{$origIndex}.product_id",
                            'الصنف المحدد غير موجود أو غير نشط.'
                        );
                    }

                    $cartonsQty = $item['cartons_qty'];
                    $smallUnitsQty = $item['small_units_qty'];
                    if ($product->isCartonOnly() && $smallUnitsQty > 0) {
                        throw DomainValidationException::withMessage(
                            "items.{$origIndex}.small_units_qty",
                            "المنتج ({$product->name}) يُباع بالكرتون فقط ولا يقبل إدخال وحدات صغرى."
                        );
                    }

                    $unitsPerCarton = max(1, (int) $product->units_per_carton);
                    $baseUnitsQty = ($cartonsQty * $unitsPerCarton) + $smallUnitsQty;

                    $vanStock = VanStock::query()
                        ->where('distributor_id', $distributor->id)
                        ->where('product_id', $product->id)
                        ->lockForUpdate()
                        ->first();

                    $availableBase = $vanStock !== null ? (int) $vanStock->quantity_base_units : 0;
                    if ($availableBase < $baseUnitsQty) {
                        $availableFormatted = $product->formatStock($availableBase);

                        throw DomainValidationException::withMessage(
                            "items.{$origIndex}",
                            "الكمية المتوفرة في السيارة للصنف ({$product->name}) غير كافية. المتوفر حالياً: {$availableFormatted}."
                        );
                    }

                    $productCurrency = strtoupper((string) ($product->currency_code ?: CurrencyMath::BASE_CURRENCY));
                    $convertProductAmount = static function (float $amount) use (
                        $productCurrency,
                        $invoiceCurrencyCode,
                        $effectiveYerRate,
                        $yerRateMode,
                        &$hasConvertedSarItem,
                        &$hasConvertedYerItem
                    ): float {
                        if ($productCurrency === $invoiceCurrencyCode) {
                            return round($amount, 2);
                        }
                        if ($productCurrency === CurrencyMath::BASE_CURRENCY && $invoiceCurrencyCode === 'YER') {
                            $hasConvertedSarItem = true;

                            return CurrencyMath::fromSar($amount, 'YER', $effectiveYerRate, $yerRateMode, false);
                        }

                        $hasConvertedYerItem = true;

                        return CurrencyMath::toSar($amount, 'YER', $effectiveYerRate, $yerRateMode);
                    };

                    $standardCartonPrice = $convertProductAmount((float) $product->carton_price);
                    $smallUnitPrice = $convertProductAmount((float) $product->small_unit_price);
                    $effectiveCartonPrice = $standardCartonPrice;
                    $isClearance = false;
                    $clearanceDiscount = null;
                    $distributorClearance = null;
                    $lineDiscountBase = 0.0;

                    if ($item['apply_clearance']) {
                        $distributorClearance = DistributorProductClearance::query()
                            ->where('distributor_id', $distributor->id)
                            ->where('product_id', $product->id)
                            ->where('is_active', true)
                            ->orderByDesc('id')
                            ->lockForUpdate()
                            ->first();

                        if ($distributorClearance !== null && $distributorClearance->remainingCartons() <= 0) {
                            $distributorClearance->update([
                                'is_active' => false,
                                'deactivated_at' => $now,
                            ]);
                            $distributorClearance = null;
                        }

                        if ($distributorClearance !== null) {
                            $remainingDistCartons = $distributorClearance->remainingCartons();
                            if ($cartonsQty > $remainingDistCartons) {
                                $majorUnit = $product->majorUnitName();

                                throw DomainValidationException::withMessage(
                                    "items.{$origIndex}.apply_clearance",
                                    "الكمية المطلوبة بسعر التصفية تتجاوز الحد المتبقي المسموح لك ({$remainingDistCartons} {$majorUnit}) للمنتج {$product->name}."
                                );
                            }

                            $effectiveCartonPrice = $convertProductAmount((float) $distributorClearance->clearance_price);
                            $isClearance = true;
                            $perCartonDiscount = max(0.0, round($standardCartonPrice - $effectiveCartonPrice, 2));
                            $lineDiscountBase = round($cartonsQty * $perCartonDiscount, 2);
                        } else {
                            $clearanceDiscount = ClearanceDiscount::query()
                                ->where('product_id', $product->id)
                                ->where('is_active', true)
                                ->where('starts_at', '<=', $now)
                                ->where(function ($sub) use ($distributor): void {
                                    $sub->whereNull('distributor_id')
                                        ->orWhere('distributor_id', $distributor->id);
                                })
                                ->where(function ($sub) use ($now): void {
                                    $sub->whereNull('ends_at')
                                        ->orWhere('ends_at', '>=', $now);
                                })
                                ->whereColumn('used_base_units', '<', 'max_base_units')
                                ->orderByRaw('distributor_id IS NULL ASC')
                                ->orderBy('id')
                                ->lockForUpdate()
                                ->first();

                            if ($clearanceDiscount === null) {
                                throw DomainValidationException::withMessage(
                                    "items.{$origIndex}.apply_clearance",
                                    'لا يوجد عرض تصفية نشط لهذا الصنف.'
                                );
                            }

                            $clearanceBaseUnitsNeeded = $cartonsQty * $unitsPerCarton;
                            if ((int) $clearanceDiscount->max_base_units > 0 && $clearanceBaseUnitsNeeded > $clearanceDiscount->remainingBaseUnits()) {
                                $remainingClearanceFormatted = $product->formatStock($clearanceDiscount->remainingBaseUnits());

                                throw DomainValidationException::withMessage(
                                    "items.{$origIndex}.apply_clearance",
                                    "كمية الكراتين المطلوبة بسعر التصفية للصنف ({$product->name}) تتجاوز الكمية المتبقية في العرض ({$remainingClearanceFormatted})."
                                );
                            }

                            $effectiveCartonPrice = $convertProductAmount((float) $clearanceDiscount->clearance_carton_price);
                            $isClearance = true;
                            $perCartonDiscount = max(0.0, round($standardCartonPrice - $effectiveCartonPrice, 2));
                            $lineDiscountBase = round($cartonsQty * $perCartonDiscount, 2);
                        }
                    }

                    $standardLineSubtotal = round(($cartonsQty * $standardCartonPrice) + ($smallUnitsQty * $smallUnitPrice), 2);
                    $effectiveLineTotal = round(($cartonsQty * $effectiveCartonPrice) + ($smallUnitsQty * $smallUnitPrice), 2);

                    $subtotalBase = round($subtotalBase + $standardLineSubtotal, 2);
                    $discountTotalBase = round($discountTotalBase + $lineDiscountBase, 2);
                    $grandTotalBase = round($grandTotalBase + $effectiveLineTotal, 2);

                    $unitType = ($cartonsQty > 0 && $smallUnitsQty > 0)
                        ? 'mixed'
                        : ($cartonsQty > 0 ? 'carton' : 'small');

                    $preparedLines[] = [
                        'product' => $product,
                        'van_stock' => $vanStock,
                        'clearance_discount' => $clearanceDiscount,
                        'distributor_clearance' => $distributorClearance,
                        'unit_type' => $unitType,
                        'cartons_qty' => $cartonsQty,
                        'small_units_qty' => $smallUnitsQty,
                        'units_per_carton' => $unitsPerCarton,
                        'base_units_qty' => $baseUnitsQty,
                        'effective_carton_price' => $effectiveCartonPrice,
                        'small_unit_price' => $smallUnitPrice,
                        'is_clearance' => $isClearance,
                        'line_discount_base' => $lineDiscountBase,
                        'line_total_base' => $effectiveLineTotal,
                    ];
                }

                // Apply Half-Down-at-50 rounding to 100 YER when SAR-priced products are converted onto a YER invoice
                $conversionRoundingDiffYer = 0.0;
                if ($invoiceCurrencyCode === 'YER' && $hasConvertedSarItem) {
                    $rawConvertedTotal = $grandTotalBase;
                    $grandTotalBase = CurrencyMath::roundYerHalfDownTo100($rawConvertedTotal);
                    $conversionRoundingDiffYer = round($grandTotalBase - $rawConvertedTotal, 2);
                }

                // F. Compute Payment Settlement in Invoice Currency & Cash Box SAR Value
                $roundingDiffYer = $conversionRoundingDiffYer;
                $paymentAmountSar = 0.0;

                if ($paidAmountOriginal <= 0.0) {
                    $usedItemRate = ($hasConvertedSarItem || $hasConvertedYerItem)
                        ? $effectiveYerRate
                        : null;
                    $paymentType = 'credit';
                    $paidAmountBase = 0.0;
                    $paymentAmountSar = 0.0;
                    $remainingCreditBase = $grandTotalBase;
                    $invoiceExchangeRate = $usedItemRate ?? 1.0;
                    $paymentCurrencyCode = null;
                    $exchangeRateUsed = $usedItemRate;
                    $grandTotalOriginal = $grandTotalBase;
                } elseif ($invoiceCurrencyCode === CurrencyMath::BASE_CURRENCY) {
                    $invoiceExchangeRate = $effectivePayRate;
                    $paymentCurrencyCode = (string) $paymentCurrency->code;
                    $exchangeRateUsed = $effectivePayRate;

                    if ($paymentCurrency->code === 'YER') {
                        $yerSettlement = CurrencyMath::calculateYerCashSettlement($grandTotalBase, $effectivePayRate);
                        $payableYer = $yerSettlement['payable_yer'];
                        $grandTotalOriginal = $payableYer;

                        if (abs($paidAmountOriginal - $payableYer) <= 0.01) {
                            $paidAmountOriginal = $payableYer;
                            $paidAmountBase = $grandTotalBase;
                            $remainingCreditBase = 0.0;
                            $paymentType = 'cash';
                            $roundingDiffYer = $yerSettlement['rounding_diff_yer'];
                        } else {
                            $paidAmountBase = CurrencyMath::toSar($paidAmountOriginal, 'YER', $effectivePayRate, $payRateMode);
                            if (($paidAmountBase - $grandTotalBase) > 0.009) {
                                throw DomainValidationException::withMessage(
                                    'paid_amount',
                                    'المبلغ المدفوع يتجاوز إجمالي الفاتورة. لتسجيل مبلغ إضافي يرجى إصدار سند قبض مستقل.'
                                );
                            }

                            $remainingCreditBase = round(max(0.0, $grandTotalBase - $paidAmountBase), 2);
                            if ($remainingCreditBase < 0.01) {
                                $remainingCreditBase = 0.0;
                                $paidAmountBase = $grandTotalBase;
                            }

                            $paymentType = $remainingCreditBase < 0.01 ? 'cash' : 'partial';
                        }
                    } else {
                        $grandTotalOriginal = CurrencyMath::fromSar(
                            $grandTotalBase,
                            (string) $paymentCurrency->code,
                            $effectivePayRate,
                            $payRateMode,
                            false
                        );
                        $paidAmountBase = CurrencyMath::toSar(
                            $paidAmountOriginal,
                            (string) $paymentCurrency->code,
                            $effectivePayRate,
                            $payRateMode
                        );

                        if (($paidAmountBase - $grandTotalBase) > 0.009) {
                            throw DomainValidationException::withMessage(
                                'paid_amount',
                                'المبلغ المدفوع يتجاوز إجمالي الفاتورة. لتسجيل مبلغ إضافي يرجى إصدار سند قبض مستقل.'
                            );
                        }

                        $remainingCreditBase = round(max(0.0, $grandTotalBase - $paidAmountBase), 2);
                        if ($remainingCreditBase < 0.01) {
                            $remainingCreditBase = 0.0;
                            $paidAmountBase = $grandTotalBase;
                        }

                        $paymentType = $remainingCreditBase < 0.01 ? 'cash' : 'partial';
                    }

                    $paymentAmountSar = $paidAmountBase;
                } else {
                    // YER-denominated Invoice ($grandTotalBase is in YER)
                    $paymentCurrencyCode = (string) $paymentCurrency->code;

                    if ($paymentCurrencyCode === 'YER') {
                        $grandTotalOriginal = $grandTotalBase;
                        $invoiceExchangeRate = $effectiveYerRate;
                        $exchangeRateUsed = $effectiveYerRate;

                        if (($paidAmountOriginal - $grandTotalBase) > 0.01) {
                            throw DomainValidationException::withMessage(
                                'paid_amount',
                                'المبلغ المدفوع يتجاوز إجمالي الفاتورة. لتسجيل مبلغ إضافي يرجى إصدار سند قبض مستقل.'
                            );
                        }

                        $paidAmountBase = min($paidAmountOriginal, $grandTotalBase);
                        $remainingCreditBase = round(max(0.0, $grandTotalBase - $paidAmountBase), 2);
                        if ($remainingCreditBase < 0.01) {
                            $remainingCreditBase = 0.0;
                            $paidAmountBase = $grandTotalBase;
                            $paidAmountOriginal = $grandTotalBase;
                            $paymentType = 'cash';
                        } else {
                            $paymentType = 'partial';
                        }

                        $paymentAmountSar = CurrencyMath::toSar($paidAmountOriginal, 'YER', $effectiveYerRate, $yerRateMode);
                    } else {
                        $paymentAmountSar = CurrencyMath::toSar(
                            $paidAmountOriginal,
                            $paymentCurrencyCode,
                            $effectivePayRate,
                            $payRateMode
                        );
                        $paidInYer = CurrencyMath::fromSar(
                            $paymentAmountSar,
                            'YER',
                            $effectiveYerRate,
                            $yerRateMode,
                            false
                        );
                        $grandTotalSar = CurrencyMath::toSar($grandTotalBase, 'YER', $effectiveYerRate, $yerRateMode);
                        $grandTotalOriginal = CurrencyMath::fromSar(
                            $grandTotalSar,
                            $paymentCurrencyCode,
                            $effectivePayRate,
                            $payRateMode,
                            false
                        );
                        $invoiceExchangeRate = $paymentCurrencyCode === CurrencyMath::BASE_CURRENCY
                            ? $effectiveYerRate
                            : $effectivePayRate;
                        $exchangeRateUsed = $invoiceExchangeRate;

                        if (($paidInYer - $grandTotalBase) > 0.01 && ($paidAmountOriginal - $grandTotalOriginal) > 0.01) {
                            throw DomainValidationException::withMessage(
                                'paid_amount',
                                'المبلغ المدفوع يتجاوز إجمالي الفاتورة. لتسجيل مبلغ إضافي يرجى إصدار سند قبض مستقل.'
                            );
                        }

                        if (abs($paidInYer - $grandTotalBase) <= 0.01 || abs($paidAmountOriginal - $grandTotalOriginal) <= 0.01) {
                            $paidAmountBase = $grandTotalBase;
                            $remainingCreditBase = 0.0;
                            $paymentType = 'cash';
                        } else {
                            $paidAmountBase = $paidInYer;
                            $remainingCreditBase = round(max(0.0, $grandTotalBase - $paidAmountBase), 2);
                            if ($remainingCreditBase < 0.01) {
                                $remainingCreditBase = 0.0;
                                $paidAmountBase = $grandTotalBase;
                                $paymentType = 'cash';
                            } else {
                                $paymentType = 'partial';
                            }
                        }
                    }
                }

                // F. Persist Invoice Header
                $invoiceNumber = self::generateNextInvoiceNumber($now);

                $invoice = Invoice::query()->create([
                    'client_uuid' => $clientUuid,
                    'invoice_number' => $invoiceNumber,
                    'distributor_id' => $distributor->id,
                    'customer_id' => $customer->id,
                    'settlement_cycle_id' => $cycle->id,
                    'payment_type' => $paymentType,
                    'currency_code' => $invoiceCurrencyCode,
                    'payment_currency_code' => $paymentCurrencyCode,
                    'exchange_rate' => number_format($invoiceExchangeRate, 4, '.', ''),
                    'exchange_rate_used' => $exchangeRateUsed !== null ? number_format($exchangeRateUsed, 4, '.', '') : null,
                    'subtotal_base' => number_format($subtotalBase, 2, '.', ''),
                    'discount_total_base' => number_format($discountTotalBase, 2, '.', ''),
                    'grand_total_original' => number_format($grandTotalOriginal, 2, '.', ''),
                    'grand_total_base' => number_format($grandTotalBase, 2, '.', ''),
                    'paid_amount_original' => number_format($paidAmountOriginal, 2, '.', ''),
                    'rounding_diff_yer' => number_format($roundingDiffYer, 2, '.', ''),
                    'paid_amount_base' => number_format($paidAmountBase, 2, '.', ''),
                    'remaining_credit_base' => number_format($remainingCreditBase, 2, '.', ''),
                    'print_count' => 0,
                    'reprint_count' => 0,
                    'gps_lat' => isset($data['gps_lat']) && $data['gps_lat'] !== '' ? $data['gps_lat'] : null,
                    'gps_lng' => isset($data['gps_lng']) && $data['gps_lng'] !== '' ? $data['gps_lng'] : null,
                    'device_created_at' => $deviceCreatedAt,
                    'synced_at' => $now,
                ]);

                // G. Persist InvoiceItems, Deduct VanStocks, Insert Negative StockMovements, Update Clearance Quotas
                foreach ($preparedLines as $line) {
                    /** @var Product $product */
                    $product = $line['product'];
                    /** @var VanStock $vanStock */
                    $vanStock = $line['van_stock'];
                    /** @var ClearanceDiscount|null $clearanceDiscount */
                    $clearanceDiscount = $line['clearance_discount'];
                    $distributorClearance = $line['distributor_clearance'];

                    $primaryUnitSnapshot = $line['cartons_qty'] > 0
                        ? $line['effective_carton_price']
                        : $line['small_unit_price'];

                    InvoiceItem::query()->create([
                        'invoice_id' => $invoice->id,
                        'product_id' => $product->id,
                        'unit_type' => $line['unit_type'],
                        'quantity' => $line['cartons_qty'] + $line['small_units_qty'],
                        'cartons_qty' => $line['cartons_qty'],
                        'small_units_qty' => $line['small_units_qty'],
                        'base_units_deducted' => $line['base_units_qty'],
                        'unit_price_snapshot' => number_format($primaryUnitSnapshot, 2, '.', ''),
                        'carton_price_snapshot' => number_format($line['effective_carton_price'], 2, '.', ''),
                        'small_unit_price_snapshot' => number_format($line['small_unit_price'], 2, '.', ''),
                        'is_clearance' => $line['is_clearance'],
                        'clearance_discount_id' => $clearanceDiscount?->id,
                        'distributor_clearance_id' => $distributorClearance?->id,
                        'discount_amount_base' => number_format($line['line_discount_base'], 2, '.', ''),
                        'line_total_base' => number_format($line['line_total_base'], 2, '.', ''),
                    ]);

                    $newVanBalance = (int) $vanStock->quantity_base_units - $line['base_units_qty'];
                    $vanStock->update([
                        'quantity_base_units' => $newVanBalance,
                        'updated_at' => $now,
                    ]);

                    StockMovement::query()->create([
                        'distributor_id' => $distributor->id,
                        'product_id' => $product->id,
                        'settlement_cycle_id' => $cycle->id,
                        'movement_type' => 'sale_out',
                        'reference_type' => 'invoice',
                        'reference_id' => $invoice->id,
                        'quantity_change' => -$line['base_units_qty'],
                        'balance_after' => $newVanBalance,
                        'device_created_at' => $deviceCreatedAt,
                        'created_at' => $now,
                    ]);

                    if ($distributorClearance !== null) {
                        $nextUsedCartons = (int) $distributorClearance->used_cartons + (int) $line['cartons_qty'];
                        $updateAttrs = ['used_cartons' => $nextUsedCartons];
                        if ($nextUsedCartons >= (int) $distributorClearance->max_cartons) {
                            $updateAttrs['is_active'] = false;
                            $updateAttrs['deactivated_at'] = $now;
                        }
                        $distributorClearance->update($updateAttrs);
                    } elseif ($clearanceDiscount !== null) {
                        $consumedClearanceUnits = $line['cartons_qty'] * $line['units_per_carton'];
                        $clearanceDiscount->update([
                            'used_base_units' => (int) $clearanceDiscount->used_base_units + $consumedClearanceUnits,
                        ]);
                    }
                }

                // H. Audit Historical Offline Rate OR Red-Flag Exchange Rate Mismatch
                if ($historicalRateAudit !== null) {
                    $auditCurrencyCode = $historicalRateAudit['currency_code'];
                    AuditLog::query()->create([
                        'user_id' => $distributor->id,
                        'action' => 'historical_exchange_rate_used',
                        'entity_type' => 'Invoice',
                        'entity_id' => $invoice->id,
                        'old_values' => [
                            'currency_code' => $auditCurrencyCode,
                            'historical_rate_id' => $historicalRateAudit['history_id'],
                        ],
                        'new_values' => [
                            'currency_code' => $auditCurrencyCode,
                            'exchange_rate_used' => number_format($historicalRateAudit['client_rate'], 4, '.', ''),
                            'current_live_rate' => number_format($historicalRateAudit['live_rate'], 4, '.', ''),
                            'invoice_number' => $invoice->invoice_number,
                            'summary' => "اعتماد سعر صرف تاريخي محفوظ أوفلاين ({$auditCurrencyCode}: "
                                .CurrencyMath::formatRate($historicalRateAudit['client_rate']).") لفاتورة #{$invoice->invoice_number}",
                        ],
                        'is_red_flag' => false,
                        'device_created_at' => $deviceCreatedAt,
                        'created_at' => $now,
                    ]);
                } elseif ($rateMismatchRedFlag && $clientRate !== null) {
                    AuditLog::query()->create([
                        'user_id' => $distributor->id,
                        'action' => 'exchange_rate_mismatch',
                        'entity_type' => 'Invoice',
                        'entity_id' => $invoice->id,
                        'old_values' => [
                            'currency_code' => $paymentCurrency->code,
                            'client_exchange_rate' => number_format($clientRate, 4, '.', ''),
                        ],
                        'new_values' => [
                            'currency_code' => $paymentCurrency->code,
                            'server_exchange_rate' => number_format($invoiceExchangeRate, 4, '.', ''),
                            'invoice_number' => $invoice->invoice_number,
                            'paid_amount_original' => number_format($paidAmountOriginal, 2, '.', ''),
                            'paid_amount_base' => number_format($paidAmountBase, 2, '.', ''),
                        ],
                        'is_red_flag' => true,
                        'device_created_at' => $deviceCreatedAt,
                        'created_at' => $now,
                    ]);
                }

                // I. Customer Ledger Debit ('عليه') + Optional Immediate Payment & Credit ('له')
                $accountCurrencyCode = $invoiceCurrencyCode === 'YER' ? 'YER' : CurrencyMath::BASE_CURRENCY;
                $balanceColumn = $accountCurrencyCode === 'YER' ? 'balance_yer' : 'current_balance';
                $runningBalance = round((float) $customer->{$balanceColumn} + $grandTotalBase, 2);

                CustomerLedgerEntry::query()->create([
                    'customer_id' => $customer->id,
                    'distributor_id' => $distributor->id,
                    'settlement_cycle_id' => $cycle->id,
                    'entry_type' => 'invoice',
                    'reference_id' => $invoice->id,
                    'currency_code' => $invoiceCurrencyCode,
                    'account_currency_code' => $accountCurrencyCode,
                    'exchange_rate' => number_format($invoiceExchangeRate, 4, '.', ''),
                    'amount_original' => number_format($grandTotalOriginal, 2, '.', ''),
                    'debit' => number_format($grandTotalBase, 2, '.', ''),
                    'credit' => '0.00',
                    'balance_after' => number_format($runningBalance, 2, '.', ''),
                    'note' => "فاتورة بيع #{$invoice->invoice_number}",
                    'device_created_at' => $deviceCreatedAt,
                    'created_at' => $now,
                ]);

                if ($paidAmountBase > 0.0) {
                    $receiptNumber = PaymentService::generateNextReceiptNumber($now);
                    $paymentNote = isset($data['note']) && trim((string) $data['note']) !== ''
                        ? trim((string) $data['note'])
                        : "تحصيل فوري على الفاتورة #{$invoice->invoice_number}";

                    $payment = Payment::query()->create([
                        'client_uuid' => $paymentClientUuid,
                        'receipt_number' => $receiptNumber,
                        'distributor_id' => $distributor->id,
                        'customer_id' => $customer->id,
                        'settlement_cycle_id' => $cycle->id,
                        'invoice_id' => $invoice->id,
                        'currency_code' => $paymentCurrencyCode ?? $invoiceCurrencyCode,
                        'target_currency_code' => $accountCurrencyCode,
                        'exchange_rate' => number_format($invoiceExchangeRate, 4, '.', ''),
                        'amount_original' => number_format($paidAmountOriginal, 2, '.', ''),
                        'amount_base' => number_format($paymentAmountSar, 2, '.', ''),
                        'amount_sar' => number_format($paymentAmountSar, 2, '.', ''),
                        'target_amount' => number_format($paidAmountBase, 2, '.', ''),
                        'note' => $paymentNote,
                        'print_count' => 0,
                        'device_created_at' => $deviceCreatedAt,
                        'synced_at' => $now,
                    ]);

                    $cycle->update([
                        'expected_cash' => number_format(
                            round((float) $cycle->expected_cash + $paymentAmountSar, 2),
                            2,
                            '.',
                            ''
                        ),
                    ]);

                    $runningBalance = round($runningBalance - $paidAmountBase, 2);

                    CustomerLedgerEntry::query()->create([
                        'customer_id' => $customer->id,
                        'distributor_id' => $distributor->id,
                        'settlement_cycle_id' => $cycle->id,
                        'entry_type' => 'payment',
                        'reference_id' => $payment->id,
                        'currency_code' => $paymentCurrencyCode ?? $invoiceCurrencyCode,
                        'account_currency_code' => $accountCurrencyCode,
                        'exchange_rate' => number_format($invoiceExchangeRate, 4, '.', ''),
                        'amount_original' => number_format($paidAmountOriginal, 2, '.', ''),
                        'debit' => '0.00',
                        'credit' => number_format($paidAmountBase, 2, '.', ''),
                        'balance_after' => number_format($runningBalance, 2, '.', ''),
                        'note' => "سند قبض #{$payment->receipt_number} (فاتورة #{$invoice->invoice_number})",
                        'device_created_at' => $deviceCreatedAt,
                        'created_at' => $now,
                    ]);
                }

                $customer->update([
                    $balanceColumn => number_format($runningBalance, 2, '.', ''),
                    'last_transaction_at' => $now,
                ]);

                return $invoice;
            });
        } catch (UniqueConstraintViolationException $e) {
            $concurrentExisting = Invoice::query()
                ->where('client_uuid', $clientUuid)
                ->where('distributor_id', $distributor->id)
                ->with($this->defaultInvoiceRelations())
                ->first();

            if ($concurrentExisting !== null) {
                return [
                    'invoice' => $concurrentExisting,
                    'created' => false,
                ];
            }

            throw $e;
        }

        $invoice->load($this->defaultInvoiceRelations());

        return [
            'invoice' => $invoice,
            'created' => true,
        ];
    }

    /**
     * Atomically increment invoice print_count (and reprint_count) and log invoice_reprint when print_count > 1.
     */
    public function recordPrint(User $distributor, Invoice $invoice): Invoice
    {
        if ((int) $invoice->distributor_id !== (int) $distributor->id) {
            throw new AccessDeniedHttpException('غير مصرح لك بالوصول إلى هذه الفاتورة.');
        }

        $updatedInvoice = DB::transaction(function () use ($distributor, $invoice): Invoice {
            $now = now('Asia/Aden');

            $locked = Invoice::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousCount = (int) $locked->print_count;
            $newCount = $previousCount + 1;
            $newReprintCount = max(0, $newCount - 1);

            $locked->update([
                'print_count' => $newCount,
                'reprint_count' => $newReprintCount,
            ]);

            if ($newCount > 1) {
                AuditLog::query()->create([
                    'user_id' => $distributor->id,
                    'action' => 'invoice_reprint',
                    'entity_type' => 'Invoice',
                    'entity_id' => $locked->id,
                    'old_values' => [
                        'print_count' => $previousCount,
                    ],
                    'new_values' => [
                        'invoice_id' => $locked->id,
                        'invoice_number' => $locked->invoice_number,
                        'print_count' => $newCount,
                        'reprint_count' => $newReprintCount,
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

        return $updatedInvoice->load($this->defaultInvoiceRelations());
    }

    /**
     * Generate the next unique sequential invoice number for the given date inside an active transaction.
     */
    public static function generateNextInvoiceNumber(CarbonInterface $date): string
    {
        $prefix = 'INV-'.$date->format('Ymd').'-';
        $prefixLen = strlen($prefix);

        $lastInvoiceNumber = Invoice::query()
            ->where('invoice_number', 'like', $prefix.'%')
            ->orderByRaw('CAST(SUBSTRING(invoice_number, ?) AS UNSIGNED) DESC', [$prefixLen + 1])
            ->lockForUpdate()
            ->value('invoice_number');

        $nextSeq = 1;
        if (is_string($lastInvoiceNumber) && str_starts_with($lastInvoiceNumber, $prefix)) {
            $nextSeq = ((int) substr($lastInvoiceNumber, $prefixLen)) + 1;
        }

        return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Derive a deterministic RFC-4122-shaped UUID for an invoice's immediate checkout payment.
     */
    private function derivePaymentUuid(string $invoiceClientUuid): string
    {
        $hex = md5('jawas-invoice-payment:'.$invoiceClientUuid);

        return sprintf(
            '%s-%s-4%s-a%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 13, 3),
            substr($hex, 17, 3),
            substr($hex, 20, 12)
        );
    }

    /**
     * @return list<string>
     */
    private function defaultInvoiceRelations(): array
    {
        return [
            'customer:id,client_uuid,name,phone,region_id,address,current_balance,balance_yer',
            'items.product:id,sku,major_unit_name,name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,small_unit_price,carton_price,currency_code',
            'payments',
        ];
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
