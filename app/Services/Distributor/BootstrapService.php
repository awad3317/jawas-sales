<?php

namespace App\Services\Distributor;

use App\Http\Resources\Distributor\BootstrapResource;
use App\Models\Category;
use App\Models\Currency;
use App\Models\Custody;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\DistributorProductClearance;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Models\VanStock;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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
            ->where('distributor_id', $distributor->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        if ($openCycle !== null) {
            $cashBoxes = ['YER' => 0.0, 'SAR' => 0.0, 'USD' => 0.0];
            $cyclePayments = Payment::query()
                ->where('settlement_cycle_id', $openCycle->id)
                ->selectRaw('currency_code, COALESCE(SUM(amount_original), 0) as total_original')
                ->groupBy('currency_code')
                ->get();

            foreach ($cyclePayments as $row) {
                $code = strtoupper(trim((string) $row->currency_code));
                if ($code !== '') {
                    $cashBoxes[$code] = round((float) $row->total_original, 2);
                }
            }

            $salesByCurrency = ['SAR' => 0.0, 'YER' => 0.0];
            $roundingDiffTotal = 0.0;
            $cycleSales = Invoice::query()
                ->where('settlement_cycle_id', $openCycle->id)
                ->selectRaw('currency_code, COALESCE(SUM(grand_total_base), 0) as total_amount, COALESCE(SUM(rounding_diff_yer), 0) as total_rounding_diff_yer')
                ->groupBy('currency_code')
                ->get();

            foreach ($cycleSales as $row) {
                $code = strtoupper(trim((string) $row->currency_code)) ?: 'SAR';
                $salesByCurrency[$code] = round((float) $row->total_amount, 2);
                $roundingDiffTotal += (float) $row->total_rounding_diff_yer;
            }

            $custodiesByCurrency = ['SAR' => 0.0, 'YER' => 0.0];
            $cycleCustodies = Custody::query()
                ->where('settlement_cycle_id', $openCycle->id)
                ->selectRaw('currency_code, COALESCE(SUM(calculated_total), 0) as total_amount')
                ->groupBy('currency_code')
                ->get();

            foreach ($cycleCustodies as $row) {
                $code = strtoupper(trim((string) $row->currency_code)) ?: 'SAR';
                $custodiesByCurrency[$code] = round((float) $row->total_amount, 2);
            }

            $openCycle->setAttribute('expected_cash_by_currency', $cashBoxes);
            $openCycle->setAttribute('sales_by_currency', $salesByCurrency);
            $openCycle->setAttribute('custodies_by_currency', $custodiesByCurrency);
            $openCycle->setAttribute('total_rounding_diff_yer', round($roundingDiffTotal, 2));
        }

        $currencies = Currency::query()
            ->select([
                'code',
                'name_ar',
                'symbol',
                'is_base',
                'exchange_rate',
                'rate_mode',
                'is_active',
                'updated_at',
            ])
            ->where('is_active', true)
            ->orderByDesc('is_base')
            ->orderBy('code')
            ->get();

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
            ->where('is_active', true)
            ->with([
                'clearanceDiscounts' => function ($query) use ($distributor, $now): void {
                    $query->select([
                        'id',
                        'product_id',
                        'distributor_id',
                        'clearance_carton_price',
                        'max_base_units',
                        'used_base_units',
                        'starts_at',
                        'ends_at',
                    ])
                        ->where('is_active', true)
                        ->whereColumn('used_base_units', '<', 'max_base_units')
                        ->where('starts_at', '<=', $now)
                        ->where(function ($sub) use ($distributor): void {
                            $sub->whereNull('distributor_id')
                                ->orWhere('distributor_id', $distributor->id);
                        })
                        ->where(function ($sub) use ($now): void {
                            $sub->whereNull('ends_at')
                                ->orWhere('ends_at', '>=', $now);
                        })
                        ->orderBy('id');
                },
            ])
            ->orderBy('id')
            ->get();

        $distributorClearancesByProduct = DistributorProductClearance::query()
            ->activeAvailable()
            ->where('distributor_id', $distributor->id)
            ->orderByDesc('id')
            ->get()
            ->keyBy('product_id');

        foreach ($products as $product) {
            /** @var DistributorProductClearance|null $distClearance */
            $distClearance = $distributorClearancesByProduct->get($product->id);
            if ($distClearance !== null) {
                $product->setAttribute('effective_is_clearance_active', true);
                $product->setAttribute('effective_clearance_carton_price', number_format((float) $distClearance->clearance_price, 2, '.', ''));
                $product->setAttribute('clearance_scope', 'distributor');
                $product->setAttribute('clearance_max_cartons', (int) $distClearance->max_cartons);
                $product->setAttribute('clearance_remaining_cartons', $distClearance->remainingCartons());
                $product->setAttribute('clearance_reason', $distClearance->reason);
            } else {
                $globalClearance = $product->clearanceDiscounts->first();
                if ($globalClearance !== null) {
                    $unitsPerCarton = max(1, (int) $product->units_per_carton);
                    $remainingCartons = (int) floor($globalClearance->remainingBaseUnits() / $unitsPerCarton);
                    $maxCartons = (int) floor(((int) $globalClearance->max_base_units) / $unitsPerCarton);

                    $product->setAttribute('effective_is_clearance_active', true);
                    $product->setAttribute('effective_clearance_carton_price', number_format((float) $globalClearance->clearance_carton_price, 2, '.', ''));
                    $product->setAttribute('clearance_scope', $globalClearance->distributor_id !== null ? 'distributor' : 'global');
                    $product->setAttribute('clearance_max_cartons', $maxCartons > 0 ? $maxCartons : null);
                    $product->setAttribute('clearance_remaining_cartons', $maxCartons > 0 ? $remainingCartons : null);
                    $product->setAttribute('clearance_reason', null);
                } else {
                    $product->setAttribute('effective_is_clearance_active', false);
                    $product->setAttribute('effective_clearance_carton_price', null);
                    $product->setAttribute('clearance_scope', null);
                    $product->setAttribute('clearance_max_cartons', null);
                    $product->setAttribute('clearance_remaining_cartons', null);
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
                'balance_yer',
                'credit_limit',
                'last_transaction_at',
            ])
            ->where('is_active', true)
            ->orderBy('name', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $customersById = $customers->keyBy('id');
        foreach ($customers as $customer) {
            $customer->setRelation('region', $regionsById->get($customer->region_id));
            $customer->setAttribute('ledger_total_debit', 0.0);
            $customer->setAttribute('ledger_total_credit', 0.0);
            $customer->setRelation('ledgerEntries', new EloquentCollection);
        }

        $this->attachRecentLedgerSnapshots($customers, $customersById, $productsById, $currenciesByCode, $distributor, $assignedRegionIds);

        return new BootstrapResource([
            'server_time' => $now->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            'rates_version' => $ratesVersion,
            'distributor' => $distributor,
            'settlement_cycle' => $openCycle,
            'currencies' => $currencies,
            'regions' => $regions,
            'categories' => $categories,
            'products' => $products,
            'van_stocks' => $vanStocks,
            'customers' => $customers,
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
                inv.id AS _inv_id, inv.client_uuid AS _inv_client_uuid, inv.invoice_number AS _inv_invoice_number,
                inv.distributor_id AS _inv_distributor_id, inv.customer_id AS _inv_customer_id,
                inv.settlement_cycle_id AS _inv_settlement_cycle_id, inv.payment_type AS _inv_payment_type,
                inv.currency_code AS _inv_currency_code, inv.payment_currency_code AS _inv_payment_currency_code,
                inv.exchange_rate AS _inv_exchange_rate, inv.exchange_rate_used AS _inv_exchange_rate_used,
                inv.subtotal_base AS _inv_subtotal_base, inv.discount_total_base AS _inv_discount_total_base,
                inv.grand_total_original AS _inv_grand_total_original, inv.grand_total_base AS _inv_grand_total_base,
                inv.paid_amount_original AS _inv_paid_amount_original, inv.rounding_diff_yer AS _inv_rounding_diff_yer,
                inv.paid_amount_base AS _inv_paid_amount_base,
                inv.remaining_credit_base AS _inv_remaining_credit_base, inv.print_count AS _inv_print_count,
                inv.reprint_count AS _inv_reprint_count, inv.gps_lat AS _inv_gps_lat, inv.gps_lng AS _inv_gps_lng,
                inv.device_created_at AS _inv_device_created_at, inv.synced_at AS _inv_synced_at, inv.created_at AS _inv_created_at,
                pay.id AS _pay_id, pay.client_uuid AS _pay_client_uuid, pay.receipt_number AS _pay_receipt_number,
                pay.distributor_id AS _pay_distributor_id, pay.customer_id AS _pay_customer_id,
                pay.settlement_cycle_id AS _pay_settlement_cycle_id, pay.invoice_id AS _pay_invoice_id,
                pay.currency_code AS _pay_currency_code, pay.target_currency_code AS _pay_target_currency_code,
                pay.exchange_rate AS _pay_exchange_rate,
                pay.amount_original AS _pay_amount_original, pay.amount_base AS _pay_amount_base, pay.amount_sar AS _pay_amount_sar,
                pay.target_amount AS _pay_target_amount,
                pay.note AS _pay_note, pay.print_count AS _pay_print_count,
                pay.device_created_at AS _pay_device_created_at, pay.synced_at AS _pay_synced_at, pay.created_at AS _pay_created_at
            FROM (
                SELECT
                    cle.*,
                    SUM(CASE WHEN cle.account_currency_code = 'SAR' THEN cle.debit ELSE 0 END) OVER (PARTITION BY cle.customer_id) AS customer_total_debit,
                    SUM(CASE WHEN cle.account_currency_code = 'SAR' THEN cle.credit ELSE 0 END) OVER (PARTITION BY cle.customer_id) AS customer_total_credit,
                    ROW_NUMBER() OVER (PARTITION BY cle.customer_id, cle.account_currency_code ORDER BY cle.id DESC) AS row_num
                FROM customer_ledger_entries cle
                INNER JOIN customers c ON c.id = cle.customer_id AND c.is_active = 1 AND c.region_id IN ({$regionIdCsv})
            ) t
            LEFT JOIN invoices inv ON t.entry_type = 'invoice' AND inv.id = t.reference_id
            LEFT JOIN payments pay ON t.entry_type = 'payment' AND pay.id = t.reference_id
            WHERE t.row_num <= 30
            ORDER BY t.customer_id ASC, t.id DESC"
        );

        if ($rows === []) {
            return;
        }

        $invoiceIds = [];
        $invoicesById = [];
        $paymentsById = [];
        $entriesByCustomer = [];

        foreach ($rows as $rowObj) {
            $raw = (array) $rowObj;
            $customerId = (int) $raw['customer_id'];

            if (isset($customersById[$customerId])) {
                $customersById[$customerId]->setAttribute('ledger_total_debit', (float) $raw['customer_total_debit']);
                $customersById[$customerId]->setAttribute('ledger_total_credit', (float) $raw['customer_total_credit']);
            }

            $entryAttrs = [];
            foreach (['id', 'customer_id', 'distributor_id', 'settlement_cycle_id', 'entry_type', 'reference_id', 'currency_code', 'account_currency_code', 'exchange_rate', 'amount_original', 'debit', 'credit', 'balance_after', 'note', 'device_created_at', 'created_at'] as $col) {
                $entryAttrs[$col] = $raw[$col] ?? null;
            }

            /** @var CustomerLedgerEntry $entry */
            $entry = CustomerLedgerEntry::query()->hydrate([$entryAttrs])->first();

            if ($entry->entry_type === 'invoice' && $raw['_inv_id'] !== null) {
                $invId = (int) $raw['_inv_id'];
                if (! isset($invoicesById[$invId])) {
                    $invAttrs = [];
                    foreach ($raw as $k => $v) {
                        if (str_starts_with($k, '_inv_')) {
                            $invAttrs[substr($k, 5)] = $v;
                        }
                    }
                    /** @var Invoice $invoice */
                    $invoice = Invoice::query()->hydrate([$invAttrs])->first();
                    $invoice->setRelation('customer', $customersById->get($invoice->customer_id));
                    if ((int) $invoice->distributor_id === (int) $distributor->id) {
                        $invoice->setRelation('distributor', $distributor);
                    }
                    $invoicesById[$invId] = $invoice;
                    $invoiceIds[] = $invId;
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
                    $payment->setRelation('customer', $customersById->get($payment->customer_id));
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
            } else {
                $entry->setAttribute('resolved_reference_number', null);
            }

            $entriesByCustomer[$customerId][] = $entry;
        }

        if ($invoiceIds !== []) {
            $items = InvoiceItem::query()
                ->whereIn('invoice_id', array_values(array_unique($invoiceIds)))
                ->orderBy('id')
                ->get();

            $missingProductIds = $items->pluck('product_id')->diff($productsById->keys())->unique()->values();
            if ($missingProductIds->isNotEmpty()) {
                Product::query()
                    ->select(['id', 'name', 'small_unit_name', 'large_unit_name', 'major_unit_name', 'units_per_carton', 'is_carton_only', 'small_unit_price', 'carton_price', 'currency_code'])
                    ->whereIn('id', $missingProductIds)
                    ->get()
                    ->each(fn (Product $p) => $productsById->put($p->id, $p));
            }

            $groupedItems = $items
                ->each(function (InvoiceItem $item) use ($productsById): void {
                    $item->setRelation('product', $productsById->get($item->product_id));
                })
                ->groupBy('invoice_id');

            foreach ($invoicesById as $invId => $invoice) {
                $invoice->setRelation('items', $groupedItems->get($invId, new EloquentCollection));
            }
        }

        foreach ($entriesByCustomer as $customerId => $list) {
            if (isset($customersById[$customerId])) {
                $customersById[$customerId]->setRelation('ledgerEntries', new EloquentCollection($list));
            }
        }
    }
}
