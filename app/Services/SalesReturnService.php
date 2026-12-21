<?php

namespace App\Services;

use App\Exceptions\DomainValidationException;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CustomerLedgerEntry;
use App\Models\CycleCashBox;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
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

class SalesReturnService
{
    public function __construct(public CurrencyExchangeService $exchangeService) {}

    /**
     * List sales returns belonging to the authenticated distributor, newest first.
     *
     * @param  array{customer_id?: mixed, invoice_id?: mixed, cycle_id?: mixed, settlement_cycle_id?: mixed, settlement_type?: mixed, current_cycle_only?: mixed}  $filters
     * @return Collection<int, SalesReturn>
     */
    public function listDistributorReturns(User $distributor, array $filters = []): Collection
    {
        $query = SalesReturn::query()
            ->where('distributor_id', $distributor->id)
            ->with($this->defaultRelations());

        if (isset($filters['customer_id']) && $filters['customer_id'] !== '') {
            $query->where('customer_id', (int) $filters['customer_id']);
        }

        if (isset($filters['invoice_id']) && $filters['invoice_id'] !== '') {
            $query->where('invoice_id', (int) $filters['invoice_id']);
        }

        $cycleIdFilter = $filters['cycle_id'] ?? $filters['settlement_cycle_id'] ?? null;
        if ($cycleIdFilter !== null && $cycleIdFilter !== '') {
            $query->where('cycle_id', (int) $cycleIdFilter);
        } elseif (isset($filters['current_cycle_only']) && filter_var($filters['current_cycle_only'], FILTER_VALIDATE_BOOLEAN)) {
            $openCycleId = SettlementCycle::query()
                ->where('distributor_id', $distributor->id)
                ->where('status', 'open')
                ->latest('opened_at')
                ->value('id');

            if ($openCycleId !== null) {
                $query->where('cycle_id', $openCycleId);
            } else {
                return new Collection;
            }
        }

        if (isset($filters['settlement_type']) && in_array(strtolower((string) $filters['settlement_type']), ['credit', 'cash'], true)) {
            $query->where('settlement_type', strtolower((string) $filters['settlement_type']));
        }

        return $query
            ->orderByDesc('returned_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Retrieve a single sales return belonging to the authenticated distributor.
     */
    public function getDistributorReturn(User $distributor, SalesReturn $salesReturn): SalesReturn
    {
        if ((int) $salesReturn->distributor_id !== (int) $distributor->id) {
            throw new AccessDeniedHttpException('غير مصرح لك بعرض هذا المرتجع.');
        }

        return $salesReturn->load($this->defaultRelations());
    }

    /**
     * Fetch a customer's returnable invoices (including older closed-cycle invoices) with locked pricing and remaining quantities.
     *
     * @return list<array<string, mixed>>
     */
    public function listReturnableInvoicesForCustomer(User $distributor, Customer $customer, int $limit = 50): array
    {
        return $this->paginateReturnableInvoicesForCustomer($distributor, $customer, [
            'per_page' => max(1, min(100, $limit)),
            'page' => 1,
            'limit_cap' => 100,
        ])['items'];
    }

    /**
     * Search, filter, and paginate a customer's returnable invoices for the Distributor PWA picker.
     *
     * @param  array{q?: mixed, only_returnable?: mixed, currency?: mixed, days?: mixed, page?: mixed, per_page?: mixed, limit?: mixed, limit_cap?: int}  $filters
     * @return array{items: list<array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, has_more: bool}}
     */
    public function paginateReturnableInvoicesForCustomer(User $distributor, Customer $customer, array $filters = []): array
    {
        $hasRouteAccess = Customer::query()
            ->forDistributorRoute($distributor)
            ->whereKey($customer->id)
            ->exists();

        if (! $hasRouteAccess) {
            throw new AccessDeniedHttpException('هذه البقالة خارج خط السير المخصص لك.');
        }

        $maxPerPage = isset($filters['limit_cap']) ? max(1, (int) $filters['limit_cap']) : 50;
        $rawPerPage = $filters['per_page'] ?? $filters['limit'] ?? 25;
        $perPage = max(1, min($maxPerPage, is_numeric($rawPerPage) ? (int) $rawPerPage : 25));
        $page = max(1, is_numeric($filters['page'] ?? null) ? (int) $filters['page'] : 1);

        $query = Invoice::query()
            ->where('customer_id', $customer->id);

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $escapedSearch = addcslashes($search, '%_\\');
            $like = '%'.$escapedSearch.'%';
            $numericCandidate = str_replace([',', ' '], '', $search);
            $isNumericSearch = is_numeric($numericCandidate);
            $numericValue = $isNumericSearch ? round((float) $numericCandidate, 2) : null;

            $query->where(function ($sub) use ($like, $numericValue): void {
                $sub->where('invoice_number', 'like', $like)
                    ->orWhere('offline_reference', 'like', $like)
                    ->orWhere('client_uuid', 'like', $like)
                    ->orWhereHas('items.product', static function ($productQuery) use ($like): void {
                        $productQuery->where('name', 'like', $like);
                    });

                if ($numericValue !== null) {
                    $sub->orWhere('grand_total_original', $numericValue)
                        ->orWhere('grand_total_base', $numericValue);
                }
            });
        }

        $currency = strtoupper(trim((string) ($filters['currency'] ?? '')));
        if ($currency !== '' && strlen($currency) === 3 && ctype_alpha($currency)) {
            $query->where('currency_code', $currency);
        }

        $rawDays = $filters['days'] ?? null;
        if ($rawDays !== null && $rawDays !== '' && is_numeric($rawDays) && (int) $rawDays > 0) {
            $days = min(3650, (int) $rawDays);
            $cutoff = now('Asia/Aden')->subDays($days)->startOfDay();
            $query->where(static function ($dateQuery) use ($cutoff): void {
                $dateQuery->where('device_created_at', '>=', $cutoff)
                    ->orWhere(static function ($fallbackQuery) use ($cutoff): void {
                        $fallbackQuery->whereNull('device_created_at')
                            ->where('created_at', '>=', $cutoff);
                    });
            });
        }

        $onlyReturnable = filter_var($filters['only_returnable'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($onlyReturnable) {
            $query->whereExists(static function ($sub): void {
                $sub->selectRaw('1')
                    ->from('invoice_items as ii')
                    ->leftJoin('products as p', 'p.id', '=', 'ii.product_id')
                    ->whereColumn('ii.invoice_id', 'invoices.id')
                    ->whereRaw(
                        '(CASE WHEN COALESCE(ii.base_units_deducted, 0) > 0 THEN ii.base_units_deducted '
                        .'ELSE (COALESCE(ii.cartons_qty, 0) * (CASE WHEN COALESCE(p.units_per_carton, 1) > 1 THEN p.units_per_carton ELSE 1 END) + COALESCE(ii.small_units_qty, 0)) END) '
                        .'> COALESCE((SELECT SUM(sri.total_base_units) FROM sales_return_items as sri WHERE sri.invoice_item_id = ii.id), 0)'
                    );
            });
        }

        $paginator = $query
            ->with([
                'customer:id,name,phone,region_id',
                'distributor:id,name',
                'items.product:id,name,sku,major_unit_name,large_unit_name,small_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code',
                'items.returnItems:id,invoice_item_id,total_base_units,line_total',
            ])
            ->orderByDesc('device_created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);

        $items = collect($paginator->items())->map(function (Invoice $invoice): array {
            $invoiceCurrency = strtoupper(trim((string) ($invoice->currency_code ?: 'SAR')));
            $itemsPayload = [];
            $hasReturnable = false;

            foreach ($invoice->items as $invoiceItem) {
                $product = $invoiceItem->product;
                $pricing = self::extractEffectiveItemPricing($invoiceItem, $product);
                $returnedBase = (int) $invoiceItem->returnItems->sum('total_base_units');
                $remainingBase = max(0, $pricing['sold_base_units'] - $returnedBase);
                $upc = $pricing['units_per_carton'];

                if ($remainingBase > 0) {
                    $hasReturnable = true;
                }

                $majorUnit = $product !== null ? $product->majorUnitName() : 'كرتون';
                $smallUnit = ($product !== null && trim((string) $product->small_unit_name) !== '')
                    ? trim((string) $product->small_unit_name)
                    : 'باكت';

                $itemsPayload[] = [
                    'id' => (int) $invoiceItem->id,
                    'invoice_item_id' => (int) $invoiceItem->id,
                    'invoice_id' => (int) $invoice->id,
                    'product_id' => (int) $invoiceItem->product_id,
                    'product_name' => $product !== null ? $product->name : "صنف #{$invoiceItem->product_id}",
                    'sku' => $product?->sku,
                    'major_unit_name' => $majorUnit,
                    'small_unit_name' => $smallUnit,
                    'units_per_carton' => $upc,
                    'is_carton_only' => $pricing['is_carton_only'],
                    'currency_code' => $pricing['currency_code'] ?: $invoiceCurrency,
                    'cartons_qty' => (int) $invoiceItem->cartons_qty,
                    'small_units_qty' => (int) $invoiceItem->small_units_qty,
                    'sold_base_units' => $pricing['sold_base_units'],
                    'returned_base_units' => $returnedBase,
                    'remaining_returnable_base_units' => $remainingBase,
                    'remaining_cartons_part' => intdiv($remainingBase, $upc),
                    'remaining_units_part' => $upc === 1 ? 0 : ($remainingBase % $upc),
                    'effective_carton_price' => number_format($pricing['effective_carton_price'], 2, '.', ''),
                    'effective_small_unit_price' => number_format($pricing['effective_small_unit_price'], 2, '.', ''),
                    'is_clearance' => (bool) $invoiceItem->is_clearance,
                    'line_total' => number_format($pricing['net_line_total'], 2, '.', ''),
                    'is_fully_returned' => $remainingBase <= 0,
                ];
            }

            return [
                'id' => (int) $invoice->id,
                'invoice_number' => (string) $invoice->invoice_number,
                'offline_reference' => $invoice->offline_reference !== null ? (string) $invoice->offline_reference : null,
                'customer_id' => (int) $invoice->customer_id,
                'customer_name' => $invoice->customer?->name,
                'distributor_id' => (int) $invoice->distributor_id,
                'distributor_name' => $invoice->distributor?->name,
                'settlement_cycle_id' => (int) $invoice->settlement_cycle_id,
                'currency_code' => $invoiceCurrency,
                'payment_type' => (string) $invoice->payment_type,
                'grand_total_original' => number_format((float) $invoice->grand_total_original, 2, '.', ''),
                'paid_amount_original' => number_format((float) $invoice->paid_amount_original, 2, '.', ''),
                'device_created_at' => $invoice->device_created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
                'has_returnable_items' => $hasReturnable,
                'items' => $itemsPayload,
            ];
        })->values()->all();

        $currentPage = $paginator->currentPage();
        $lastPage = max(1, $paginator->lastPage());

        return [
            'items' => $items,
            'meta' => [
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'has_more' => $currentPage < $lastPage,
            ],
        ];
    }

    /**
     * Create an invoice-linked sales return idempotently and return the SalesReturn model directly.
     *
     * @param  array<string, mixed>  $payload
     */
    public function createReturn(User $distributor, array $payload): SalesReturn
    {
        return $this->createOrGet($distributor, $payload)['return'];
    }

    /**
     * Idempotently create an invoice-linked sales return inside an atomic transaction with row locks.
     *
     * @param  array<string, mixed>  $payload
     * @return array{return: SalesReturn, created: bool}
     */
    public function createOrGet(User $distributor, array $payload): array
    {
        $clientUuid = strtolower(trim((string) ($payload['client_uuid'] ?? '')));
        if ($clientUuid === '') {
            throw DomainValidationException::withMessage('client_uuid', 'المعرف المحلي للمرتجع (client_uuid) مطلوب.');
        }

        $existing = $this->findByClientUuid($distributor, $clientUuid);
        if ($existing !== null) {
            return $existing;
        }

        $settlementType = strtolower(trim((string) ($payload['settlement_type'] ?? '')));
        if (! in_array($settlementType, ['credit', 'cash'], true)) {
            throw DomainValidationException::withMessage(
                'settlement_type',
                'طريقة التسوية يجب أن تكون credit (خصم من المديونية) أو cash (رد نقدي).'
            );
        }

        $invoiceId = (int) ($payload['invoice_id'] ?? 0);
        if ($invoiceId <= 0) {
            throw DomainValidationException::withMessage('invoice_id', 'تحديد الفاتورة الأصلية مطلوب.');
        }

        $rawItems = $payload['items'] ?? null;
        if (! is_array($rawItems) || $rawItems === []) {
            throw DomainValidationException::withMessage('items', 'يجب تحديد صنف واحد على الأقل للإرجاع.');
        }

        $normalizedItems = [];
        $seenInvoiceItemIds = [];
        foreach (array_values($rawItems) as $idx => $item) {
            if (! is_array($item)) {
                throw DomainValidationException::withMessage("items.{$idx}", 'بيانات بند المرتجع غير صالحة.');
            }

            $invoiceItemId = (int) ($item['invoice_item_id'] ?? 0);
            if ($invoiceItemId <= 0) {
                throw DomainValidationException::withMessage("items.{$idx}.invoice_item_id", 'معرف بند الفاتورة غير صالح.');
            }

            if (isset($seenInvoiceItemIds[$invoiceItemId])) {
                throw DomainValidationException::withMessage(
                    "items.{$idx}.invoice_item_id",
                    'لا يمكن تكرار نفس بند الفاتورة أكثر من مرة داخل نفس المرتجع.'
                );
            }
            $seenInvoiceItemIds[$invoiceItemId] = true;

            $cartonsQty = (int) ($item['cartons_qty'] ?? 0);
            $smallUnitsQty = (int) ($item['small_units_qty'] ?? 0);
            if ($cartonsQty < 0 || $smallUnitsQty < 0 || ($cartonsQty + $smallUnitsQty) <= 0) {
                throw DomainValidationException::withMessage(
                    "items.{$idx}",
                    'يجب أن تكون الكمية المرتجعة (كراتين أو وحدات صغرى) أكبر من صفر.'
                );
            }

            if ($cartonsQty > 1000000 || $smallUnitsQty > 1000000) {
                throw DomainValidationException::withMessage(
                    "items.{$idx}",
                    'الكمية المرتجعة تتجاوز الحد الأقصى المسموح به.'
                );
            }

            $normalizedItems[] = [
                'original_index' => $idx,
                'invoice_item_id' => $invoiceItemId,
                'cartons_qty' => $cartonsQty,
                'small_units_qty' => $smallUnitsQty,
            ];
        }

        $now = now('Asia/Aden');
        $returnedAtRaw = $payload['returned_at'] ?? $payload['device_created_at'] ?? null;
        $returnedAt = $returnedAtRaw !== null && trim((string) $returnedAtRaw) !== ''
            ? Carbon::parse((string) $returnedAtRaw)->setTimezone('Asia/Aden')
            : $now;
        $notes = isset($payload['notes']) && trim((string) $payload['notes']) !== ''
            ? trim((string) $payload['notes'])
            : (isset($payload['note']) && trim((string) $payload['note']) !== '' ? trim((string) $payload['note']) : null);

        $clientReturnNumber = isset($payload['return_number']) && is_string($payload['return_number'])
            ? $payload['return_number']
            : null;

        try {
            /** @var SalesReturn $createdReturn */
            $createdReturn = DB::transaction(function () use (
                $distributor,
                $clientUuid,
                $invoiceId,
                $settlementType,
                $normalizedItems,
                $notes,
                $returnedAt,
                $now,
                $clientReturnNumber
            ): SalesReturn {
                // Re-check idempotency inside transaction
                $txExisting = SalesReturn::query()
                    ->where('client_uuid', $clientUuid)
                    ->lockForUpdate()
                    ->first();
                if ($txExisting !== null) {
                    if ((int) $txExisting->distributor_id !== (int) $distributor->id) {
                        throw new AccessDeniedHttpException('المعرف المحلي للمرتجع مستخدم من قبل موزع آخر.');
                    }

                    return $txExisting;
                }

                /** @var SettlementCycle|null $activeCycle */
                $activeCycle = SettlementCycle::query()
                    ->where('distributor_id', $distributor->id)
                    ->where('status', 'open')
                    ->latest('opened_at')
                    ->lockForUpdate()
                    ->first();

                if ($activeCycle === null) {
                    throw DomainValidationException::withMessage(
                        'cycle_id',
                        'لا توجد دورة تصفية مفتوحة حالياً لتسجيل مرتجع مبيعات.'
                    );
                }

                /** @var Invoice|null $invoice */
                $invoice = Invoice::query()
                    ->whereKey($invoiceId)
                    ->lockForUpdate()
                    ->first();

                if ($invoice === null) {
                    throw DomainValidationException::withMessage('invoice_id', 'الفاتورة الأصلية غير موجودة.');
                }

                $rawStatus = $invoice->getAttribute('status');
                if (is_string($rawStatus) && in_array(strtolower($rawStatus), ['cancelled', 'void', 'voided'], true)) {
                    throw DomainValidationException::withMessage('invoice_id', 'لا يمكن إنشاء مرتجع لفاتورة ملغاة.');
                }

                /** @var Customer|null $customer */
                $customer = Customer::query()
                    ->whereKey($invoice->customer_id)
                    ->lockForUpdate()
                    ->first();

                if ($customer === null) {
                    throw DomainValidationException::withMessage('customer_id', 'البقالة المرتبطة بالفاتورة غير موجودة.');
                }

                $isSameDistributor = (int) $invoice->distributor_id === (int) $distributor->id;
                $isInDistributorRoute = Customer::query()
                    ->forDistributorRoute($distributor)
                    ->whereKey($customer->id)
                    ->exists();

                if (! $isSameDistributor && ! $isInDistributorRoute) {
                    throw new AccessDeniedHttpException('غير مصرح لك بإرجاع أصناف من هذه الفاتورة.');
                }

                // Lock InvoiceItems in deterministic ID order
                $sortedItems = $normalizedItems;
                usort($sortedItems, static fn (array $a, array $b): int => $a['invoice_item_id'] <=> $b['invoice_item_id']);
                $requestedItemIds = array_column($sortedItems, 'invoice_item_id');

                $invoiceItemsById = InvoiceItem::query()
                    ->with('product')
                    ->whereIn('id', $requestedItemIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $invoiceCurrency = strtoupper(trim((string) ($invoice->currency_code ?: 'SAR')));
                $preparedLines = [];
                $totalsByCurrency = [];
                $totalAmountBaseYer = 0.0;

                foreach ($sortedItems as $entry) {
                    $origIdx = $entry['original_index'];
                    $invoiceItemId = $entry['invoice_item_id'];
                    $cartonsQty = $entry['cartons_qty'];
                    $smallUnitsQty = $entry['small_units_qty'];

                    /** @var InvoiceItem|null $invoiceItem */
                    $invoiceItem = $invoiceItemsById->get($invoiceItemId);
                    if ($invoiceItem === null || (int) $invoiceItem->invoice_id !== (int) $invoice->id) {
                        throw DomainValidationException::withMessage(
                            "items.{$origIdx}.invoice_item_id",
                            'بند الفاتورة المحدد غير تابع للفاتورة الأصلية.'
                        );
                    }

                    /** @var Product|null $product */
                    $product = $invoiceItem->product;
                    if ($product === null) {
                        throw DomainValidationException::withMessage(
                            "items.{$origIdx}.invoice_item_id",
                            'الصنف المرتبط ببند الفاتورة غير موجود.'
                        );
                    }

                    if ($product->isCartonOnly() && $smallUnitsQty > 0) {
                        throw DomainValidationException::withMessage(
                            "items.{$origIdx}.small_units_qty",
                            "المنتج ({$product->name}) يُباع بالوحدة الكبرى ({$product->majorUnitName()}) فقط ولا يقبل إرجاع وحدات صغرى."
                        );
                    }

                    $pricing = self::extractEffectiveItemPricing($invoiceItem, $product, $invoiceCurrency);
                    $upc = $pricing['units_per_carton'];
                    $soldBase = $pricing['sold_base_units'];
                    $requestedBase = ($cartonsQty * $upc) + $smallUnitsQty;

                    if ($requestedBase < 1) {
                        throw DomainValidationException::withMessage(
                            "items.{$origIdx}",
                            'يجب أن تكون الكمية المرتجعة وحدة واحدة على الأقل.'
                        );
                    }

                    $priorAgg = SalesReturnItem::query()
                        ->where('invoice_item_id', $invoiceItem->id)
                        ->selectRaw('COALESCE(SUM(total_base_units), 0) as returned_base, COALESCE(SUM(line_total), 0) as returned_amount')
                        ->lockForUpdate()
                        ->first();

                    $alreadyReturnedBase = (int) ($priorAgg?->returned_base ?? 0);
                    $alreadyReturnedAmount = round((float) ($priorAgg?->returned_amount ?? 0.0), 2);
                    $remainingReturnableBase = max(0, $soldBase - $alreadyReturnedBase);

                    if ($requestedBase > $remainingReturnableBase) {
                        $remainingFormatted = $product->formatStock($remainingReturnableBase);

                        throw DomainValidationException::withMessage(
                            "items.{$origIdx}",
                            "الكمية المرتجعة للصنف ({$product->name}) تتجاوز المتبقي القابل للإرجاع ({$remainingFormatted})."
                        );
                    }

                    // Server-authoritative locked net sold pricing (zero rounding drift on 100% completion)
                    $effectiveCartonPrice = $pricing['effective_carton_price'];
                    $effectiveSmallUnitPrice = $pricing['effective_small_unit_price'];
                    $maxRefundableRemaining = max(0.0, round($pricing['net_line_total'] - $alreadyReturnedAmount, 2));

                    if ($alreadyReturnedBase + $requestedBase === $soldBase) {
                        $lineTotal = $maxRefundableRemaining;
                    } else {
                        $lineTotal = round(($cartonsQty * $effectiveCartonPrice) + ($smallUnitsQty * $effectiveSmallUnitPrice), 2);
                        if ($lineTotal > $maxRefundableRemaining) {
                            $lineTotal = $maxRefundableRemaining;
                        }
                    }

                    $itemCurrency = $pricing['currency_code'] ?: $invoiceCurrency;
                    $totalsByCurrency[$itemCurrency] = round(($totalsByCurrency[$itemCurrency] ?? 0.0) + $lineTotal, 2);

                    $preparedLines[$origIdx] = [
                        'invoice_item' => $invoiceItem,
                        'product' => $product,
                        'currency_code' => $itemCurrency,
                        'cartons_qty' => $cartonsQty,
                        'small_units_qty' => $smallUnitsQty,
                        'units_per_carton' => $upc,
                        'total_base_units' => $requestedBase,
                        'effective_carton_price' => $effectiveCartonPrice,
                        'effective_small_unit_price' => $effectiveSmallUnitPrice,
                        'line_total' => $lineTotal,
                    ];
                }

                ksort($preparedLines);

                // Compute base YER total across currency buckets
                $currencyRatesToBase = [];
                foreach ($totalsByCurrency as $currCode => $currTotal) {
                    $rateToBase = $this->exchangeService->getBaseRate($currCode);
                    $currencyRatesToBase[$currCode] = $rateToBase;
                    $totalAmountBaseYer = round($totalAmountBaseYer + round($currTotal * $rateToBase, 2), 2);
                }

                $returnCurrency = count($totalsByCurrency) === 1
                    ? (string) array_key_first($totalsByCurrency)
                    : $invoiceCurrency;
                $returnTotalAmount = isset($totalsByCurrency[$returnCurrency]) && count($totalsByCurrency) === 1
                    ? (float) $totalsByCurrency[$returnCurrency]
                    : round(array_sum($totalsByCurrency), 2);

                $resolvedReturnNumber = DocumentNumberService::resolveReturnNumber(
                    (int) $distributor->id,
                    $clientReturnNumber,
                    $now
                );
                $returnNumber = $resolvedReturnNumber['number'];

                $salesReturn = SalesReturn::query()->create([
                    'client_uuid' => $clientUuid,
                    'return_number' => $returnNumber,
                    'offline_reference' => $resolvedReturnNumber['offline_reference'],
                    'invoice_id' => $invoice->id,
                    'cycle_id' => $activeCycle->id,
                    'distributor_id' => $distributor->id,
                    'customer_id' => $customer->id,
                    'settlement_type' => $settlementType,
                    'currency_code' => $returnCurrency,
                    'total_amount' => number_format($returnTotalAmount, 2, '.', ''),
                    'total_amount_base' => number_format($totalAmountBaseYer, 2, '.', ''),
                    'notes' => $notes,
                    'returned_at' => $returnedAt,
                ]);

                // Create items and restore salable van stock (sorted deterministically by product_id for lock safety)
                $stockLines = array_values($preparedLines);
                usort($stockLines, static fn (array $a, array $b): int => (int) $a['product']->id <=> (int) $b['product']->id);

                foreach ($stockLines as $line) {
                    /** @var InvoiceItem $invoiceItem */
                    $invoiceItem = $line['invoice_item'];
                    /** @var Product $product */
                    $product = $line['product'];

                    SalesReturnItem::query()->create([
                        'sales_return_id' => $salesReturn->id,
                        'invoice_item_id' => $invoiceItem->id,
                        'product_id' => $product->id,
                        'currency_code' => $line['currency_code'],
                        'cartons_qty' => $line['cartons_qty'],
                        'small_units_qty' => $line['small_units_qty'],
                        'units_per_carton_snapshot' => $line['units_per_carton'],
                        'total_base_units' => $line['total_base_units'],
                        'effective_carton_price' => number_format($line['effective_carton_price'], 2, '.', ''),
                        'effective_small_unit_price' => number_format($line['effective_small_unit_price'], 2, '.', ''),
                        'line_total' => number_format($line['line_total'], 2, '.', ''),
                    ]);

                    /** @var VanStock|null $vanStock */
                    $vanStock = VanStock::query()
                        ->where('distributor_id', $distributor->id)
                        ->where('product_id', $product->id)
                        ->lockForUpdate()
                        ->first();

                    if ($vanStock !== null) {
                        $newVanBalance = (int) $vanStock->quantity_base_units + $line['total_base_units'];
                        $vanStock->update([
                            'quantity_base_units' => $newVanBalance,
                            'updated_at' => $now,
                        ]);
                    } else {
                        $newVanBalance = $line['total_base_units'];
                        VanStock::query()->create([
                            'distributor_id' => $distributor->id,
                            'product_id' => $product->id,
                            'quantity_base_units' => $newVanBalance,
                            'updated_at' => $now,
                        ]);
                    }

                    StockMovement::query()->create([
                        'distributor_id' => $distributor->id,
                        'product_id' => $product->id,
                        'settlement_cycle_id' => $activeCycle->id,
                        'movement_type' => 'return_in',
                        'reference_type' => 'sales_return',
                        'reference_id' => $salesReturn->id,
                        'quantity_change' => $line['total_base_units'],
                        'balance_after' => $newVanBalance,
                        'device_created_at' => $returnedAt,
                        'created_at' => $now,
                    ]);
                }

                // Financial settlement per currency
                if ($settlementType === 'credit') {
                    foreach ($totalsByCurrency as $currCode => $currTotal) {
                        if ($currTotal <= 0.0) {
                            continue;
                        }

                        /** @var CustomerAccount|null $account */
                        $account = CustomerAccount::query()
                            ->where('customer_id', $customer->id)
                            ->where('currency_code', $currCode)
                            ->lockForUpdate()
                            ->first();

                        if ($account === null) {
                            $account = $customer->openCurrencyAccount($currCode, 0.0);
                            $account = CustomerAccount::query()
                                ->whereKey($account->id)
                                ->lockForUpdate()
                                ->firstOrFail();
                        }

                        $nextAccountBalance = round((float) $account->current_balance - $currTotal, 2);
                        $account->update([
                            'current_balance' => number_format($nextAccountBalance, 2, '.', ''),
                        ]);

                        CustomerLedgerEntry::query()->create([
                            'customer_id' => $customer->id,
                            'customer_account_id' => $account->id,
                            'distributor_id' => $distributor->id,
                            'settlement_cycle_id' => $activeCycle->id,
                            'entry_type' => 'return',
                            'reference_id' => $salesReturn->id,
                            'currency_code' => $currCode,
                            'exchange_rate' => '1.0000',
                            'amount_original' => number_format($currTotal, 2, '.', ''),
                            'debit' => '0.00',
                            'credit' => number_format($currTotal, 2, '.', ''),
                            'balance_after' => number_format($nextAccountBalance, 2, '.', ''),
                            'note' => "مرتجع مبيعات #{$salesReturn->return_number} (فاتورة #{$invoice->invoice_number})",
                            'device_created_at' => $returnedAt,
                            'created_at' => $now,
                        ]);
                    }

                    $this->exchangeService->syncCustomerTotalBaseBalance($customer);
                    $customer->update([
                        'current_balance' => $customer->current_balance,
                        'last_transaction_at' => $now,
                    ]);
                } else {
                    // settlement_type === 'cash': refund cash ONLY when the current open cycle has sufficient cash for that exact currency
                    $lockedBoxes = [];
                    foreach ($totalsByCurrency as $currCode => $currTotal) {
                        if ($currTotal <= 0.0) {
                            continue;
                        }

                        /** @var CycleCashBox|null $box */
                        $box = CycleCashBox::query()
                            ->where('settlement_cycle_id', $activeCycle->id)
                            ->where('currency_code', $currCode)
                            ->lockForUpdate()
                            ->first();

                        $availableCash = $box !== null ? round((float) $box->expected_amount, 2) : 0.0;
                        $availableCents = (int) round($availableCash * 100);
                        $returnCents = (int) round($currTotal * 100);

                        if ($availableCents < $returnCents) {
                            $currencySym = $this->exchangeService->currencySymbol($currCode);
                            $formattedAvailable = number_format(max(0.0, $availableCash), 2)." {$currencySym}";

                            throw DomainValidationException::withMessage(
                                'settlement_type',
                                "لا يوجد رصيد نقدي كافٍ في صندوقك لهذه العملة (المتاح: {$formattedAvailable}). يرجى اختيار تسجيل المرتجع في حساب البقالة."
                            );
                        }

                        $lockedBoxes[$currCode] = $box;
                    }

                    foreach ($totalsByCurrency as $currCode => $currTotal) {
                        if ($currTotal <= 0.0 || ! isset($lockedBoxes[$currCode])) {
                            continue;
                        }

                        /** @var CycleCashBox $box */
                        $box = $lockedBoxes[$currCode];
                        $nextBoxAmount = round((float) $box->expected_amount - $currTotal, 2);
                        $box->update([
                            'expected_amount' => number_format($nextBoxAmount, 2, '.', ''),
                        ]);
                    }

                    if ($totalAmountBaseYer > 0.0) {
                        $nextCycleExpected = round((float) $activeCycle->expected_cash - $totalAmountBaseYer, 2);
                        $activeCycle->update([
                            'expected_cash' => number_format($nextCycleExpected, 2, '.', ''),
                        ]);
                    }
                }

                $settlementLabel = $settlementType === 'credit' ? 'خصم من المديونية' : 'رد نقدي';
                $currencySym = $this->exchangeService->currencySymbol($returnCurrency);

                AuditLog::query()->create([
                    'user_id' => $distributor->id,
                    'action' => 'sales_return_created',
                    'entity_type' => 'SalesReturn',
                    'entity_id' => $salesReturn->id,
                    'old_values' => null,
                    'new_values' => [
                        'return_number' => $salesReturn->return_number,
                        'invoice_id' => $invoice->id,
                        'invoice_number' => $invoice->invoice_number,
                        'cycle_id' => $activeCycle->id,
                        'customer_id' => $customer->id,
                        'customer_name' => $customer->name,
                        'settlement_type' => $settlementType,
                        'currency_code' => $returnCurrency,
                        'total_amount' => $returnTotalAmount,
                        'totals_by_currency' => $totalsByCurrency,
                        'summary' => "مرتجع مبيعات #{$salesReturn->return_number} (فاتورة #{$invoice->invoice_number}) — ".number_format($returnTotalAmount, 2)." {$currencySym} ({$settlementLabel})",
                    ],
                    'is_red_flag' => false,
                    'device_created_at' => $returnedAt,
                    'created_at' => $now,
                ]);

                return $salesReturn;
            });
        } catch (UniqueConstraintViolationException $e) {
            $concurrentHit = $this->findByClientUuid($distributor, $clientUuid);
            if ($concurrentHit !== null) {
                return $concurrentHit;
            }

            throw $e;
        }

        return [
            'return' => $createdReturn->load($this->defaultRelations()),
            'created' => (bool) $createdReturn->wasRecentlyCreated,
        ];
    }

    /**
     * Extract locked net sold carton & small-unit prices from an original InvoiceItem.
     *
     * @return array{
     *     currency_code: string,
     *     units_per_carton: int,
     *     is_carton_only: bool,
     *     sold_base_units: int,
     *     net_line_total: float,
     *     effective_carton_price: float,
     *     effective_small_unit_price: float
     * }
     */
    public static function extractEffectiveItemPricing(InvoiceItem $invoiceItem, ?Product $product = null, string $fallbackCurrency = 'SAR'): array
    {
        $prod = $product ?? ($invoiceItem->relationLoaded('product') ? $invoiceItem->product : null);
        $isCartonOnly = $prod !== null ? $prod->isCartonOnly() : ((int) ($prod?->units_per_carton ?? 1) === 1);
        $upc = max(1, (int) ($prod?->units_per_carton ?? 1));

        $soldCartons = (int) $invoiceItem->cartons_qty;
        $soldSmalls = (int) $invoiceItem->small_units_qty;
        $soldBase = (int) $invoiceItem->base_units_deducted > 0
            ? (int) $invoiceItem->base_units_deducted
            : (($soldCartons * $upc) + $soldSmalls);

        $netLineTotal = round((float) $invoiceItem->line_total_base, 2);

        $effectiveCartonPrice = round((float) $invoiceItem->carton_price_snapshot, 2);
        $effectiveSmallPrice = round((float) $invoiceItem->small_unit_price_snapshot, 2);

        if ($effectiveCartonPrice <= 0.0) {
            if ($invoiceItem->unit_type === 'carton' && (float) $invoiceItem->unit_price_snapshot > 0.0) {
                $effectiveCartonPrice = round((float) $invoiceItem->unit_price_snapshot, 2);
            } elseif ($prod !== null && (float) $prod->carton_price > 0.0) {
                $effectiveCartonPrice = round((float) $prod->carton_price, 2);
            }
        }

        if ($effectiveSmallPrice <= 0.0) {
            if ($invoiceItem->unit_type === 'small' && (float) $invoiceItem->unit_price_snapshot > 0.0) {
                $effectiveSmallPrice = round((float) $invoiceItem->unit_price_snapshot, 2);
            } elseif ($effectiveCartonPrice > 0.0) {
                $effectiveSmallPrice = round($effectiveCartonPrice / $upc, 2);
            } elseif ($prod !== null && (float) $prod->small_unit_price > 0.0) {
                $effectiveSmallPrice = round((float) $prod->small_unit_price, 2);
            }
        }

        // Reconcile if stored snapshots deviate from actual net line_total_base (e.g. manual/seeded net discount)
        $snapshotTotal = round(($soldCartons * $effectiveCartonPrice) + ($soldSmalls * $effectiveSmallPrice), 2);
        if ($netLineTotal > 0.0 && $soldBase > 0 && abs($snapshotTotal - $netLineTotal) > 0.02) {
            $effectiveSmallPrice = round($netLineTotal / $soldBase, 2);
            $effectiveCartonPrice = $isCartonOnly
                ? $effectiveSmallPrice
                : round(($netLineTotal / $soldBase) * $upc, 2);
        } elseif ($soldCartons > 0 && $soldSmalls === 0 && ! $isCartonOnly && $effectiveCartonPrice > 0.0) {
            // Returning loose packets from a carton-only invoice line stays strictly proportional to net carton price
            $effectiveSmallPrice = round($effectiveCartonPrice / $upc, 2);
        }

        if ($isCartonOnly && $effectiveCartonPrice > 0.0) {
            $effectiveSmallPrice = $upc === 1
                ? $effectiveCartonPrice
                : round($effectiveCartonPrice / $upc, 2);
        }

        $currencyCode = strtoupper(trim((string) ($prod?->currency_code ?: $fallbackCurrency)));

        return [
            'currency_code' => $currencyCode,
            'units_per_carton' => $upc,
            'is_carton_only' => $isCartonOnly,
            'sold_base_units' => $soldBase,
            'net_line_total' => $netLineTotal,
            'effective_carton_price' => round($effectiveCartonPrice, 2),
            'effective_small_unit_price' => round($effectiveSmallPrice, 2),
        ];
    }

    /**
     * Aggregate credit, cash, and total sales returns per currency across one or more cycles.
     *
     * @param  array<int, int|string>  $cycleIds
     * @return array<int, array{
     *     credit_returns_by_currency: array<string, float>,
     *     cash_returns_by_currency: array<string, float>,
     *     total_returns_by_currency: array<string, float>,
     *     credit_returns_base: float,
     *     cash_returns_base: float,
     *     total_returns_base: float,
     *     returns_count: int
     * }>
     */
    public static function summarizeReturnsByCycle(array $cycleIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $cycleIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $rows = SalesReturn::query()
            ->whereIn('cycle_id', $ids)
            ->selectRaw("cycle_id, settlement_type, COALESCE(NULLIF(currency_code, ''), 'SAR') as curr, COUNT(*) as cnt, COALESCE(SUM(total_amount), 0) as total_orig, COALESCE(SUM(total_amount_base), 0) as total_base")
            ->groupBy('cycle_id', 'settlement_type', 'curr')
            ->get();

        $buckets = [];
        foreach ($ids as $id) {
            $buckets[$id] = [
                'credit_map' => [],
                'cash_map' => [],
                'total_map' => [],
                'credit_base' => 0.0,
                'cash_base' => 0.0,
                'total_base' => 0.0,
                'count' => 0,
            ];
        }

        foreach ($rows as $row) {
            $cid = (int) $row->cycle_id;
            $curr = strtoupper(trim((string) $row->curr));
            $amt = round((float) $row->total_orig, 2);
            $base = round((float) $row->total_base, 2);
            $type = (string) $row->settlement_type;

            $buckets[$cid]['count'] += (int) $row->cnt;
            $buckets[$cid]['total_map'][$curr] = round(($buckets[$cid]['total_map'][$curr] ?? 0.0) + $amt, 2);
            $buckets[$cid]['total_base'] = round($buckets[$cid]['total_base'] + $base, 2);

            if ($type === 'cash') {
                $buckets[$cid]['cash_map'][$curr] = round(($buckets[$cid]['cash_map'][$curr] ?? 0.0) + $amt, 2);
                $buckets[$cid]['cash_base'] = round($buckets[$cid]['cash_base'] + $base, 2);
            } else {
                $buckets[$cid]['credit_map'][$curr] = round(($buckets[$cid]['credit_map'][$curr] ?? 0.0) + $amt, 2);
                $buckets[$cid]['credit_base'] = round($buckets[$cid]['credit_base'] + $base, 2);
            }
        }

        $result = [];
        foreach ($buckets as $cid => $b) {
            $result[$cid] = [
                'credit_returns_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($b['credit_map']),
                'cash_returns_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($b['cash_map']),
                'total_returns_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($b['total_map']),
                'credit_returns_base' => $b['credit_base'],
                'cash_returns_base' => $b['cash_base'],
                'total_returns_base' => $b['total_base'],
                'returns_count' => $b['count'],
            ];
        }

        return $result;
    }

    /**
     * Format a SalesReturn model into a uniform Admin/Distributor API array.
     *
     * @return array<string, mixed>
     */
    public static function formatReturnSummary(SalesReturn $salesReturn): array
    {
        return [
            'id' => (int) $salesReturn->id,
            'client_uuid' => (string) $salesReturn->client_uuid,
            'return_number' => (string) $salesReturn->return_number,
            'offline_reference' => $salesReturn->offline_reference !== null ? (string) $salesReturn->offline_reference : null,
            'invoice_id' => (int) $salesReturn->invoice_id,
            'invoice_number' => $salesReturn->relationLoaded('invoice') ? $salesReturn->invoice?->invoice_number : null,
            'cycle_id' => (int) $salesReturn->cycle_id,
            'settlement_cycle_id' => (int) $salesReturn->cycle_id,
            'distributor_id' => (int) $salesReturn->distributor_id,
            'distributor_name' => $salesReturn->relationLoaded('distributor') ? $salesReturn->distributor?->name : null,
            'customer_id' => (int) $salesReturn->customer_id,
            'customer_name' => $salesReturn->relationLoaded('customer') ? $salesReturn->customer?->name : null,
            'settlement_type' => (string) $salesReturn->settlement_type,
            'currency_code' => strtoupper(trim((string) ($salesReturn->currency_code ?: 'SAR'))),
            'total_amount' => number_format((float) $salesReturn->total_amount, 2, '.', ''),
            'total_amount_base' => number_format((float) $salesReturn->total_amount_base, 2, '.', ''),
            'notes' => $salesReturn->notes,
            'returned_at' => $salesReturn->returned_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'items' => $salesReturn->relationLoaded('items')
                ? $salesReturn->items->map(static function (SalesReturnItem $item): array {
                    $product = $item->relationLoaded('product') ? $item->product : null;

                    return [
                        'id' => (int) $item->id,
                        'invoice_item_id' => (int) $item->invoice_item_id,
                        'product_id' => (int) $item->product_id,
                        'product_name' => $product !== null ? $product->name : "صنف #{$item->product_id}",
                        'major_unit_name' => $product !== null ? $product->majorUnitName() : 'كرتون',
                        'small_unit_name' => $product?->small_unit_name ?: 'باكت',
                        'currency_code' => strtoupper(trim((string) ($item->currency_code ?: 'SAR'))),
                        'cartons_qty' => (int) $item->cartons_qty,
                        'small_units_qty' => (int) $item->small_units_qty,
                        'units_per_carton_snapshot' => (int) $item->units_per_carton_snapshot,
                        'total_base_units' => (int) $item->total_base_units,
                        'effective_carton_price' => number_format((float) $item->effective_carton_price, 2, '.', ''),
                        'effective_small_unit_price' => number_format((float) $item->effective_small_unit_price, 2, '.', ''),
                        'line_total' => number_format((float) $item->line_total, 2, '.', ''),
                    ];
                })->values()->all()
                : [],
        ];
    }

    /**
     * Generate the next unique return number formatted as RET-D{id}-{YYMMDD}-{seq} (or legacy RET-YYYYMMDD-XXXX when no distributor ID is passed).
     */
    public static function generateNextReturnNumber(CarbonInterface $timestamp, ?int $distributorId = null): string
    {
        if ($distributorId !== null && $distributorId > 0) {
            $prefix = DocumentNumberService::buildPrefix(DocumentNumberService::PREFIX_RETURN, $distributorId, $timestamp);

            return DocumentNumberService::generateNextForPrefix(SalesReturn::class, 'return_number', $prefix, 3);
        }

        $prefix = 'RET-'.$timestamp->copy()->setTimezone('Asia/Aden')->format('Ymd').'-';

        return DocumentNumberService::generateNextForPrefix(SalesReturn::class, 'return_number', $prefix, 4);
    }

    /**
     * @return array{return: SalesReturn, created: bool}|null
     */
    private function findByClientUuid(User $distributor, string $clientUuid): ?array
    {
        $existing = SalesReturn::query()
            ->where('client_uuid', $clientUuid)
            ->first();

        if ($existing === null) {
            return null;
        }

        if ((int) $existing->distributor_id !== (int) $distributor->id) {
            throw new AccessDeniedHttpException('المعرف المحلي للمرتجع مستخدم من قبل موزع آخر.');
        }

        return [
            'return' => $existing->load($this->defaultRelations()),
            'created' => false,
        ];
    }

    /**
     * @return list<string>
     */
    private function defaultRelations(): array
    {
        return [
            'invoice:id,invoice_number,settlement_cycle_id,currency_code',
            'customer:id,name,phone,region_id',
            'distributor:id,name',
            'items.product:id,name,sku,major_unit_name,large_unit_name,small_unit_name,units_per_carton,is_carton_only,currency_code',
        ];
    }
}
