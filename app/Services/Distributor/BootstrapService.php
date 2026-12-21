<?php

namespace App\Services\Distributor;

use App\Http\Resources\Distributor\BootstrapResource;
use App\Models\Category;
use App\Models\ClearanceDiscount;
use App\Models\Currency;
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
use App\Models\User;
use App\Models\VanStock;
use App\Services\CurrencyExchangeService;
use App\Services\DocumentNumberService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BootstrapService
{
    /**
     * Build the complete initial offline-ready bootstrap payload for a distributor with zero N+1 queries.
     */
    public function buildBootstrapResource(User $distributor): BootstrapResource
    {
        $now = now('Asia/Aden');

        $regions = $distributor->assignedRegions()
            ->select(['regions.id', 'regions.name', 'regions.is_active'])
            ->where('regions.is_active', true)
            ->orderBy('regions.name')
            ->get();

        $distributor->setRelation('assignedRegions', $regions);
        $assignedRegionIds = $distributor->assignedRegionIds();

        $regionsById = $regions->keyBy('id');
        if ($regionsById->has($distributor->region_id)) {
            $distributor->setRelation('region', $regionsById->get($distributor->region_id));
        } else {
            $distributor->loadMissing(['region:id,name']);
        }

        $openCycle = SettlementCycle::query()
            ->select([
                'id',
                'distributor_id',
                'status',
                'opened_at',
                'closed_at',
                'expected_cash',
                'received_cash',
                'cash_variance',
                'notes',
            ])
            ->selectRaw("(SELECT JSON_ARRAYAGG(JSON_OBJECT('id', cb.id, 'settlement_cycle_id', cb.settlement_cycle_id, 'currency_code', cb.currency_code, 'expected_amount', CAST(cb.expected_amount AS CHAR), 'delivered_amount', CAST(cb.delivered_amount AS CHAR))) FROM cycle_cash_boxes cb WHERE cb.settlement_cycle_id = settlement_cycles.id) AS _cash_boxes_json")
            ->selectRaw("(SELECT JSON_ARRAYAGG(JSON_OBJECT('settlement_type', sr.settlement_type, 'currency_code', COALESCE(NULLIF(sr.currency_code, ''), 'SAR'), 'total_amount', CAST(sr.total_amount AS CHAR), 'total_amount_base', CAST(sr.total_amount_base AS CHAR))) FROM sales_returns sr WHERE sr.cycle_id = settlement_cycles.id) AS _returns_raw_json")
            ->where('distributor_id', $distributor->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        if ($openCycle !== null) {
            $rawBoxesJson = $openCycle->getAttribute('_cash_boxes_json');
            $decodedBoxes = is_string($rawBoxesJson) ? json_decode($rawBoxesJson, true) : null;
            $boxesList = is_array($decodedBoxes) ? $decodedBoxes : [];
            usort($boxesList, static fn (array $a, array $b): int => ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));
            $openCycle->setRelation('cashBoxes', CycleCashBox::query()->hydrate($boxesList));

            $openCycle->setAttribute('returns_summary', $this->buildCycleReturnsSummaryFromRawJson($openCycle->getAttribute('_returns_raw_json')));
        }

        $invSeqPrefix = DocumentNumberService::buildPrefix(DocumentNumberService::PREFIX_INVOICE, (int) $distributor->id, $now);
        $paySeqPrefix = DocumentNumberService::buildPrefix(DocumentNumberService::PREFIX_PAYMENT, (int) $distributor->id, $now);
        $retSeqPrefix = DocumentNumberService::buildPrefix(DocumentNumberService::PREFIX_RETURN, (int) $distributor->id, $now);

        $currencies = Currency::query()
            ->select([
                'code',
                'name_ar',
                'symbol',
                'is_base',
                'exchange_rate',
                'is_active',
                'updated_at',
            ])
            ->selectRaw(
                '(SELECT COALESCE(MAX(CAST(SUBSTRING(inv_seq.invoice_number, ?) AS UNSIGNED)), 0) FROM invoices inv_seq WHERE inv_seq.invoice_number LIKE ?) AS _seq_invoice, '
                .'(SELECT COALESCE(MAX(CAST(SUBSTRING(pay_seq.receipt_number, ?) AS UNSIGNED)), 0) FROM payments pay_seq WHERE pay_seq.receipt_number LIKE ?) AS _seq_payment, '
                .'(SELECT COALESCE(MAX(CAST(SUBSTRING(sr_seq.return_number, ?) AS UNSIGNED)), 0) FROM sales_returns sr_seq WHERE sr_seq.return_number LIKE ?) AS _seq_return',
                [
                    strlen($invSeqPrefix) + 1, $invSeqPrefix.'%',
                    strlen($paySeqPrefix) + 1, $paySeqPrefix.'%',
                    strlen($retSeqPrefix) + 1, $retSeqPrefix.'%',
                ]
            )
            ->where('is_active', true)
            ->orderByDesc('is_base')
            ->orderBy('code')
            ->get();

        $firstCurrencyRow = $currencies->first();
        $documentSequences = $firstCurrencyRow !== null
            ? [
                'date' => $now->copy()->setTimezone('Asia/Aden')->format('ymd'),
                'distributor_code' => DocumentNumberService::formatDistributorCode((int) $distributor->id),
                'invoice_seq' => (int) ($firstCurrencyRow->getAttribute('_seq_invoice') ?? 0),
                'payment_seq' => (int) ($firstCurrencyRow->getAttribute('_seq_payment') ?? 0),
                'return_seq' => (int) ($firstCurrencyRow->getAttribute('_seq_return') ?? 0),
            ]
            : DocumentNumberService::computeBootstrapSequences((int) $distributor->id, $now);

        $currenciesByCode = $currencies->keyBy('code');

        $latestRatesUpdatedAt = $currencies->max('updated_at');
        $ratesVersion = $latestRatesUpdatedAt instanceof CarbonInterface
            ? $latestRatesUpdatedAt->copy()->setTimezone('Asia/Aden')->toIso8601String()
            : ($latestRatesUpdatedAt !== null ? (string) $latestRatesUpdatedAt : null);

        $categories = Category::query()
            ->select(['id', 'name', 'sort_order'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $nowFormatted = $now->copy()->format('Y-m-d H:i:s');
        $products = Product::query()
            ->select([
                'id',
                'category_id',
                'sku',
                'name',
                'small_unit_name',
                'large_unit_name',
                'major_unit_name',
                'units_per_carton',
                'is_carton_only',
                'small_unit_price',
                'carton_price',
                'currency_code',
            ])
            ->selectRaw(
                "(SELECT JSON_ARRAYAGG(JSON_OBJECT('id', cd.id, 'product_id', cd.product_id, 'distributor_id', cd.distributor_id, 'clearance_carton_price', CAST(cd.clearance_carton_price AS CHAR), 'max_base_units', cd.max_base_units, 'used_base_units', cd.used_base_units, 'starts_at', CAST(cd.starts_at AS CHAR), 'ends_at', CAST(cd.ends_at AS CHAR))) FROM clearance_discounts cd WHERE cd.product_id = products.id AND cd.is_active = 1 AND cd.used_base_units < cd.max_base_units AND cd.starts_at <= ? AND (cd.distributor_id IS NULL OR cd.distributor_id = ?) AND (cd.ends_at IS NULL OR cd.ends_at >= ?)) AS _clearance_discounts_json",
                [$nowFormatted, (int) $distributor->id, $nowFormatted]
            )
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        foreach ($products as $product) {
            $rawCdJson = $product->getAttribute('_clearance_discounts_json');
            $decodedCd = is_string($rawCdJson) ? json_decode($rawCdJson, true) : null;
            $cdList = is_array($decodedCd) ? $decodedCd : [];
            usort($cdList, static fn (array $a, array $b): int => ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));
            $product->setRelation('clearanceDiscounts', ClearanceDiscount::query()->hydrate($cdList));
        }

        $distributorClearancesByProduct = DistributorProductClearance::query()
            ->activeAvailable()
            ->where('distributor_id', $distributor->id)
            ->orderByDesc('id')
            ->get()
            ->keyBy('product_id');

        foreach ($products as $product) {
            $unitsPerCarton = max(1, (int) $product->units_per_carton);
            $isCartonOnly = $product->isCartonOnly();

            /** @var DistributorProductClearance|null $distClearance */
            $distClearance = $distributorClearancesByProduct->get($product->id);
            if ($distClearance !== null) {
                $maxBase = $distClearance->effectiveMaxBaseUnits($unitsPerCarton);
                $remBase = $distClearance->remainingBaseUnits($unitsPerCarton);
                $remParts = $distClearance->splitRemainingUnits($unitsPerCarton);

                $product->setAttribute('effective_is_clearance_active', true);
                $product->setAttribute('effective_clearance_carton_price', number_format((float) $distClearance->clearance_price, 2, '.', ''));
                $product->setAttribute(
                    'effective_clearance_unit_price',
                    $isCartonOnly ? null : number_format($distClearance->effectiveClearanceUnitPrice($product), 2, '.', '')
                );
                $product->setAttribute('clearance_scope', 'distributor');
                $product->setAttribute('clearance_allows_small_units', ! $isCartonOnly);
                $product->setAttribute('clearance_max_cartons', (int) $distClearance->max_cartons);
                $product->setAttribute('clearance_remaining_cartons', $distClearance->remainingCartons($unitsPerCarton));
                $product->setAttribute('clearance_max_base_units', $maxBase);
                $product->setAttribute('clearance_remaining_base_units', $remBase);
                $product->setAttribute('clearance_remaining_cartons_part', $remParts['remaining_cartons_part']);
                $product->setAttribute('clearance_remaining_units_part', $remParts['remaining_units_part']);
                $product->setAttribute('clearance_reason', $distClearance->reason);
            } else {
                $globalClearance = $product->clearanceDiscounts->first();
                if ($globalClearance !== null) {
                    $globalMaxBase = (int) $globalClearance->max_base_units;
                    $globalRemBase = $globalClearance->remainingBaseUnits();
                    $remainingCartons = (int) floor($globalRemBase / $unitsPerCarton);
                    $maxCartons = (int) floor($globalMaxBase / $unitsPerCarton);

                    $product->setAttribute('effective_is_clearance_active', true);
                    $product->setAttribute('effective_clearance_carton_price', number_format((float) $globalClearance->clearance_carton_price, 2, '.', ''));
                    $product->setAttribute('effective_clearance_unit_price', null);
                    $product->setAttribute('clearance_scope', $globalClearance->distributor_id !== null ? 'distributor' : 'global');
                    $product->setAttribute('clearance_allows_small_units', false);
                    $product->setAttribute('clearance_max_cartons', $maxCartons > 0 ? $maxCartons : null);
                    $product->setAttribute('clearance_remaining_cartons', $maxCartons > 0 ? $remainingCartons : null);
                    $product->setAttribute('clearance_max_base_units', $globalMaxBase > 0 ? $globalMaxBase : null);
                    $product->setAttribute('clearance_remaining_base_units', $globalMaxBase > 0 ? $globalRemBase : null);
                    $product->setAttribute('clearance_remaining_cartons_part', $maxCartons > 0 ? $remainingCartons : null);
                    $product->setAttribute('clearance_remaining_units_part', $globalMaxBase > 0 ? ($globalRemBase % $unitsPerCarton) : null);
                    $product->setAttribute('clearance_reason', null);
                } else {
                    $product->setAttribute('effective_is_clearance_active', false);
                    $product->setAttribute('effective_clearance_carton_price', null);
                    $product->setAttribute('effective_clearance_unit_price', null);
                    $product->setAttribute('clearance_scope', null);
                    $product->setAttribute('clearance_allows_small_units', false);
                    $product->setAttribute('clearance_max_cartons', null);
                    $product->setAttribute('clearance_remaining_cartons', null);
                    $product->setAttribute('clearance_max_base_units', null);
                    $product->setAttribute('clearance_remaining_base_units', null);
                    $product->setAttribute('clearance_remaining_cartons_part', null);
                    $product->setAttribute('clearance_remaining_units_part', null);
                    $product->setAttribute('clearance_reason', null);
                }
            }
        }

        $vanStocks = VanStock::query()
            ->select([
                'id',
                'distributor_id',
                'product_id',
                'quantity_base_units',
                'updated_at',
            ])
            ->where('distributor_id', $distributor->id)
            ->orderBy('product_id')
            ->get();

        $productsById = $products->keyBy('id');
        $missingVanProductIds = $vanStocks->pluck('product_id')->diff($productsById->keys())->unique()->values();
        if ($missingVanProductIds->isNotEmpty()) {
            Product::query()
                ->select(['id', 'name', 'small_unit_name', 'large_unit_name', 'major_unit_name', 'units_per_carton', 'is_carton_only', 'small_unit_price', 'carton_price', 'currency_code'])
                ->whereIn('id', $missingVanProductIds)
                ->get()
                ->each(fn (Product $p) => $productsById->put($p->id, $p));
        }

        foreach ($vanStocks as $vanStock) {
            $vanStock->setRelation('product', $productsById->get($vanStock->product_id));
        }

        $customers = Customer::query()
            ->forDistributorRoute($distributor)
            ->select([
                'id',
                'client_uuid',
                'name',
                'phone',
                'region_id',
                'address',
                'current_balance',
                'credit_limit',
                'last_transaction_at',
            ])
            ->selectRaw("(SELECT JSON_ARRAYAGG(JSON_OBJECT('id', ca.id, 'customer_id', ca.customer_id, 'currency_code', ca.currency_code, 'opening_balance', CAST(ca.opening_balance AS CHAR), 'current_balance', CAST(ca.current_balance AS CHAR), 'is_active', ca.is_active)) FROM customer_accounts ca WHERE ca.customer_id = customers.id) AS _accounts_json")
            ->where('is_active', true)
            ->orderBy('name', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $customersById = $customers->keyBy('id');
        foreach ($customers as $customer) {
            $rawAccountsJson = $customer->getAttribute('_accounts_json');
            $decodedAccounts = is_string($rawAccountsJson) ? json_decode($rawAccountsJson, true) : null;
            $accountsList = is_array($decodedAccounts) ? $decodedAccounts : [];
            usort($accountsList, static fn (array $a, array $b): int => ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));
            $customer->setRelation('accounts', CustomerAccount::query()->hydrate($accountsList));
            $customer->setRelation('region', $regionsById->get($customer->region_id));
            $customer->setAttribute('ledger_total_debit', 0.0);
            $customer->setAttribute('ledger_total_credit', 0.0);
            $customer->setRelation('ledgerEntries', new EloquentCollection);
        }

        $this->attachRecentLedgerSnapshots($customers, $customersById, $productsById, $currenciesByCode, $distributor, $assignedRegionIds);

        $salesReturns = $this->fetchRecentSalesReturns($distributor, $productsById);

        return new BootstrapResource([
            'server_time' => $now->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'rates_version' => $ratesVersion,
            'document_sequences' => $documentSequences,
            'distributor' => $distributor,
            'settlement_cycle' => $openCycle,
            'currencies' => $currencies,
            'regions' => $regions,
            'categories' => $categories,
            'products' => $products,
            'van_stocks' => $vanStocks,
            'customers' => $customers,
            'sales_returns' => $salesReturns,
        ]);
    }

    /**
     * Return the resolved offline-ready bootstrap payload as a plain associative array.
     *
     * @return array<string, mixed>
     */
    public function getPayload(User $distributor): array
    {
        $responseData = $this->buildBootstrapResource($distributor)
            ->toResponse(request())
            ->getData(true);

        return is_array($responseData['data'] ?? null) ? $responseData['data'] : $responseData;
    }

    /**
     * Preload each active customer's lifetime debit/credit totals and latest 30 ledger entries
     * with embedded invoice (including items/product) and payment payloads in constant O(1) queries.
     *
     * @param  EloquentCollection<int, Customer>  $customers
     * @param  Collection<int, Customer>  $customersById
     * @param  Collection<int, Product>  $productsById
     * @param  Collection<string, Currency>  $currenciesByCode
     * @param  array<int, int>  $assignedRegionIds
     */
    private function attachRecentLedgerSnapshots(
        EloquentCollection $customers,
        Collection $customersById,
        Collection $productsById,
        Collection $currenciesByCode,
        User $distributor,
        array $assignedRegionIds
    ): void {
        if ($customers->isEmpty() || $assignedRegionIds === []) {
            return;
        }

        $regionIdCsv = implode(',', array_map('intval', $assignedRegionIds));

        $rows = DB::select(
            "SELECT
                t.*,
                inv.id AS _inv_id, inv.client_uuid AS _inv_client_uuid, inv.checkout_group_uuid AS _inv_checkout_group_uuid,
                inv.invoice_number AS _inv_invoice_number, inv.offline_reference AS _inv_offline_reference,
                inv.distributor_id AS _inv_distributor_id, inv.customer_id AS _inv_customer_id,
                inv.customer_account_id AS _inv_customer_account_id,
                inv.settlement_cycle_id AS _inv_settlement_cycle_id, inv.payment_type AS _inv_payment_type,
                inv.currency_code AS _inv_currency_code, inv.exchange_rate AS _inv_exchange_rate,
                inv.subtotal_base AS _inv_subtotal_base, inv.discount_total_base AS _inv_discount_total_base,
                inv.grand_total_original AS _inv_grand_total_original, inv.grand_total_base AS _inv_grand_total_base,
                inv.paid_amount_original AS _inv_paid_amount_original, inv.paid_amount_base AS _inv_paid_amount_base,
                inv.remaining_credit_base AS _inv_remaining_credit_base, inv.print_count AS _inv_print_count,
                inv.reprint_count AS _inv_reprint_count, inv.gps_lat AS _inv_gps_lat, inv.gps_lng AS _inv_gps_lng,
                inv.device_created_at AS _inv_device_created_at, inv.synced_at AS _inv_synced_at, inv.created_at AS _inv_created_at,
                (SELECT JSON_ARRAYAGG(JSON_OBJECT(
                    'id', ii.id, 'invoice_id', ii.invoice_id, 'product_id', ii.product_id,
                    'unit_type', ii.unit_type, 'quantity', ii.quantity,
                    'cartons_qty', ii.cartons_qty, 'small_units_qty', ii.small_units_qty,
                    'base_units_deducted', ii.base_units_deducted,
                    'unit_price_snapshot', CAST(ii.unit_price_snapshot AS CHAR),
                    'carton_price_snapshot', CAST(ii.carton_price_snapshot AS CHAR),
                    'small_unit_price_snapshot', CAST(ii.small_unit_price_snapshot AS CHAR),
                    'is_clearance', ii.is_clearance,
                    'clearance_discount_id', ii.clearance_discount_id,
                    'distributor_clearance_id', ii.distributor_clearance_id,
                    'discount_amount_base', CAST(ii.discount_amount_base AS CHAR),
                    'line_total_base', CAST(ii.line_total_base AS CHAR),
                    'returned_base_units', COALESCE((SELECT SUM(sri.total_base_units) FROM sales_return_items sri WHERE sri.invoice_item_id = ii.id), 0)
                )) FROM invoice_items ii WHERE ii.invoice_id = inv.id) AS _inv_items_json,
                ret.return_number AS _ret_return_number,
                pay.id AS _pay_id, pay.client_uuid AS _pay_client_uuid, pay.receipt_number AS _pay_receipt_number, pay.offline_reference AS _pay_offline_reference,
                pay.distributor_id AS _pay_distributor_id, pay.customer_id AS _pay_customer_id,
                pay.customer_account_id AS _pay_customer_account_id,
                pay.settlement_cycle_id AS _pay_settlement_cycle_id, pay.invoice_id AS _pay_invoice_id,
                pay.currency_code AS _pay_currency_code, pay.paid_currency_code AS _pay_paid_currency_code,
                pay.paid_amount AS _pay_paid_amount, pay.exchange_rate AS _pay_exchange_rate,
                pay.amount_original AS _pay_amount_original, pay.amount_base AS _pay_amount_base,
                pay.account_amount AS _pay_account_amount,
                pay.note AS _pay_note, pay.print_count AS _pay_print_count,
                pay.device_created_at AS _pay_device_created_at, pay.synced_at AS _pay_synced_at, pay.created_at AS _pay_created_at
            FROM (
                SELECT
                    cle.*,
                    SUM(cle.debit) OVER (PARTITION BY cle.customer_id) AS customer_total_debit,
                    SUM(cle.credit) OVER (PARTITION BY cle.customer_id) AS customer_total_credit,
                    ROW_NUMBER() OVER (PARTITION BY cle.customer_id ORDER BY cle.id DESC) AS row_num
                FROM customer_ledger_entries cle
                INNER JOIN customers c ON c.id = cle.customer_id AND c.is_active = 1 AND c.region_id IN ({$regionIdCsv})
            ) t
            LEFT JOIN invoices inv ON t.entry_type = 'invoice' AND inv.id = t.reference_id
            LEFT JOIN payments pay ON t.entry_type = 'payment' AND pay.id = t.reference_id
            LEFT JOIN sales_returns ret ON t.entry_type = 'return' AND ret.id = t.reference_id
            WHERE t.row_num <= 30
            ORDER BY t.customer_id ASC, t.id DESC"
        );

        if ($rows === []) {
            return;
        }

        $invoicesById = [];
        $paymentsById = [];
        $entriesByCustomer = [];
        $allInvoiceItems = new EloquentCollection;

        foreach ($rows as $rowObj) {
            $raw = (array) $rowObj;
            $customerId = (int) $raw['customer_id'];

            if (isset($customersById[$customerId])) {
                $customersById[$customerId]->setAttribute('ledger_total_debit', (float) $raw['customer_total_debit']);
                $customersById[$customerId]->setAttribute('ledger_total_credit', (float) $raw['customer_total_credit']);
            }

            $entryAttrs = [];
            foreach (['id', 'customer_id', 'customer_account_id', 'distributor_id', 'settlement_cycle_id', 'entry_type', 'reference_id', 'currency_code', 'exchange_rate', 'amount_original', 'debit', 'credit', 'balance_after', 'note', 'device_created_at', 'created_at'] as $col) {
                $entryAttrs[$col] = $raw[$col] ?? null;
            }

            /** @var CustomerLedgerEntry $entry */
            $entry = CustomerLedgerEntry::query()->hydrate([$entryAttrs])->first();

            if ($entry->entry_type === 'invoice' && $raw['_inv_id'] !== null) {
                $invId = (int) $raw['_inv_id'];
                if (! isset($invoicesById[$invId])) {
                    $invAttrs = [];
                    foreach ($raw as $k => $v) {
                        if (str_starts_with($k, '_inv_') && $k !== '_inv_items_json') {
                            $invAttrs[substr($k, 5)] = $v;
                        }
                    }
                    /** @var Invoice $invoice */
                    $invoice = Invoice::query()->hydrate([$invAttrs])->first();
                    $invCustomer = $customersById->get($invoice->customer_id);
                    $invoice->setRelation('customer', $invCustomer);
                    if ($invCustomer !== null && $invoice->customer_account_id !== null && $invCustomer->relationLoaded('accounts')) {
                        $invoice->setRelation('customerAccount', $invCustomer->accounts->firstWhere('id', $invoice->customer_account_id));
                    } else {
                        $invoice->setRelation('customerAccount', null);
                    }
                    if ((int) $invoice->distributor_id === (int) $distributor->id) {
                        $invoice->setRelation('distributor', $distributor);
                    }

                    $decodedItems = is_string($raw['_inv_items_json'] ?? null)
                        ? json_decode($raw['_inv_items_json'], true)
                        : null;
                    $itemsList = is_array($decodedItems) ? $decodedItems : [];
                    usort($itemsList, static fn (array $a, array $b): int => ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));
                    $hydratedInvItems = InvoiceItem::query()->hydrate($itemsList);
                    $invoice->setRelation('items', $hydratedInvItems);
                    foreach ($hydratedInvItems as $hydratedInvItem) {
                        $allInvoiceItems->push($hydratedInvItem);
                    }

                    $invoicesById[$invId] = $invoice;
                }
                $entry->setAttribute('resolved_reference_number', $invoicesById[$invId]->invoice_number);
                $entry->setRelation('invoice', $invoicesById[$invId]);
            } elseif ($entry->entry_type === 'payment' && $raw['_pay_id'] !== null) {
                $payId = (int) $raw['_pay_id'];
                if (! isset($paymentsById[$payId])) {
                    $payAttrs = [];
                    foreach ($raw as $k => $v) {
                        if (str_starts_with($k, '_pay_')) {
                            $payAttrs[substr($k, 5)] = $v;
                        }
                    }
                    /** @var Payment $payment */
                    $payment = Payment::query()->hydrate([$payAttrs])->first();
                    $payCustomer = $customersById->get($payment->customer_id);
                    $payment->setRelation('customer', $payCustomer);
                    if ($payCustomer !== null && $payment->customer_account_id !== null && $payCustomer->relationLoaded('accounts')) {
                        $payment->setRelation('customerAccount', $payCustomer->accounts->firstWhere('id', $payment->customer_account_id));
                    } else {
                        $payment->setRelation('customerAccount', null);
                    }
                    if ($currenciesByCode->has($payment->currency_code)) {
                        $payment->setRelation('currency', $currenciesByCode->get($payment->currency_code));
                    }
                    if ((int) $payment->distributor_id === (int) $distributor->id) {
                        $payment->setRelation('distributor', $distributor);
                    }
                    $paymentsById[$payId] = $payment;
                }
                $entry->setAttribute('resolved_reference_number', $paymentsById[$payId]->receipt_number);
                $entry->setRelation('payment', $paymentsById[$payId]);
            } elseif ($entry->entry_type === 'return') {
                $entry->setAttribute('resolved_reference_number', $raw['_ret_return_number'] ?? null);
            } else {
                $entry->setAttribute('resolved_reference_number', null);
            }

            $entriesByCustomer[$customerId][] = $entry;
        }

        if ($allInvoiceItems->isNotEmpty()) {
            $missingProductIds = $allInvoiceItems->pluck('product_id')->diff($productsById->keys())->unique()->values();
            if ($missingProductIds->isNotEmpty()) {
                Product::query()
                    ->select(['id', 'name', 'small_unit_name', 'large_unit_name', 'major_unit_name', 'units_per_carton', 'is_carton_only', 'small_unit_price', 'carton_price', 'currency_code'])
                    ->whereIn('id', $missingProductIds)
                    ->get()
                    ->each(fn (Product $p) => $productsById->put($p->id, $p));
            }

            foreach ($allInvoiceItems as $invItem) {
                $invItem->setRelation('product', $productsById->get($invItem->product_id));
            }
        }

        foreach ($entriesByCustomer as $customerId => $list) {
            if (isset($customersById[$customerId])) {
                $customersById[$customerId]->setRelation('ledgerEntries', new EloquentCollection($list));
            }
        }
    }

    /**
     * Fetch the distributor's latest 50 sales returns with embedded items in 1 constant query.
     *
     * @param  Collection<int, Product>  $productsById
     * @return list<array<string, mixed>>
     */
    private function fetchRecentSalesReturns(User $distributor, Collection $productsById): array
    {
        $rows = DB::select(
            "SELECT
                sr.id,
                sr.client_uuid,
                sr.return_number,
                sr.offline_reference,
                sr.invoice_id,
                inv.invoice_number AS invoice_number,
                sr.cycle_id,
                sr.distributor_id,
                sr.customer_id,
                c.name AS customer_name,
                sr.settlement_type,
                COALESCE(NULLIF(sr.currency_code, ''), 'SAR') AS currency_code,
                CAST(sr.total_amount AS CHAR) AS total_amount,
                CAST(sr.total_amount_base AS CHAR) AS total_amount_base,
                sr.notes,
                sr.returned_at,
                sr.created_at,
                (SELECT JSON_ARRAYAGG(JSON_OBJECT(
                    'id', sri.id,
                    'invoice_item_id', sri.invoice_item_id,
                    'product_id', sri.product_id,
                    'currency_code', COALESCE(NULLIF(sri.currency_code, ''), 'SAR'),
                    'cartons_qty', sri.cartons_qty,
                    'small_units_qty', sri.small_units_qty,
                    'units_per_carton_snapshot', sri.units_per_carton_snapshot,
                    'total_base_units', sri.total_base_units,
                    'effective_carton_price', CAST(sri.effective_carton_price AS CHAR),
                    'effective_small_unit_price', CAST(sri.effective_small_unit_price AS CHAR),
                    'line_total', CAST(sri.line_total AS CHAR)
                )) FROM sales_return_items sri WHERE sri.sales_return_id = sr.id) AS _items_json
            FROM sales_returns sr
            LEFT JOIN invoices inv ON inv.id = sr.invoice_id
            LEFT JOIN customers c ON c.id = sr.customer_id
            WHERE sr.distributor_id = ?
            ORDER BY sr.returned_at DESC, sr.id DESC
            LIMIT 50",
            [(int) $distributor->id]
        );

        if ($rows === []) {
            return [];
        }

        $decodedItemsByReturnId = [];
        $missingProductIds = [];
        foreach ($rows as $rowObj) {
            $raw = (array) $rowObj;
            $decoded = is_string($raw['_items_json'] ?? null) ? json_decode($raw['_items_json'], true) : null;
            $itemsList = is_array($decoded) ? $decoded : [];
            usort($itemsList, static fn (array $a, array $b): int => ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0)));
            foreach ($itemsList as $it) {
                $pid = (int) ($it['product_id'] ?? 0);
                if ($pid > 0 && ! $productsById->has($pid)) {
                    $missingProductIds[$pid] = $pid;
                }
            }
            $decodedItemsByReturnId[(int) $raw['id']] = $itemsList;
        }

        if ($missingProductIds !== []) {
            Product::query()
                ->select(['id', 'name', 'small_unit_name', 'large_unit_name', 'major_unit_name', 'units_per_carton', 'is_carton_only', 'currency_code'])
                ->whereIn('id', array_values($missingProductIds))
                ->get()
                ->each(fn (Product $p) => $productsById->put($p->id, $p));
        }

        $result = [];
        foreach ($rows as $rowObj) {
            $raw = (array) $rowObj;
            $retId = (int) $raw['id'];
            $formattedItems = [];
            foreach ($decodedItemsByReturnId[$retId] ?? [] as $it) {
                $pid = (int) ($it['product_id'] ?? 0);
                /** @var Product|null $product */
                $product = $productsById->get($pid);
                $formattedItems[] = [
                    'id' => (int) ($it['id'] ?? 0),
                    'invoice_item_id' => (int) ($it['invoice_item_id'] ?? 0),
                    'product_id' => $pid,
                    'product_name' => $product !== null ? $product->name : "صنف #{$pid}",
                    'major_unit_name' => $product !== null ? $product->majorUnitName() : 'كرتون',
                    'small_unit_name' => $product?->small_unit_name ?: 'باكت',
                    'currency_code' => strtoupper(trim((string) ($it['currency_code'] ?? 'SAR'))),
                    'cartons_qty' => (int) ($it['cartons_qty'] ?? 0),
                    'small_units_qty' => (int) ($it['small_units_qty'] ?? 0),
                    'units_per_carton_snapshot' => max(1, (int) ($it['units_per_carton_snapshot'] ?? 1)),
                    'total_base_units' => (int) ($it['total_base_units'] ?? 0),
                    'effective_carton_price' => number_format((float) ($it['effective_carton_price'] ?? 0), 2, '.', ''),
                    'effective_small_unit_price' => number_format((float) ($it['effective_small_unit_price'] ?? 0), 2, '.', ''),
                    'line_total' => number_format((float) ($it['line_total'] ?? 0), 2, '.', ''),
                ];
            }

            $returnedAt = $raw['returned_at'] !== null
                ? Carbon::parse((string) $raw['returned_at'], (string) config('app.timezone', 'Asia/Aden'))
                    ->setTimezone('Asia/Aden')
                    ->toIso8601String()
                : null;
            $createdAt = $raw['created_at'] !== null
                ? Carbon::parse((string) $raw['created_at'], (string) config('app.timezone', 'Asia/Aden'))
                    ->setTimezone('Asia/Aden')
                    ->toIso8601String()
                : null;

            $result[] = [
                'id' => $retId,
                'client_uuid' => (string) $raw['client_uuid'],
                'return_number' => (string) $raw['return_number'],
                'offline_reference' => $raw['offline_reference'] !== null ? (string) $raw['offline_reference'] : null,
                'invoice_id' => (int) $raw['invoice_id'],
                'invoice_number' => $raw['invoice_number'] !== null ? (string) $raw['invoice_number'] : null,
                'cycle_id' => (int) $raw['cycle_id'],
                'settlement_cycle_id' => (int) $raw['cycle_id'],
                'distributor_id' => (int) $raw['distributor_id'],
                'distributor_name' => $distributor->name,
                'customer_id' => (int) $raw['customer_id'],
                'customer_name' => $raw['customer_name'] !== null ? (string) $raw['customer_name'] : null,
                'settlement_type' => (string) $raw['settlement_type'],
                'currency_code' => strtoupper(trim((string) ($raw['currency_code'] ?? 'SAR'))),
                'total_amount' => number_format((float) ($raw['total_amount'] ?? 0), 2, '.', ''),
                'total_amount_base' => number_format((float) ($raw['total_amount_base'] ?? 0), 2, '.', ''),
                'notes' => $raw['notes'] !== null ? (string) $raw['notes'] : null,
                'returned_at' => $returnedAt,
                'created_at' => $createdAt,
                'items' => $formattedItems,
            ];
        }

        return $result;
    }

    /**
     * Aggregate cycle returns summary from raw embedded JSON rows with zero extra SQL queries.
     *
     * @return array{
     *     credit_returns_by_currency: array<string, float>,
     *     cash_returns_by_currency: array<string, float>,
     *     total_returns_by_currency: array<string, float>,
     *     credit_returns_base: float,
     *     cash_returns_base: float,
     *     total_returns_base: float,
     *     returns_count: int
     * }
     */
    private function buildCycleReturnsSummaryFromRawJson(mixed $rawJson): array
    {
        $decoded = is_string($rawJson) ? json_decode($rawJson, true) : null;
        $rows = is_array($decoded) ? $decoded : [];

        $creditMap = [];
        $cashMap = [];
        $totalMap = [];
        $creditBase = 0.0;
        $cashBase = 0.0;
        $totalBase = 0.0;
        $count = 0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $curr = strtoupper(trim((string) ($row['currency_code'] ?? 'SAR')));
            $amt = round((float) ($row['total_amount'] ?? 0), 2);
            $base = round((float) ($row['total_amount_base'] ?? 0), 2);
            $type = (string) ($row['settlement_type'] ?? 'credit');

            $count++;
            $totalMap[$curr] = round(($totalMap[$curr] ?? 0.0) + $amt, 2);
            $totalBase = round($totalBase + $base, 2);

            if ($type === 'cash') {
                $cashMap[$curr] = round(($cashMap[$curr] ?? 0.0) + $amt, 2);
                $cashBase = round($cashBase + $base, 2);
            } else {
                $creditMap[$curr] = round(($creditMap[$curr] ?? 0.0) + $amt, 2);
                $creditBase = round($creditBase + $base, 2);
            }
        }

        return [
            'credit_returns_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($creditMap),
            'cash_returns_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($cashMap),
            'total_returns_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($totalMap),
            'credit_returns_base' => $creditBase,
            'cash_returns_base' => $cashBase,
            'total_returns_base' => $totalBase,
            'returns_count' => $count,
        ];
    }
}
