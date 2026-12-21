<?php

namespace App\Services;

use App\Exceptions\DomainValidationException;
use App\Models\AuditLog;
use App\Models\ClearanceDiscount;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CustomerLedgerEntry;
use App\Models\CycleCashBox;
use App\Models\DistributorProductClearance;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SettlementCycle;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VanStock;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class InvoiceService
{
    public function __construct(public CurrencyExchangeService $exchangeService) {}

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
            } else {
                return new Collection;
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
     * Idempotently create one or more mixed-unit invoices (auto-split by product currency_code)
     * with server-side pricing, clearance discounts, pessimistic van-stock deduction,
     * optional immediate multi-currency payments, CycleCashBox updates, and account-scoped ledgers.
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
     *     is_full_settlement?: bool|int|string|null,
     *     payments_by_currency?: array<string, mixed>|null,
     *     gps_lat?: float|string|null,
     *     gps_lng?: float|string|null,
     *     note?: ?string,
     *     invoice_number?: ?string,
     *     invoice_numbers_by_currency?: array<string, ?string>|null,
     *     payment_receipt_number?: ?string,
     *     device_created_at?: ?string
     * }  $data
     * @return array{
     *     invoice: Invoice,
     *     invoices: list<Invoice>,
     *     is_split: bool,
     *     checkout_group_uuid: ?string,
     *     created: bool
     * }
     */
    public function createOrGet(User $distributor, array $data): array
    {
        $clientUuid = strtolower(trim((string) ($data['client_uuid'] ?? '')));

        if ($clientUuid === '') {
            throw DomainValidationException::withMessage('client_uuid', 'المعرف المحلي للفاتورة (client_uuid) مطلوب.');
        }

        // 1. Idempotency Check FIRST (matches single invoice OR split checkout_group_uuid)
        $idempotentHit = $this->findExistingCheckout($distributor, $clientUuid);
        if ($idempotentHit !== null) {
            return $idempotentHit;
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

            if ($cartonsQty > 1000000 || $smallUnitsQty > 1000000) {
                throw DomainValidationException::withMessage(
                    "items.{$index}",
                    'الكمية المباعة تتجاوز الحد الأقصى المسموح به.'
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

        $flatPaidAmount = isset($data['paid_amount']) && $data['paid_amount'] !== '' && $data['paid_amount'] !== null
            ? round((float) $data['paid_amount'], 2)
            : 0.0;

        if (! is_finite($flatPaidAmount) || $flatPaidAmount < 0.0 || $flatPaidAmount > 99999999.99) {
            throw DomainValidationException::withMessage('paid_amount', 'المبلغ المدفوع غير صالح أو يتجاوز الحد المسموح به.');
        }

        $flatCurrencyCode = isset($data['currency_code']) && trim((string) $data['currency_code']) !== ''
            ? strtoupper(trim((string) $data['currency_code']))
            : null;
        if ($flatCurrencyCode !== null) {
            $this->exchangeService->getBaseRate($flatCurrencyCode);
        }

        $hasFlatClientRate = isset($data['client_exchange_rate'])
            && $data['client_exchange_rate'] !== ''
            && is_numeric($data['client_exchange_rate']);
        $flatClientRate = $hasFlatClientRate ? round((float) $data['client_exchange_rate'], 4) : null;
        $flatIsFullSettlement = filter_var($data['is_full_settlement'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $rawPaymentsMap = is_array($data['payments_by_currency'] ?? null)
            ? $data['payments_by_currency']
            : [];
        $normalizedPaymentsMap = [];
        foreach ($rawPaymentsMap as $mapCode => $mapEntry) {
            $upperMapCode = strtoupper(trim((string) $mapCode));
            if ($upperMapCode === '') {
                continue;
            }
            $this->exchangeService->getBaseRate($upperMapCode);
            $entryArr = is_array($mapEntry)
                ? $mapEntry
                : ['paid_amount' => $mapEntry, 'paid_currency_code' => $upperMapCode];

            $paidAmt = isset($entryArr['paid_amount']) && $entryArr['paid_amount'] !== '' && $entryArr['paid_amount'] !== null
                ? round((float) $entryArr['paid_amount'], 2)
                : (isset($entryArr['amount']) && $entryArr['amount'] !== '' && $entryArr['amount'] !== null
                    ? round((float) $entryArr['amount'], 2)
                    : 0.0);
            if (! is_finite($paidAmt) || $paidAmt < 0.0 || $paidAmt > 99999999.99) {
                throw DomainValidationException::withMessage("payments_by_currency.{$upperMapCode}.paid_amount", 'المبلغ المدفوع غير صالح أو يتجاوز الحد المسموح به.');
            }

            $paidCurr = strtoupper(trim((string) ($entryArr['paid_currency_code'] ?? $entryArr['currency_code'] ?? $upperMapCode)));
            if ($paidCurr === '') {
                $paidCurr = $upperMapCode;
            }
            $this->exchangeService->getBaseRate($paidCurr);

            $normalizedPaymentsMap[$upperMapCode] = [
                'paid_amount' => $paidAmt,
                'paid_currency_code' => $paidCurr,
                'client_exchange_rate' => isset($entryArr['client_exchange_rate']) && is_numeric($entryArr['client_exchange_rate'])
                    ? round((float) $entryArr['client_exchange_rate'], 4)
                    : null,
                'payment_client_uuid' => ! empty($entryArr['payment_client_uuid'])
                    ? strtolower(trim((string) $entryArr['payment_client_uuid']))
                    : null,
                'receipt_number' => isset($entryArr['receipt_number']) && is_string($entryArr['receipt_number'])
                    ? trim($entryArr['receipt_number'])
                    : null,
                'is_full_settlement' => filter_var($entryArr['is_full_settlement'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        $deviceCreatedAt = $this->parseDeviceTimestamp(
            isset($data['device_created_at']) ? (string) $data['device_created_at'] : null
        );

        // 3. Atomic DB Transaction with Pessimistic Row Locking
        try {
            /** @var list<Invoice> $createdInvoices */
            $createdInvoices = DB::transaction(function () use (
                $distributor,
                $data,
                $clientUuid,
                $normalizedItems,
                $flatPaidAmount,
                $flatCurrencyCode,
                $flatClientRate,
                $flatIsFullSettlement,
                $normalizedPaymentsMap,
                $deviceCreatedAt
            ): array {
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

                $this->exchangeService->syncLegacyZeroedYerAccountIfNeeded($customer);

                // C. Sort items by product_id ascending to prevent deadlocks during row locking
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

                $preparedLines = [];

                // D. Lock VanStock & ClearanceDiscount rows in deterministic product_id order across the entire cart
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

                    $standardCartonPrice = round((float) $product->carton_price, 2);
                    $smallUnitPrice = round((float) $product->small_unit_price, 2);
                    $effectiveCartonPrice = $standardCartonPrice;
                    $effectiveSmallUnitPrice = $smallUnitPrice;
                    $isClearance = false;
                    $clearanceDiscount = null;
                    $distributorClearance = null;
                    $lineDiscountOriginal = 0.0;

                    if ($item['apply_clearance']) {
                        $distributorClearance = DistributorProductClearance::query()
                            ->where('distributor_id', $distributor->id)
                            ->where('product_id', $product->id)
                            ->where('is_active', true)
                            ->orderByDesc('id')
                            ->lockForUpdate()
                            ->first();

                        if ($distributorClearance !== null && $distributorClearance->remainingBaseUnits($unitsPerCarton) <= 0) {
                            $distributorClearance->update([
                                'is_active' => false,
                                'deactivated_at' => $now,
                            ]);
                            $distributorClearance = null;
                        }

                        if ($distributorClearance !== null) {
                            $remainingDistBase = $distributorClearance->remainingBaseUnits($unitsPerCarton);
                            if ($baseUnitsQty > $remainingDistBase) {
                                $remainingFormatted = $product->formatStock($remainingDistBase);

                                throw DomainValidationException::withMessage(
                                    "items.{$origIndex}.apply_clearance",
                                    "الكمية المطلوبة بسعر التصفية تتجاوز الحد المتبقي المسموح لك ({$remainingFormatted}) للمنتج {$product->name}."
                                );
                            }

                            $effectiveCartonPrice = round((float) $distributorClearance->clearance_price, 2);
                            $effectiveSmallUnitPrice = $product->isCartonOnly()
                                ? $smallUnitPrice
                                : $distributorClearance->effectiveClearanceUnitPrice($product);
                            $isClearance = true;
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

                            if ($cartonsQty <= 0) {
                                throw DomainValidationException::withMessage(
                                    "items.{$origIndex}.apply_clearance",
                                    'عرض التصفية يطبق على الكراتين فقط (يجب أن تكون كمية الكراتين أكبر من صفر).'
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

                            $effectiveCartonPrice = round((float) $clearanceDiscount->clearance_carton_price, 2);
                            $isClearance = true;
                        }
                    }

                    $standardLineSubtotal = round(($cartonsQty * $standardCartonPrice) + ($smallUnitsQty * $smallUnitPrice), 2);
                    $effectiveLineTotal = round(($cartonsQty * $effectiveCartonPrice) + ($smallUnitsQty * $effectiveSmallUnitPrice), 2);
                    if ($isClearance) {
                        $lineDiscountOriginal = max(0.0, round($standardLineSubtotal - $effectiveLineTotal, 2));
                    }

                    $unitType = ($cartonsQty > 0 && $smallUnitsQty > 0)
                        ? 'mixed'
                        : ($cartonsQty > 0 ? 'carton' : 'small');

                    $productCurrency = strtoupper(trim((string) ($product->currency_code ?: 'SAR')));

                    $preparedLines[$origIndex] = [
                        'currency_code' => $productCurrency,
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
                        'effective_small_unit_price' => $effectiveSmallUnitPrice,
                        'small_unit_price' => $smallUnitPrice,
                        'is_clearance' => $isClearance,
                        'line_standard_original' => $standardLineSubtotal,
                        'line_discount_original' => $lineDiscountOriginal,
                        'line_total_original' => $effectiveLineTotal,
                    ];
                }

                // Group prepared lines by currency in original cart order
                ksort($preparedLines);
                $currencyGroups = [];
                foreach ($preparedLines as $line) {
                    $code = $line['currency_code'];
                    if (! isset($currencyGroups[$code])) {
                        $currencyGroups[$code] = [
                            'lines' => [],
                            'subtotal_original' => 0.0,
                            'discount_total_original' => 0.0,
                            'grand_total_original' => 0.0,
                        ];
                    }
                    $currencyGroups[$code]['lines'][] = $line;
                    $currencyGroups[$code]['subtotal_original'] = round($currencyGroups[$code]['subtotal_original'] + $line['line_standard_original'], 2);
                    $currencyGroups[$code]['discount_total_original'] = round($currencyGroups[$code]['discount_total_original'] + $line['line_discount_original'], 2);
                    $currencyGroups[$code]['grand_total_original'] = round($currencyGroups[$code]['grand_total_original'] + $line['line_total_original'], 2);
                }

                $groupCurrencies = array_keys($currencyGroups);
                $isSplit = count($groupCurrencies) > 1;
                $checkoutGroupUuid = $isSplit ? $clientUuid : null;

                if ($isSplit && $flatPaidAmount > 0.0 && $normalizedPaymentsMap === []) {
                    throw DomainValidationException::withMessage(
                        'payments_by_currency',
                        'عند وجود أصناف بعملات مختلفة يجب تحديد المبلغ المدفوع لكل عملة عبر (payments_by_currency) أو جعله صفراً للبيع الآجل.'
                    );
                }

                // Ensure all extra keys in payments_by_currency don't hide errors silently if unrelated, and verify CustomerAccounts
                $lockedAccounts = CustomerAccount::query()
                    ->where('customer_id', $customer->id)
                    ->whereIn('currency_code', $groupCurrencies)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy(static fn (CustomerAccount $acc): string => strtoupper(trim((string) $acc->currency_code)));

                foreach ($groupCurrencies as $grpCurrency) {
                    /** @var CustomerAccount|null $account */
                    $account = $lockedAccounts->get($grpCurrency);
                    if ($account === null) {
                        throw DomainValidationException::withMessage(
                            'customer_id',
                            "لا يوجد حساب مفتوح للبقالة بعملة ({$grpCurrency})، يرجى فتح الحساب من الإدارة أولاً."
                        );
                    }
                    if (! (bool) $account->is_active) {
                        throw DomainValidationException::withMessage(
                            'customer_id',
                            "حساب البقالة بعملة ({$grpCurrency}) معطّل حالياً ولا يمكن إصدار فواتير عليه."
                        );
                    }
                }

                $cycleCashBoxDeltas = [];
                $totalExpectedCashIncrementYer = 0.0;
                $invoicesCreated = [];

                foreach ($currencyGroups as $invoiceCurrency => $group) {
                    /** @var CustomerAccount $account */
                    $account = $lockedAccounts->get($invoiceCurrency);
                    $invoiceRateToBase = round($this->exchangeService->getBaseRate($invoiceCurrency), 4);

                    $subtotalOriginal = $group['subtotal_original'];
                    $discountTotalOriginal = $group['discount_total_original'];
                    $grandTotalOriginal = $group['grand_total_original'];

                    $subtotalBase = round($subtotalOriginal * $invoiceRateToBase, 2);
                    $discountTotalBase = round($discountTotalOriginal * $invoiceRateToBase, 2);
                    $grandTotalBase = round($grandTotalOriginal * $invoiceRateToBase, 2);

                    // Resolve payment configuration for this currency group
                    $groupPaymentSpec = $normalizedPaymentsMap[$invoiceCurrency] ?? null;
                    if ($groupPaymentSpec !== null) {
                        $rawPaidAmount = $groupPaymentSpec['paid_amount'];
                        $paidCurrencyCode = $groupPaymentSpec['paid_currency_code'];
                        $groupClientRate = $groupPaymentSpec['client_exchange_rate'];
                        $groupPaymentUuid = $groupPaymentSpec['payment_client_uuid'];
                        $groupFullSettlement = $groupPaymentSpec['is_full_settlement'];
                    } elseif (! $isSplit) {
                        $rawPaidAmount = $flatPaidAmount;
                        $paidCurrencyCode = $flatCurrencyCode ?? $invoiceCurrency;
                        $groupClientRate = $flatClientRate;
                        $groupPaymentUuid = ! empty($data['payment_client_uuid'])
                            ? strtolower(trim((string) $data['payment_client_uuid']))
                            : $this->derivePaymentUuid($clientUuid);
                        $groupFullSettlement = $flatIsFullSettlement;
                    } else {
                        $rawPaidAmount = 0.0;
                        $paidCurrencyCode = $invoiceCurrency;
                        $groupClientRate = null;
                        $groupPaymentUuid = null;
                        $groupFullSettlement = false;
                    }

                    $invoiceClientUuid = $isSplit
                        ? $this->deriveSplitInvoiceUuid($clientUuid, $invoiceCurrency)
                        : $clientUuid;

                    if ($groupPaymentUuid === null) {
                        $groupPaymentUuid = $this->derivePaymentUuid($invoiceClientUuid);
                    }

                    $paidAmountActual = round((float) $rawPaidAmount, 2);
                    $paidAmountBaseYer = 0.0;
                    $paidAmountAccount = 0.0;
                    $paidCurrencyRateToBase = round($this->exchangeService->getBaseRate($paidCurrencyCode), 4);

                    if ($paidAmountActual > 0.0) {
                        $paidAmountBaseYer = round($paidAmountActual * $paidCurrencyRateToBase, 2);

                        if ($groupFullSettlement && $paidCurrencyCode === 'YER' && $invoiceCurrency !== 'YER') {
                            $exactYerNeeded = round($grandTotalOriginal * $this->exchangeService->getRate($invoiceCurrency, 'YER'), 2);
                            $roundedYerNeeded = $this->exchangeService->roundYerCashHalfDown($exactYerNeeded);
                            if (abs($paidAmountActual - $roundedYerNeeded) > 0.01) {
                                throw DomainValidationException::withMessage(
                                    'paid_amount',
                                    'المبلغ المدفوع باليمني لا يطابق قيمة التسوية الكاملة بعد التدوير.'
                                );
                            }
                            $paidAmountAccount = $grandTotalOriginal;
                        } else {
                            $paidAmountAccount = $paidCurrencyCode === $invoiceCurrency
                                ? $paidAmountActual
                                : $this->exchangeService->convert($paidAmountActual, $paidCurrencyCode, $invoiceCurrency);

                            if (($paidAmountAccount - $grandTotalOriginal) > 0.009) {
                                throw DomainValidationException::withMessage(
                                    'paid_amount',
                                    'المبلغ المدفوع يتجاوز إجمالي الفاتورة. لتسجيل مبلغ إضافي يرجى إصدار سند قبض مستقل.'
                                );
                            }

                            if (abs($grandTotalOriginal - $paidAmountAccount) < 0.01) {
                                $paidAmountAccount = $grandTotalOriginal;
                            }
                        }
                    }

                    $remainingOriginal = round(max(0.0, $grandTotalOriginal - $paidAmountAccount), 2);
                    if ($remainingOriginal < 0.01) {
                        $remainingOriginal = 0.0;
                        $paidAmountAccount = $grandTotalOriginal;
                    }

                    $remainingCreditBase = $remainingOriginal <= 0.0
                        ? 0.0
                        : round($remainingOriginal * $invoiceRateToBase, 2);

                    $paymentType = $paidAmountAccount <= 0.0
                        ? 'credit'
                        : ($remainingOriginal < 0.01 ? 'cash' : 'partial');

                    $clientInvoiceNumber = null;
                    if ($isSplit) {
                        $byCurrencyNumbers = is_array($data['invoice_numbers_by_currency'] ?? null)
                            ? $data['invoice_numbers_by_currency']
                            : [];
                        $rawByCurr = $byCurrencyNumbers[$invoiceCurrency] ?? null;
                        $clientInvoiceNumber = is_string($rawByCurr) ? $rawByCurr : null;
                    } else {
                        $clientInvoiceNumber = isset($data['invoice_number']) && is_string($data['invoice_number'])
                            ? $data['invoice_number']
                            : null;
                    }

                    $resolvedInvoiceNumber = DocumentNumberService::resolveInvoiceNumber(
                        (int) $distributor->id,
                        $clientInvoiceNumber,
                        $now
                    );
                    $invoiceNumber = $resolvedInvoiceNumber['number'];
                    $invoiceOfflineReference = $resolvedInvoiceNumber['offline_reference'];

                    $invoice = Invoice::query()->create([
                        'client_uuid' => $invoiceClientUuid,
                        'checkout_group_uuid' => $checkoutGroupUuid,
                        'invoice_number' => $invoiceNumber,
                        'offline_reference' => $invoiceOfflineReference,
                        'distributor_id' => $distributor->id,
                        'customer_id' => $customer->id,
                        'customer_account_id' => $account->id,
                        'settlement_cycle_id' => $cycle->id,
                        'payment_type' => $paymentType,
                        'currency_code' => $invoiceCurrency,
                        'exchange_rate' => number_format($invoiceRateToBase, 4, '.', ''),
                        'subtotal_base' => number_format($subtotalBase, 2, '.', ''),
                        'discount_total_base' => number_format($discountTotalBase, 2, '.', ''),
                        'grand_total_original' => number_format($grandTotalOriginal, 2, '.', ''),
                        'grand_total_base' => number_format($grandTotalBase, 2, '.', ''),
                        'paid_amount_original' => number_format($paidAmountAccount, 2, '.', ''),
                        'paid_amount_base' => number_format($paidAmountBaseYer, 2, '.', ''),
                        'remaining_credit_base' => number_format($remainingCreditBase, 2, '.', ''),
                        'print_count' => 0,
                        'reprint_count' => 0,
                        'gps_lat' => isset($data['gps_lat']) && $data['gps_lat'] !== '' ? $data['gps_lat'] : null,
                        'gps_lng' => isset($data['gps_lng']) && $data['gps_lng'] !== '' ? $data['gps_lng'] : null,
                        'device_created_at' => $deviceCreatedAt,
                        'synced_at' => $now,
                    ]);

                    foreach ($group['lines'] as $line) {
                        /** @var Product $product */
                        $product = $line['product'];
                        /** @var VanStock $vanStock */
                        $vanStock = $line['van_stock'];
                        /** @var ClearanceDiscount|null $clearanceDiscount */
                        $clearanceDiscount = $line['clearance_discount'];
                        $distributorClearance = $line['distributor_clearance'];

                        $primaryUnitSnapshot = $line['cartons_qty'] > 0
                            ? $line['effective_carton_price']
                            : $line['effective_small_unit_price'];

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
                            'small_unit_price_snapshot' => number_format($line['effective_small_unit_price'], 2, '.', ''),
                            'is_clearance' => $line['is_clearance'],
                            'clearance_discount_id' => $clearanceDiscount?->id,
                            'distributor_clearance_id' => $distributorClearance?->id,
                            'discount_amount_base' => number_format($line['line_discount_original'], 2, '.', ''),
                            'line_total_base' => number_format($line['line_total_original'], 2, '.', ''),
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
                            $upc = max(1, (int) $line['units_per_carton']);
                            $maxBaseUnits = $distributorClearance->effectiveMaxBaseUnits($upc);
                            $nextUsedBaseUnits = $distributorClearance->effectiveUsedBaseUnits($upc) + (int) $line['base_units_qty'];
                            $nextUsedCartons = intdiv($nextUsedBaseUnits, $upc);
                            $updateAttrs = [
                                'used_base_units' => $nextUsedBaseUnits,
                                'used_cartons' => $nextUsedCartons,
                            ];
                            if ($maxBaseUnits > 0 && $nextUsedBaseUnits >= $maxBaseUnits) {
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

                    // Audit Exchange Rate Variance if client sent a stale/different exchange rate
                    $authoritativeAuditedRate = $paidAmountActual > 0.0
                        ? ($paidCurrencyCode === $invoiceCurrency
                            ? $invoiceRateToBase
                            : $this->exchangeService->resolveStoredExchangeRate($paidCurrencyCode, $invoiceCurrency))
                        : $invoiceRateToBase;

                    if ($groupClientRate !== null && abs($groupClientRate - $authoritativeAuditedRate) >= 0.0001) {
                        AuditLog::query()->create([
                            'user_id' => $distributor->id,
                            'action' => 'exchange_rate_mismatch',
                            'entity_type' => 'Invoice',
                            'entity_id' => $invoice->id,
                            'old_values' => [
                                'currency_code' => $paidCurrencyCode,
                                'client_exchange_rate' => number_format($groupClientRate, 4, '.', ''),
                            ],
                            'new_values' => [
                                'currency_code' => $paidCurrencyCode,
                                'server_exchange_rate' => number_format($authoritativeAuditedRate, 4, '.', ''),
                                'invoice_number' => $invoice->invoice_number,
                                'paid_amount_original' => number_format($paidAmountActual, 2, '.', ''),
                                'paid_amount_base' => number_format($paidAmountBaseYer, 2, '.', ''),
                            ],
                            'is_red_flag' => true,
                            'device_created_at' => $deviceCreatedAt,
                            'created_at' => $now,
                        ]);
                    }

                    // Customer Account Ledger Debit (in the account's exact currency!)
                    $accountBalance = round((float) $account->current_balance + $grandTotalOriginal, 2);

                    CustomerLedgerEntry::query()->create([
                        'customer_id' => $customer->id,
                        'customer_account_id' => $account->id,
                        'distributor_id' => $distributor->id,
                        'settlement_cycle_id' => $cycle->id,
                        'entry_type' => 'invoice',
                        'reference_id' => $invoice->id,
                        'currency_code' => $invoiceCurrency,
                        'exchange_rate' => '1.0000',
                        'amount_original' => number_format($grandTotalOriginal, 2, '.', ''),
                        'debit' => number_format($grandTotalOriginal, 2, '.', ''),
                        'credit' => '0.00',
                        'balance_after' => number_format($accountBalance, 2, '.', ''),
                        'note' => "فاتورة بيع #{$invoice->invoice_number}",
                        'device_created_at' => $deviceCreatedAt,
                        'created_at' => $now,
                    ]);

                    if ($paidAmountActual > 0.0) {
                        $clientPaymentReceiptNumber = $groupPaymentSpec['receipt_number']
                            ?? (! $isSplit && isset($data['payment_receipt_number']) && is_string($data['payment_receipt_number'])
                                ? $data['payment_receipt_number']
                                : null);
                        $resolvedPaymentNumber = DocumentNumberService::resolvePaymentNumber(
                            (int) $distributor->id,
                            $clientPaymentReceiptNumber,
                            $now
                        );
                        $receiptNumber = $resolvedPaymentNumber['number'];
                        $paymentNote = isset($data['note']) && trim((string) $data['note']) !== ''
                            ? trim((string) $data['note'])
                            : "تحصيل فوري على الفاتورة #{$invoice->invoice_number}";

                        $storedPaymentRate = $this->exchangeService->resolveStoredExchangeRate($paidCurrencyCode, $invoiceCurrency);

                        $payment = Payment::query()->create([
                            'client_uuid' => $groupPaymentUuid,
                            'receipt_number' => $receiptNumber,
                            'offline_reference' => $resolvedPaymentNumber['offline_reference'],
                            'distributor_id' => $distributor->id,
                            'customer_id' => $customer->id,
                            'customer_account_id' => $account->id,
                            'settlement_cycle_id' => $cycle->id,
                            'invoice_id' => $invoice->id,
                            'currency_code' => $paidCurrencyCode,
                            'paid_currency_code' => $paidCurrencyCode,
                            'paid_amount' => number_format($paidAmountActual, 2, '.', ''),
                            'exchange_rate' => number_format($storedPaymentRate, 4, '.', ''),
                            'amount_original' => number_format($paidAmountActual, 2, '.', ''),
                            'amount_base' => number_format($paidAmountBaseYer, 2, '.', ''),
                            'account_amount' => number_format($paidAmountAccount, 2, '.', ''),
                            'note' => $paymentNote,
                            'print_count' => 0,
                            'device_created_at' => $deviceCreatedAt,
                            'synced_at' => $now,
                        ]);

                        $totalExpectedCashIncrementYer = round($totalExpectedCashIncrementYer + $paidAmountBaseYer, 2);
                        $cycleCashBoxDeltas[$paidCurrencyCode] = round(($cycleCashBoxDeltas[$paidCurrencyCode] ?? 0.0) + $paidAmountActual, 2);

                        $accountBalance = round($accountBalance - $paidAmountAccount, 2);

                        CustomerLedgerEntry::query()->create([
                            'customer_id' => $customer->id,
                            'customer_account_id' => $account->id,
                            'distributor_id' => $distributor->id,
                            'settlement_cycle_id' => $cycle->id,
                            'entry_type' => 'payment',
                            'reference_id' => $payment->id,
                            'currency_code' => $invoiceCurrency,
                            'exchange_rate' => number_format($storedPaymentRate, 4, '.', ''),
                            'amount_original' => number_format($paidAmountActual, 2, '.', ''),
                            'debit' => '0.00',
                            'credit' => number_format($paidAmountAccount, 2, '.', ''),
                            'balance_after' => number_format($accountBalance, 2, '.', ''),
                            'note' => "سند قبض #{$payment->receipt_number} (فاتورة #{$invoice->invoice_number})",
                            'device_created_at' => $deviceCreatedAt,
                            'created_at' => $now,
                        ]);
                    }

                    $account->update([
                        'current_balance' => number_format($accountBalance, 2, '.', ''),
                    ]);

                    $invoicesCreated[] = $invoice;
                }

                // Update SettlementCycle expected_cash & physical CycleCashBoxes
                if ($totalExpectedCashIncrementYer > 0.0) {
                    $cycle->update([
                        'expected_cash' => number_format(
                            round((float) $cycle->expected_cash + $totalExpectedCashIncrementYer, 2),
                            2,
                            '.',
                            ''
                        ),
                    ]);
                }

                foreach ($cycleCashBoxDeltas as $boxCurrency => $deltaAmount) {
                    $box = CycleCashBox::query()
                        ->where('settlement_cycle_id', $cycle->id)
                        ->where('currency_code', $boxCurrency)
                        ->lockForUpdate()
                        ->first();

                    if ($box === null) {
                        CycleCashBox::query()->create([
                            'settlement_cycle_id' => $cycle->id,
                            'currency_code' => $boxCurrency,
                            'expected_amount' => number_format($deltaAmount, 2, '.', ''),
                            'delivered_amount' => '0.00',
                        ]);
                    } else {
                        $box->update([
                            'expected_amount' => number_format(
                                round((float) $box->expected_amount + $deltaAmount, 2),
                                2,
                                '.',
                                ''
                            ),
                        ]);
                    }
                }

                $this->exchangeService->syncCustomerTotalBaseBalance($customer);
                $customer->update([
                    'current_balance' => $customer->current_balance,
                    'last_transaction_at' => $now,
                ]);

                return $invoicesCreated;
            });
        } catch (UniqueConstraintViolationException $e) {
            $concurrentHit = $this->findExistingCheckout($distributor, $clientUuid);
            if ($concurrentHit !== null) {
                return $concurrentHit;
            }

            throw $e;
        }

        foreach ($createdInvoices as $createdInvoice) {
            $createdInvoice->load($this->defaultInvoiceRelations());
        }

        return [
            'invoice' => $createdInvoices[0],
            'invoices' => $createdInvoices,
            'is_split' => count($createdInvoices) > 1,
            'checkout_group_uuid' => count($createdInvoices) > 1 ? $clientUuid : null,
            'created' => true,
        ];
    }

    /**
     * Find previously synced single or split checkout invoices matching caller client_uuid.
     *
     * @return array{
     *     invoice: Invoice,
     *     invoices: list<Invoice>,
     *     is_split: bool,
     *     checkout_group_uuid: ?string,
     *     created: bool
     * }|null
     */
    private function findExistingCheckout(User $distributor, string $clientUuid): ?array
    {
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

            if ($existing->checkout_group_uuid !== null) {
                $siblings = Invoice::query()
                    ->where('checkout_group_uuid', $existing->checkout_group_uuid)
                    ->where('distributor_id', $distributor->id)
                    ->with($this->defaultInvoiceRelations())
                    ->orderBy('id')
                    ->get();

                if ($siblings->isNotEmpty()) {
                    $all = $siblings->values()->all();

                    return [
                        'invoice' => $all[0],
                        'invoices' => $all,
                        'is_split' => count($all) > 1,
                        'checkout_group_uuid' => $existing->checkout_group_uuid,
                        'created' => false,
                    ];
                }
            }

            return [
                'invoice' => $existing,
                'invoices' => [$existing],
                'is_split' => false,
                'checkout_group_uuid' => null,
                'created' => false,
            ];
        }

        $groupInvoices = Invoice::query()
            ->where('checkout_group_uuid', $clientUuid)
            ->with($this->defaultInvoiceRelations())
            ->orderBy('id')
            ->get();

        if ($groupInvoices->isNotEmpty()) {
            $first = $groupInvoices->first();
            if ((int) $first->distributor_id !== (int) $distributor->id) {
                throw DomainValidationException::withMessage(
                    'client_uuid',
                    'المعرف المحلي للفاتورة (client_uuid) مستخدم مسبقاً.'
                );
            }

            $all = $groupInvoices->values()->all();

            return [
                'invoice' => $all[0],
                'invoices' => $all,
                'is_split' => count($all) > 1,
                'checkout_group_uuid' => $clientUuid,
                'created' => false,
            ];
        }

        return null;
    }

    /**
     * Derive a deterministic RFC-4122 UUID for a split currency invoice in a multi-currency checkout batch.
     */
    private function deriveSplitInvoiceUuid(string $groupClientUuid, string $currencyCode): string
    {
        $hash = hash('sha256', 'jawas-split-invoice:'.strtolower(trim($groupClientUuid)).':'.strtoupper(trim($currencyCode)));
        $bytes = hex2bin(substr($hash, 0, 32));
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x50);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);
        $hex = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12)
        );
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
    public static function generateNextInvoiceNumber(CarbonInterface $date, ?int $distributorId = null): string
    {
        if ($distributorId !== null && $distributorId > 0) {
            $prefix = DocumentNumberService::buildPrefix(DocumentNumberService::PREFIX_INVOICE, $distributorId, $date);

            return DocumentNumberService::generateNextForPrefix(Invoice::class, 'invoice_number', $prefix, 3);
        }

        $prefix = 'INV-'.$date->format('Ymd').'-';

        return DocumentNumberService::generateNextForPrefix(Invoice::class, 'invoice_number', $prefix, 4);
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
            'customer:id,client_uuid,name,phone,region_id,address,current_balance',
            'customerAccount:id,customer_id,currency_code,opening_balance,current_balance,is_active',
            'items.product:id,sku,major_unit_name,name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,small_unit_price,carton_price,currency_code',
            'payments.customerAccount:id,customer_id,currency_code,current_balance',
            'payments.currency:code,name_ar,symbol,is_base,exchange_rate',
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
