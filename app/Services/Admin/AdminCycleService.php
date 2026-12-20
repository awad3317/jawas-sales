<?php

namespace App\Services\Admin;

use App\Exceptions\DomainValidationException;
use App\Models\AdminSyncLog;
use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\Custody;
use App\Models\Customer;
use App\Models\CycleCashBox;
use App\Models\DistributorProductClearance;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SalesReturn;
use App\Models\SettlementCycle;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VanStock;
use App\Services\CurrencyExchangeService;
use App\Services\SalesReturnService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminCycleService
{
    /**
     * Return all open cycles + latest 30 closed cycles for the offline bootstrap snapshot.
     *
     * @return list<array<string, mixed>>
     */
    public function listBootstrapCycles(): array
    {
        $openCycles = SettlementCycle::query()
            ->with([
                'distributor:id,name,phone,region_id',
                'distributor.assignedRegions:id,name',
                'openedBy:id,name',
                'closedBy:id,name',
                'closedByUser:id,name',
            ])
            ->where('status', 'open')
            ->orderByDesc('id')
            ->get();

        $closedCycles = SettlementCycle::query()
            ->with([
                'distributor:id,name,phone,region_id',
                'distributor.assignedRegions:id,name',
                'openedBy:id,name',
                'closedBy:id,name',
                'closedByUser:id,name',
            ])
            ->where('status', 'closed')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return $this->formatCycleSummaries($openCycles->concat($closedCycles)->values(), now('Asia/Aden'));
    }

    /**
     * List settlement cycles with optional status and distributor filters.
     *
     * @return list<array<string, mixed>>
     */
    public function listCycles(?string $status = null, ?int $distributorId = null): array
    {
        $query = SettlementCycle::query()
            ->with([
                'distributor:id,name,phone,region_id',
                'distributor.assignedRegions:id,name',
                'openedBy:id,name',
                'closedBy:id,name',
                'closedByUser:id,name',
            ])
            ->when(in_array($status, ['open', 'closed'], true), fn ($q) => $q->where('status', $status))
            ->when($distributorId !== null && $distributorId > 0, fn ($q) => $q->where('distributor_id', $distributorId))
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('id')
            ->limit(100);

        return $this->formatCycleSummaries($query->get(), now('Asia/Aden'));
    }

    /**
     * Load complete audit sheet for a single cycle (custodies, van stocks, financials, currency breakdown).
     *
     * @return array<string, mixed>
     */
    public function getCycleAuditDetail(SettlementCycle $cycle): array
    {
        $now = now('Asia/Aden');

        $cycle->loadMissing([
            'distributor:id,name,phone,region_id',
            'distributor.assignedRegions:id,name',
            'openedBy:id,name',
            'closedBy:id,name',
            'closedByUser:id,name',
            'carriedOverFromCycle:id,opened_at,closed_at,remaining_stock_value_yer,remaining_stock_snapshot',
        ]);

        $summary = $this->formatCycleSummaries(collect([$cycle]), $now)[0];

        $custodies = Custody::query()
            ->with(['items.product:id,sku,major_unit_name,name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,currency_code'])
            ->where('settlement_cycle_id', $cycle->id)
            ->orderByDesc('device_created_at')
            ->orderByDesc('id')
            ->get();

        $formattedCustodies = $custodies->map(static function (Custody $custody): array {
            $paperTotal = round((float) $custody->paper_invoice_total, 2);
            $calcTotal = round((float) $custody->calculated_total, 2);
            $custodyCurrency = strtoupper(trim((string) ($custody->currency_code ?: 'SAR')));

            return [
                'id' => (int) $custody->id,
                'currency_code' => $custodyCurrency,
                'paper_invoice_number' => (string) $custody->paper_invoice_number,
                'paper_invoice_total' => $paperTotal,
                'calculated_total' => $calcTotal,
                'variance_amount' => round($calcTotal - $paperTotal, 2),
                'is_matched' => (bool) $custody->is_matched,
                'paper_photo_path' => $custody->paper_photo_path,
                'paper_photo_url' => $custody->paper_photo_path
                    ? "/api/v1/admin/custodies/{$custody->id}/photo"
                    : null,
                'device_created_at' => $custody->device_created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
                'items' => $custody->items->map(static function ($item) use ($custodyCurrency): array {
                    $product = $item->product;
                    $majorUnit = $product !== null ? $product->majorUnitName() : 'كرتون';

                    return [
                        'id' => (int) $item->id,
                        'product_id' => (int) $item->product_id,
                        'product_name' => $product?->name ?? "صنف #{$item->product_id}",
                        'currency_code' => strtoupper(trim((string) ($product?->currency_code ?: $custodyCurrency))),
                        'major_unit_name' => $majorUnit,
                        'small_unit_name' => $product?->small_unit_name ?? 'باكت',
                        'large_unit_name' => $majorUnit,
                        'units_per_carton' => max(1, (int) ($product?->units_per_carton ?? 1)),
                        'is_carton_only' => $product !== null ? $product->isCartonOnly() : ((int) ($product?->units_per_carton ?? 1) === 1),
                        'cartons_qty' => (int) $item->cartons_qty,
                        'small_units_qty' => (int) $item->small_units_qty,
                        'base_units_qty' => (int) $item->base_units_qty,
                        'line_total' => round((float) $item->line_total, 2),
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        $vanStocks = $this->resolveCycleVanStocks($cycle);

        $invoices = Invoice::query()
            ->with([
                'customer:id,name,phone,region_id,address,current_balance',
                'customer.region:id,name',
                'customerAccount:id,customer_id,currency_code',
                'distributor:id,name',
                'items.product:id,name,sku,major_unit_name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code',
            ])
            ->where('settlement_cycle_id', $cycle->id)
            ->orderByDesc('id')
            ->get();

        $payments = Payment::query()
            ->with([
                'customer:id,name,phone,region_id,address,current_balance',
                'customer.region:id,name',
                'customerAccount:id,customer_id,currency_code',
                'distributor:id,name',
                'currency:code,name_ar,symbol',
                'invoice:id,invoice_number',
            ])
            ->where('settlement_cycle_id', $cycle->id)
            ->orderByDesc('id')
            ->get();

        /** @var AdminTransactionService $txService */
        $txService = app(AdminTransactionService::class);
        $formattedInvoices = $invoices->map(function (Invoice $inv) use ($txService, $now): array {
            $base = $txService->formatInvoiceItem($inv, $now);
            $summaryParts = [];
            foreach ($base['items'] as $it) {
                $qtyParts = [];
                $major = (string) ($it['major_unit_name'] ?? $it['large_unit_name'] ?? 'كرتون');
                $small = (string) ($it['small_unit_name'] ?? 'باكت');
                if ((int) ($it['cartons_qty'] ?? 0) > 0) {
                    $qtyParts[] = "{$it['cartons_qty']} {$major}";
                }
                if ((int) ($it['small_units_qty'] ?? 0) > 0) {
                    $qtyParts[] = "{$it['small_units_qty']} {$small}";
                }
                $summaryParts[] = $it['product_name'].($qtyParts !== [] ? ' ('.implode(' + ', $qtyParts).')' : '');
            }
            $base['items_summary'] = implode('، ', $summaryParts);
            $base['created_at'] = $base['issued_at'];

            return $base;
        })->values()->all();

        $formattedPayments = $payments->map(function (Payment $pay) use ($txService, $now): array {
            $base = $txService->formatPaymentItem($pay, $now);
            $base['collected_by_type'] = $pay->distributor_id === null ? 'office' : 'distributor';
            $base['created_at'] = $base['paid_at'];

            return $base;
        })->values()->all();

        $salesReturns = SalesReturn::query()
            ->with([
                'invoice:id,invoice_number',
                'customer:id,name',
                'distributor:id,name',
                'items.product:id,name,major_unit_name,large_unit_name,small_unit_name,units_per_carton,is_carton_only,currency_code',
            ])
            ->where('cycle_id', $cycle->id)
            ->orderByDesc('returned_at')
            ->orderByDesc('id')
            ->get();

        $formattedReturns = $salesReturns
            ->map(static fn (SalesReturn $ret): array => SalesReturnService::formatReturnSummary($ret))
            ->values()
            ->all();

        $returnsSummary = $summary['returns_summary'];

        $currencyBuckets = $this->buildCurrencyBreakdown($invoices, $payments);

        $cashSalesYer = round((float) $invoices->sum('paid_amount_base'), 2);
        $creditSalesYer = round((float) $invoices->sum('remaining_credit_base'), 2);
        $debtCollectionsYer = round((float) $payments->whereNull('invoice_id')->sum('amount_base'), 2);
        $totalCustodiesYer = round((float) $custodies->sum('calculated_total'), 2);
        $carriedOverInValueYer = $cycle->carriedOverFromCycle !== null
            ? round((float) $cycle->carriedOverFromCycle->remaining_stock_value_yer, 2)
            : 0.0;
        $remainingVanValueYer = round(collect($vanStocks)->sum(fn (array $item): float => (float) ($item['estimated_value_yer'] ?? 0)), 2);

        $custodiesByCurrencyMap = [];
        foreach ($custodies as $cus) {
            $cusCurr = strtoupper(trim((string) ($cus->currency_code ?: 'SAR')));
            $custodiesByCurrencyMap[$cusCurr] = ($custodiesByCurrencyMap[$cusCurr] ?? 0.0) + (float) $cus->calculated_total;
        }
        $custodiesByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($custodiesByCurrencyMap);

        $carriedOverByCurrency = [];
        $carriedOverFromInfo = null;
        if ($cycle->carriedOverFromCycle !== null) {
            $sourceCycle = $cycle->carriedOverFromCycle;
            $sourceItems = is_array($sourceCycle->remaining_stock_snapshot) ? $sourceCycle->remaining_stock_snapshot : [];
            $sourceItems = $this->hydrateSnapshotCurrencies($sourceItems);
            $carriedMap = [];
            foreach ($sourceItems as $sItem) {
                $sCurr = strtoupper(trim((string) ($sItem['currency_code'] ?? 'SAR')));
                $sVal = (float) ($sItem['estimated_value'] ?? $sItem['estimated_value_yer'] ?? 0.0);
                $carriedMap[$sCurr] = ($carriedMap[$sCurr] ?? 0.0) + $sVal;
            }
            $carriedOverByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($carriedMap);
            $carriedOverFromInfo = [
                'cycle_id' => (int) $sourceCycle->id,
                'closed_at' => $sourceCycle->closed_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
                'value_yer' => round((float) $sourceCycle->remaining_stock_value_yer, 2),
                'value_by_currency' => $carriedOverByCurrency,
                'items' => $sourceItems,
            ];
        }

        $totalStockChargedByCurrency = CurrencyExchangeService::mergeCurrencyTotals($custodiesByCurrency, $carriedOverByCurrency);

        $remainingStockMap = [];
        foreach ($vanStocks as $vsItem) {
            $vsCurr = strtoupper(trim((string) ($vsItem['currency_code'] ?? 'SAR')));
            $vsVal = (float) ($vsItem['estimated_value'] ?? $vsItem['estimated_value_yer'] ?? 0.0);
            $remainingStockMap[$vsCurr] = ($remainingStockMap[$vsCurr] ?? 0.0) + $vsVal;
        }
        $remainingStockValueByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($remainingStockMap);

        return [
            'cycle' => $summary,
            'custodies' => $formattedCustodies,
            'van_stocks' => $vanStocks,
            'remaining_stock' => $vanStocks,
            'invoices' => $formattedInvoices,
            'payments' => $formattedPayments,
            'sales_returns' => $formattedReturns,
            'returns_count' => $returnsSummary['returns_count'],
            'credit_returns_by_currency' => $returnsSummary['credit_returns_by_currency'],
            'cash_returns_by_currency' => $returnsSummary['cash_returns_by_currency'],
            'total_returns_by_currency' => $returnsSummary['total_returns_by_currency'],
            'returns_summary' => $returnsSummary,
            'carried_over_from_cycle' => $carriedOverFromInfo,
            'remaining_stock_action' => (string) ($cycle->remaining_stock_action ?? 'none'),
            'remaining_stock_value_yer' => round((float) ($cycle->remaining_stock_value_yer ?? 0), 2),
            'remaining_stock_value_by_currency' => $remainingStockValueByCurrency,
            'remaining_stock_snapshot' => is_array($cycle->remaining_stock_snapshot) ? $cycle->remaining_stock_snapshot : [],
            'carried_over_to_cycle_id' => $cycle->carried_over_to_cycle_id !== null ? (int) $cycle->carried_over_to_cycle_id : null,
            'sales_by_currency' => $summary['sales_by_currency'],
            'cash_sales_by_currency' => $summary['cash_sales_by_currency'],
            'credit_sales_by_currency' => $summary['credit_sales_by_currency'],
            'collections_by_currency' => $summary['collections_by_currency'],
            'collection_counts_by_currency' => $summary['collection_counts_by_currency'],
            'expected_cash_by_currency' => $summary['expected_cash_by_currency'],
            'actual_cash_by_currency' => $summary['actual_cash_by_currency'],
            'cash_variance_by_currency' => $summary['cash_variance_by_currency'],
            'custodies_by_currency' => $custodiesByCurrency,
            'carried_over_by_currency' => $carriedOverByCurrency,
            'stock_charged_by_currency' => $totalStockChargedByCurrency,
            'inventory_reconciliation' => [
                'total_received_custodies_yer' => $totalCustodiesYer,
                'total_received_custodies_by_currency' => $custodiesByCurrency,
                'carried_over_in_value_yer' => $carriedOverInValueYer,
                'carried_over_in_by_currency' => $carriedOverByCurrency,
                'total_stock_charged_yer' => round($totalCustodiesYer + $carriedOverInValueYer, 2),
                'total_stock_charged_by_currency' => $totalStockChargedByCurrency,
                'total_sales_yer' => $summary['total_sales_yer'],
                'total_sales_by_currency' => $summary['sales_by_currency'],
                'remaining_van_stock_value_yer' => $remainingVanValueYer,
                'remaining_van_stock_value_by_currency' => $remainingStockValueByCurrency,
            ],
            'financial_summary' => [
                'total_custodies_value_yer' => $totalCustodiesYer,
                'custodies_by_currency' => $custodiesByCurrency,
                'total_sales_yer' => $summary['total_sales_yer'],
                'sales_by_currency' => $summary['sales_by_currency'],
                'cash_sales_yer' => $cashSalesYer,
                'cash_sales_by_currency' => $summary['cash_sales_by_currency'],
                'credit_sales_yer' => $creditSalesYer,
                'credit_sales_by_currency' => $summary['credit_sales_by_currency'],
                'payments_collected_yer' => $summary['total_collections_yer'],
                'collections_by_currency' => $summary['collections_by_currency'],
                'collection_counts_by_currency' => $summary['collection_counts_by_currency'],
                'debt_collections_yer' => $debtCollectionsYer,
                'expected_cash_yer' => $summary['expected_cash_yer'],
                'expected_cash_by_currency' => $summary['expected_cash_by_currency'],
                'actual_cash_yer' => $summary['actual_cash_yer'],
                'actual_cash_by_currency' => $summary['actual_cash_by_currency'],
                'cash_variance_yer' => $summary['cash_variance_yer'],
                'cash_variance_by_currency' => $summary['cash_variance_by_currency'],
                'returns_count' => $returnsSummary['returns_count'],
                'credit_returns_yer' => $returnsSummary['credit_returns_base'],
                'cash_returns_yer' => $returnsSummary['cash_returns_base'],
                'total_returns_yer' => $returnsSummary['total_returns_base'],
                'credit_returns_by_currency' => $returnsSummary['credit_returns_by_currency'],
                'cash_returns_by_currency' => $returnsSummary['cash_returns_by_currency'],
                'total_returns_by_currency' => $returnsSummary['total_returns_by_currency'],
                'cash_boxes' => $summary['cash_boxes'],
                'currency_breakdown' => $currencyBuckets,
            ],
            'cash_boxes' => $summary['cash_boxes'],
            'recent_invoices' => array_slice($formattedInvoices, 0, 30),
            'recent_payments' => array_slice($formattedPayments, 0, 30),
        ];
    }

    /**
     * Idempotently open a new settlement cycle for an active distributor with no existing open cycle.
     *
     * @param  array<string, mixed>  $data
     * @return array{cycle: array<string, mixed>, created: bool}
     */
    public function openCycle(User $admin, array $data): array
    {
        $clientUuid = isset($data['client_uuid']) && trim((string) $data['client_uuid']) !== ''
            ? strtolower(trim((string) $data['client_uuid']))
            : null;

        return DB::transaction(function () use ($admin, $data, $clientUuid): array {
            if ($clientUuid !== null) {
                $existingLog = AdminSyncLog::query()
                    ->where('client_uuid', $clientUuid)
                    ->lockForUpdate()
                    ->first();

                if ($existingLog !== null && $existingLog->entity_id !== null) {
                    $existingCycle = SettlementCycle::query()
                        ->with([
                            'distributor:id,name,phone,region_id',
                            'distributor.assignedRegions:id,name',
                            'closedByUser:id,name',
                        ])
                        ->find($existingLog->entity_id);

                    if ($existingCycle !== null) {
                        return [
                            'cycle' => $this->formatCycleSummaries(collect([$existingCycle]), now('Asia/Aden'))[0],
                            'created' => false,
                        ];
                    }
                }
            }

            /** @var User|null $distributor */
            $distributor = User::query()
                ->whereKey((int) $data['distributor_id'])
                ->lockForUpdate()
                ->first();

            if ($distributor === null || $distributor->role !== 'distributor' || ! (bool) $distributor->is_active) {
                throw DomainValidationException::withMessage(
                    'distributor_id',
                    'الموزع غير موجود أو حسابه معطّل حالياً.'
                );
            }

            $hasActiveAssignedRegions = $distributor->assignedRegions()
                ->where('regions.is_active', true)
                ->exists();

            if (! $hasActiveAssignedRegions) {
                throw DomainValidationException::withMessage(
                    'distributor_id',
                    'لا يمكن فتح دورة لهذا الموزع قبل تعيين خط سير (منطقة) له أولاً.'
                );
            }

            $alreadyOpen = SettlementCycle::query()
                ->where('distributor_id', $distributor->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->exists();

            if ($alreadyOpen) {
                throw DomainValidationException::withMessage(
                    'distributor_id',
                    'توجد دورة تصفية مفتوحة بالفعل لهذا الموزع ولا يمكن فتح أكثر من دورة في نفس الوقت.'
                );
            }

            $now = now('Asia/Aden');
            $openedAt = ! empty($data['device_created_at']) ? $this->parseTimestamp($data['device_created_at']) : $now;
            $notes = isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null;

            /** @var SettlementCycle|null $pendingCarryoverCycle */
            $pendingCarryoverCycle = SettlementCycle::query()
                ->where('distributor_id', $distributor->id)
                ->where('status', 'closed')
                ->where('remaining_stock_action', 'carry_over')
                ->whereNull('carried_over_to_cycle_id')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $cycle = SettlementCycle::query()->create([
                'distributor_id' => $distributor->id,
                'opened_by' => $admin->id,
                'status' => 'open',
                'opened_at' => $openedAt,
                'expected_cash' => '0.00',
                'received_cash' => '0.00',
                'cash_variance' => '0.00',
                'carried_over_from_cycle_id' => $pendingCarryoverCycle?->id,
                'notes' => $notes,
            ]);

            if ($pendingCarryoverCycle !== null) {
                $carryItems = is_array($pendingCarryoverCycle->remaining_stock_snapshot)
                    ? $pendingCarryoverCycle->remaining_stock_snapshot
                    : [];

                foreach ($carryItems as $carryItem) {
                    $productId = (int) ($carryItem['product_id'] ?? 0);
                    $qty = (int) ($carryItem['total_small_units'] ?? $carryItem['quantity_base_units'] ?? 0);
                    if ($productId <= 0 || $qty <= 0) {
                        continue;
                    }

                    /** @var VanStock|null $existingStock */
                    $existingStock = VanStock::query()
                        ->where('distributor_id', $distributor->id)
                        ->where('product_id', $productId)
                        ->lockForUpdate()
                        ->first();

                    if ($existingStock !== null) {
                        $newBalance = (int) $existingStock->quantity_base_units + $qty;
                        $existingStock->update([
                            'quantity_base_units' => $newBalance,
                            'updated_at' => $now,
                        ]);
                    } else {
                        $newBalance = $qty;
                        VanStock::query()->create([
                            'distributor_id' => $distributor->id,
                            'product_id' => $productId,
                            'quantity_base_units' => $newBalance,
                            'updated_at' => $now,
                        ]);
                    }

                    StockMovement::query()->create([
                        'distributor_id' => $distributor->id,
                        'product_id' => $productId,
                        'settlement_cycle_id' => $cycle->id,
                        'movement_type' => 'settlement_carryover',
                        'reference_type' => 'settlement_cycle_carryover_in',
                        'reference_id' => $pendingCarryoverCycle->id,
                        'quantity_change' => $qty,
                        'balance_after' => $newBalance,
                        'device_created_at' => $openedAt,
                        'created_at' => $now,
                    ]);
                }

                $pendingCarryoverCycle->update([
                    'carried_over_to_cycle_id' => $cycle->id,
                ]);

                AuditLog::query()->create([
                    'user_id' => $admin->id,
                    'action' => 'cycle_stock_carried_over',
                    'entity_type' => 'SettlementCycle',
                    'entity_id' => $cycle->id,
                    'old_values' => ['from_cycle_id' => $pendingCarryoverCycle->id],
                    'new_values' => [
                        'to_cycle_id' => $cycle->id,
                        'from_cycle_id' => $pendingCarryoverCycle->id,
                        'value_yer' => round((float) $pendingCarryoverCycle->remaining_stock_value_yer, 2),
                        'items_count' => count($carryItems),
                        'summary' => 'ترحيل مخزون بقيمة '.number_format((float) $pendingCarryoverCycle->remaining_stock_value_yer, 2)." ر.ي تلقائياً من الدورة #{$pendingCarryoverCycle->id} إلى الدورة #{$cycle->id}",
                    ],
                    'is_red_flag' => false,
                    'device_created_at' => $openedAt,
                    'created_at' => $now,
                ]);
            }

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'cycle_opened',
                'entity_type' => 'SettlementCycle',
                'entity_id' => $cycle->id,
                'old_values' => null,
                'new_values' => [
                    'distributor_id' => $distributor->id,
                    'distributor_name' => $distributor->name,
                    'carried_over_from_cycle_id' => $pendingCarryoverCycle?->id,
                    'notes' => $notes,
                    'summary' => "فتح دورة تصفية جديدة (#{$cycle->id}) للموزع: {$distributor->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $openedAt,
                'created_at' => $now,
            ]);

            if ($clientUuid !== null) {
                AdminSyncLog::query()->create([
                    'client_uuid' => $clientUuid,
                    'admin_id' => $admin->id,
                    'action_type' => 'cycle.open',
                    'entity_id' => $cycle->id,
                    'result_payload' => [
                        'cycle_id' => $cycle->id,
                        'distributor_id' => $distributor->id,
                    ],
                    'device_created_at' => $openedAt,
                ]);
            }

            $cycle->load([
                'distributor:id,name,phone,region_id',
                'distributor.assignedRegions:id,name',
                'openedBy:id,name',
                'closedBy:id,name',
                'closedByUser:id,name',
            ]);

            return [
                'cycle' => $this->formatCycleSummaries(collect([$cycle]), $now)[0],
                'created' => true,
            ];
        });
    }

    /**
     * Execute strictly online-only final cycle settlement & closure inside an atomic transaction.
     *
     * @param  array{
     *     actual_cash_yer: float|int|string,
     *     remaining_stock_action?: ?string,
     *     open_next_cycle_immediately?: mixed,
     *     notes?: ?string
     * }  $data
     * @return array<string, mixed>
     */
    public function closeCycle(User $admin, SettlementCycle $cycle, array $data): array
    {
        $txResult = DB::transaction(function () use ($admin, $cycle, $data): array {
            /** @var SettlementCycle $lockedCycle */
            $lockedCycle = SettlementCycle::query()
                ->whereKey($cycle->id)
                ->with('distributor:id,name,is_active')
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedCycle->status !== 'open') {
                throw DomainValidationException::withMessage('status', 'هذه الدورة مغلقة ومصفّاة مسبقاً.');
            }

            $now = now('Asia/Aden');

            // Recompute authoritative financials inside the lock (zero double counting)
            $invoicePaidSum = (float) Invoice::query()
                ->where('settlement_cycle_id', $lockedCycle->id)
                ->sum('paid_amount_base');
            $linkedPaymentsSum = (float) Payment::query()
                ->where('settlement_cycle_id', $lockedCycle->id)
                ->whereNotNull('invoice_id')
                ->sum('amount_base');
            $standalonePaymentsSum = (float) Payment::query()
                ->where('settlement_cycle_id', $lockedCycle->id)
                ->whereNull('invoice_id')
                ->sum('amount_base');
            $cashReturnsBaseSum = (float) SalesReturn::query()
                ->where('cycle_id', $lockedCycle->id)
                ->where('settlement_type', 'cash')
                ->sum('total_amount_base');

            $expectedCashYer = round(max($invoicePaidSum, $linkedPaymentsSum) + $standalonePaymentsSum - $cashReturnsBaseSum, 2);

            /** @var CurrencyExchangeService $exchangeService */
            $exchangeService = app(CurrencyExchangeService::class);
            $cyclePayments = Payment::query()
                ->where('settlement_cycle_id', $lockedCycle->id)
                ->get(['paid_currency_code', 'currency_code', 'paid_amount', 'amount_original']);

            $expectedByCurrency = [];
            foreach ($cyclePayments as $cyclePay) {
                $boxCode = strtoupper(trim((string) ($cyclePay->paid_currency_code ?: $cyclePay->currency_code ?: 'YER')));
                $boxAmt = round((float) ($cyclePay->paid_amount ?? $cyclePay->amount_original ?? 0.0), 2);
                $expectedByCurrency[$boxCode] = round(($expectedByCurrency[$boxCode] ?? 0.0) + $boxAmt, 2);
            }

            $cycleCashReturns = SalesReturn::query()
                ->where('cycle_id', $lockedCycle->id)
                ->where('settlement_type', 'cash')
                ->get(['currency_code', 'total_amount']);

            foreach ($cycleCashReturns as $cashRet) {
                $retCode = strtoupper(trim((string) ($cashRet->currency_code ?: 'SAR')));
                $retAmt = round((float) $cashRet->total_amount, 2);
                $expectedByCurrency[$retCode] = round(($expectedByCurrency[$retCode] ?? 0.0) - $retAmt, 2);
            }

            $existingBoxes = CycleCashBox::query()
                ->where('settlement_cycle_id', $lockedCycle->id)
                ->lockForUpdate()
                ->get()
                ->keyBy(static fn (CycleCashBox $box): string => strtoupper(trim((string) $box->currency_code)));

            $deliveredMap = [];
            $hasDeliveredBoxes = is_array($data['delivered_cash_boxes'] ?? null) && $data['delivered_cash_boxes'] !== [];
            if ($hasDeliveredBoxes) {
                foreach ($data['delivered_cash_boxes'] as $boxInput) {
                    $code = strtoupper(trim((string) ($boxInput['currency_code'] ?? '')));
                    if ($code === '') {
                        continue;
                    }
                    $exchangeService->getBaseRate($code);
                    $deliveredMap[$code] = round((float) ($boxInput['delivered_amount'] ?? 0.0), 2);
                }
            }

            $allBoxCurrencies = array_values(array_unique(array_merge(
                $existingBoxes->keys()->all(),
                array_keys($expectedByCurrency),
                array_keys($deliveredMap)
            )));

            $boxVarianceDetected = false;
            $boxesAuditSummary = [];
            $computedDeliveredYer = 0.0;

            foreach ($allBoxCurrencies as $boxCurr) {
                $boxExpected = round((float) ($expectedByCurrency[$boxCurr] ?? ($existingBoxes->get($boxCurr)?->expected_amount ?? 0.0)), 2);

                if ($hasDeliveredBoxes) {
                    $boxDelivered = round((float) ($deliveredMap[$boxCurr] ?? 0.0), 2);
                    if ($boxDelivered < 0.0 && $boxExpected >= 0.0) {
                        throw DomainValidationException::withMessage(
                            'delivered_cash_boxes',
                            "المبلغ المُسلّم لصندوق عملة {$boxCurr} لا يمكن أن يكون بالسالب."
                        );
                    }
                    if ($boxDelivered > 0.0 && $boxExpected < 0.0) {
                        throw DomainValidationException::withMessage(
                            'delivered_cash_boxes',
                            "صندوق عملة {$boxCurr} يحمل رصيداً سالباً سابقاً؛ أدخل قيمة التسوية المصروفة بالسالب أو صفراً."
                        );
                    }
                    $computedDeliveredYer = round($computedDeliveredYer + ($boxDelivered * $exchangeService->getBaseRate($boxCurr)), 2);
                } elseif (count($allBoxCurrencies) === 1 && $boxCurr === 'YER' && isset($data['actual_cash_yer'])) {
                    $boxDelivered = round((float) $data['actual_cash_yer'], 2);
                    if ($boxDelivered < 0.0 && $boxExpected >= 0.0) {
                        throw DomainValidationException::withMessage(
                            'actual_cash_yer',
                            'مبلغ النقد الفعلي لا يمكن أن يكون بالسالب.'
                        );
                    }
                } else {
                    $boxDelivered = round((float) ($existingBoxes->get($boxCurr)?->delivered_amount ?? 0.0), 2);
                }

                if ($hasDeliveredBoxes && abs($boxDelivered - $boxExpected) > 0.009) {
                    $boxVarianceDetected = true;
                }

                $existingBox = $existingBoxes->get($boxCurr);
                if ($existingBox === null) {
                    CycleCashBox::query()->create([
                        'settlement_cycle_id' => $lockedCycle->id,
                        'currency_code' => $boxCurr,
                        'expected_amount' => number_format($boxExpected, 2, '.', ''),
                        'delivered_amount' => number_format($boxDelivered, 2, '.', ''),
                    ]);
                } else {
                    $existingBox->update([
                        'expected_amount' => number_format($boxExpected, 2, '.', ''),
                        'delivered_amount' => number_format($boxDelivered, 2, '.', ''),
                    ]);
                }

                $boxesAuditSummary[] = [
                    'currency_code' => $boxCurr,
                    'expected_amount' => $boxExpected,
                    'delivered_amount' => $boxDelivered,
                    'variance' => round($boxDelivered - $boxExpected, 2),
                ];
            }

            $actualCashYer = ($hasDeliveredBoxes && ! isset($data['actual_cash_yer']))
                ? $computedDeliveredYer
                : round((float) ($data['actual_cash_yer'] ?? $computedDeliveredYer), 2);
            if ($actualCashYer < 0.0 && $expectedCashYer >= 0.0 && ! collect($boxesAuditSummary)->contains(static fn (array $b): bool => (float) $b['expected_amount'] < 0.0)) {
                throw DomainValidationException::withMessage(
                    'actual_cash_yer',
                    'مبلغ النقد الفعلي لا يمكن أن يكون بالسالب.'
                );
            }
            $cashVarianceYer = round($actualCashYer - $expectedCashYer, 2);

            // Inspect remaining van stock with explicit return_to_warehouse vs carry_over resolution
            $vanStocks = VanStock::query()
                ->where('distributor_id', $lockedCycle->distributor_id)
                ->where('quantity_base_units', '>', 0)
                ->with('product:id,sku,major_unit_name,name,units_per_carton,is_carton_only,small_unit_name,large_unit_name,carton_price,small_unit_price,currency_code')
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get();

            $snapshot = $this->buildVanStockSnapshot($vanStocks);
            $hasRemainingStock = $snapshot['items'] !== [];
            $requestedAction = isset($data['remaining_stock_action']) ? trim((string) $data['remaining_stock_action']) : '';
            $openNextImmediately = filter_var($data['open_next_cycle_immediately'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($hasRemainingStock) {
                if (! in_array($requestedAction, ['return_to_warehouse', 'carry_over'], true)) {
                    throw DomainValidationException::withMessage(
                        'remaining_stock_action',
                        'يوجد مخزون متبقٍ في السيارة، يرجى تحديد مصير البضاعة (إرجاع للمستودع أو ترحيل للدورة القادمة).'
                    );
                }
                $stockAction = $requestedAction;
            } else {
                $stockAction = 'none';
            }

            if ($openNextImmediately) {
                if ($stockAction !== 'carry_over') {
                    throw DomainValidationException::withMessage(
                        'open_next_cycle_immediately',
                        'لا يمكن فتح دورة جديدة مباشرة إلا عند اختيار ترحيل المخزون المتبقي.'
                    );
                }
                if (! (bool) ($lockedCycle->distributor?->is_active ?? false)) {
                    throw DomainValidationException::withMessage(
                        'distributor_id',
                        'تعذر فتح الدورة الجديدة تلقائياً لأن حساب الموزع معطّل.'
                    );
                }
            }

            $movementType = $stockAction === 'return_to_warehouse' ? 'return_in' : 'settlement_carryover';
            $movementRefType = $stockAction === 'return_to_warehouse' ? 'settlement_cycle_return' : 'settlement_cycle';

            foreach ($vanStocks as $vanStock) {
                $qty = (int) $vanStock->quantity_base_units;
                if ($qty <= 0) {
                    continue;
                }

                StockMovement::query()->create([
                    'distributor_id' => $lockedCycle->distributor_id,
                    'product_id' => $vanStock->product_id,
                    'settlement_cycle_id' => $lockedCycle->id,
                    'movement_type' => $movementType,
                    'reference_type' => $movementRefType,
                    'reference_id' => $lockedCycle->id,
                    'quantity_change' => -$qty,
                    'balance_after' => 0,
                    'device_created_at' => $now,
                    'created_at' => $now,
                ]);

                $vanStock->update([
                    'quantity_base_units' => 0,
                    'updated_at' => $now,
                ]);
            }

            $notes = isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : $lockedCycle->notes;

            $lockedCycle->update([
                'status' => 'closed',
                'closed_at' => $now,
                'closed_by' => $admin->id,
                'expected_cash' => number_format($expectedCashYer, 2, '.', ''),
                'received_cash' => number_format($actualCashYer, 2, '.', ''),
                'cash_variance' => number_format($cashVarianceYer, 2, '.', ''),
                'remaining_stock_action' => $stockAction,
                'remaining_stock_value_yer' => number_format($snapshot['total_value_yer'], 2, '.', ''),
                'remaining_stock_snapshot' => $snapshot['items'],
                'notes' => $notes,
            ]);

            // Auto-expire all distributor-specific clearance offers when their settlement cycle closes
            DistributorProductClearance::query()
                ->where('distributor_id', $lockedCycle->distributor_id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'deactivated_at' => $now,
                ]);

            $hasVariance = abs($cashVarianceYer) > 0.009 || $boxVarianceDetected;
            $varianceText = 'مطابق (0 ر.ي)';
            if ($cashVarianceYer < -0.009) {
                $varianceText = 'عجز نقدي بمبلغ '.number_format(abs($cashVarianceYer), 2).' ر.ي';
            } elseif ($cashVarianceYer > 0.009) {
                $varianceText = 'زيادة نقدية بمبلغ '.number_format($cashVarianceYer, 2).' ر.ي';
            }

            $stockActionNote = match ($stockAction) {
                'return_to_warehouse' => ' • إرجاع متبقي للمستودع ('.number_format($snapshot['total_value_yer'], 2).' ر.ي)',
                'carry_over' => ' • ترحيل متبقي للدورة القادمة ('.number_format($snapshot['total_value_yer'], 2).' ر.ي)',
                default => '',
            };

            $distributorName = $lockedCycle->distributor?->name ?? "#{$lockedCycle->distributor_id}";

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'cycle_closed',
                'entity_type' => 'SettlementCycle',
                'entity_id' => $lockedCycle->id,
                'old_values' => ['status' => 'open'],
                'new_values' => [
                    'status' => 'closed',
                    'expected_cash_yer' => $expectedCashYer,
                    'actual_cash_yer' => $actualCashYer,
                    'cash_variance_yer' => $cashVarianceYer,
                    'cash_boxes' => $boxesAuditSummary,
                    'remaining_stock_action' => $stockAction,
                    'remaining_stock_value_yer' => $snapshot['total_value_yer'],
                    'remaining_van_stocks' => $snapshot['items'],
                    'notes' => $notes,
                    'summary' => "تصفية وإغلاق الدورة #{$lockedCycle->id} للموزع {$distributorName}: المُسلّم ".number_format($actualCashYer, 2)." ر.ي ({$varianceText}){$stockActionNote}",
                ],
                'is_red_flag' => $hasVariance,
                'device_created_at' => $now,
                'created_at' => $now,
            ]);

            $openedCycleSummary = null;
            if ($openNextImmediately) {
                $openedResult = $this->openCycle($admin, [
                    'distributor_id' => $lockedCycle->distributor_id,
                    'notes' => "دورة تلقائية بالبضاعة المرحّلة من الدورة #{$lockedCycle->id}",
                    'device_created_at' => $now->toIso8601String(),
                ]);
                $openedCycleSummary = $openedResult['cycle'];
            }

            return [
                'closed_cycle' => $lockedCycle->fresh() ?? $lockedCycle,
                'opened_cycle' => $openedCycleSummary,
            ];
        });

        $detail = $this->getCycleAuditDetail($txResult['closed_cycle']);
        if ($txResult['opened_cycle'] !== null) {
            return array_merge($detail, [
                'closed_cycle' => $detail['cycle'],
                'opened_cycle' => $txResult['opened_cycle'],
            ]);
        }

        return $detail;
    }

    /**
     * Format cycle summaries with O(1) grouped queries across custodies, invoices, and payments.
     *
     * @param  Collection<int, SettlementCycle>  $cycles
     * @return list<array<string, mixed>>
     */
    public function formatCycleSummaries(Collection $cycles, CarbonInterface $now): array
    {
        if ($cycles->isEmpty()) {
            return [];
        }

        $cycleIds = $cycles->pluck('id')->all();

        $cashBoxesByCycle = CycleCashBox::query()
            ->whereIn('settlement_cycle_id', $cycleIds)
            ->orderBy('id')
            ->get()
            ->groupBy('settlement_cycle_id');

        $custodyCurrAggs = Custody::query()
            ->selectRaw("settlement_cycle_id, COALESCE(NULLIF(currency_code, ''), 'SAR') as curr, COUNT(*) as cnt, SUM(CASE WHEN is_matched = 0 THEN 1 ELSE 0 END) as unmatched_cnt, SUM(calculated_total) as total_val")
            ->whereIn('settlement_cycle_id', $cycleIds)
            ->groupBy('settlement_cycle_id', 'curr')
            ->get()
            ->groupBy('settlement_cycle_id');

        $invoiceCurrAggs = Invoice::query()
            ->selectRaw("settlement_cycle_id, COALESCE(NULLIF(currency_code, ''), 'SAR') as curr, COUNT(*) as cnt, COALESCE(SUM(grand_total_base), 0) as total_sales_base, COALESCE(SUM(paid_amount_base), 0) as paid_sales_base, COALESCE(SUM(grand_total_original), 0) as total_sales, COALESCE(SUM(paid_amount_original), 0) as paid_sales, COALESCE(SUM(CASE WHEN grand_total_original > paid_amount_original THEN grand_total_original - paid_amount_original ELSE 0 END), 0) as credit_sales")
            ->whereIn('settlement_cycle_id', $cycleIds)
            ->groupBy('settlement_cycle_id', 'curr')
            ->get()
            ->groupBy('settlement_cycle_id');

        $paymentCurrAggs = Payment::query()
            ->selectRaw("settlement_cycle_id, CASE WHEN paid_amount IS NOT NULL AND COALESCE(paid_currency_code, '') != '' THEN paid_currency_code ELSE currency_code END as curr, COUNT(*) as cnt, COALESCE(SUM(amount_base), 0) as total_payments_base, COALESCE(SUM(CASE WHEN invoice_id IS NOT NULL THEN amount_base ELSE 0 END), 0) as linked_payments_base, COALESCE(SUM(CASE WHEN invoice_id IS NULL THEN amount_base ELSE 0 END), 0) as standalone_payments_base, COALESCE(SUM(COALESCE(paid_amount, amount_original)), 0) as total_paid")
            ->whereIn('settlement_cycle_id', $cycleIds)
            ->groupBy('settlement_cycle_id', 'curr')
            ->get()
            ->groupBy('settlement_cycle_id');

        $returnsByCycle = SalesReturnService::summarizeReturnsByCycle($cycleIds);

        $openDistributorIds = $cycles->where('status', 'open')->pluck('distributor_id')->unique()->values()->all();
        $openVanStocksByDist = $openDistributorIds !== []
            ? VanStock::query()
                ->with('product:id,currency_code,units_per_carton,carton_price,small_unit_price')
                ->whereIn('distributor_id', $openDistributorIds)
                ->where('quantity_base_units', '>', 0)
                ->get(['id', 'distributor_id', 'product_id', 'quantity_base_units'])
                ->groupBy('distributor_id')
            : collect();

        $closedSnapshotProductIds = [];
        foreach ($cycles as $cyc) {
            if ($cyc->status === 'closed' && is_array($cyc->remaining_stock_snapshot)) {
                foreach ($cyc->remaining_stock_snapshot as $snapItem) {
                    if (is_array($snapItem) && empty($snapItem['currency_code']) && ! empty($snapItem['product_id'])) {
                        $closedSnapshotProductIds[] = (int) $snapItem['product_id'];
                    }
                }
            }
        }
        $closedProductCurrencyLookup = $closedSnapshotProductIds !== []
            ? Product::query()->whereIn('id', array_unique($closedSnapshotProductIds))->pluck('currency_code', 'id')->all()
            : [];

        return $cycles->map(function (SettlementCycle $cycle) use (
            $now,
            $cashBoxesByCycle,
            $custodyCurrAggs,
            $invoiceCurrAggs,
            $paymentCurrAggs,
            $returnsByCycle,
            $openVanStocksByDist,
            $closedProductCurrencyLookup,
        ): array {
            $distributor = $cycle->distributor;

            $assignedRegionNames = [];
            if ($distributor !== null && $distributor->relationLoaded('assignedRegions')) {
                $assignedRegionNames = $distributor->assignedRegions
                    ->sortBy('name')
                    ->pluck('name')
                    ->values()
                    ->all();
            }

            $openedAtAden = ($cycle->opened_at ?? $now)->copy()->setTimezone('Asia/Aden');
            $endMoment = $cycle->status === 'closed' && $cycle->closed_at !== null
                ? $cycle->closed_at->copy()->setTimezone('Asia/Aden')
                : $now;

            $totalHoursOpen = $openedAtAden->lessThanOrEqualTo($endMoment)
                ? max(0, (int) floor($openedAtAden->diffInHours($endMoment, true)))
                : 0;
            $daysOpen = intdiv($totalHoursOpen, 24);
            $hoursOpen = $totalHoursOpen % 24;
            $severity = $cycle->status === 'closed'
                ? 'normal'
                : ($daysOpen >= 5 ? 'danger' : ($daysOpen >= 2 ? 'warning' : 'normal'));

            $custodiesCount = 0;
            $unmatchedCustodiesCount = 0;
            $totalCustodiesValue = 0.0;
            $cusCurrMap = [];
            foreach ($custodyCurrAggs->get($cycle->id, collect()) as $row) {
                $custodiesCount += (int) $row->cnt;
                $unmatchedCustodiesCount += (int) $row->unmatched_cnt;
                $totalCustodiesValue += (float) $row->total_val;
                $cusCurrMap[(string) $row->curr] = (float) $row->total_val;
            }
            $custodiesByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($cusCurrMap);

            $invoicesCount = 0;
            $totalSalesBase = 0.0;
            $paidSales = 0.0;
            $salesCurrMap = [];
            $cashSalesCurrMap = [];
            $creditSalesCurrMap = [];
            foreach ($invoiceCurrAggs->get($cycle->id, collect()) as $row) {
                $curr = (string) $row->curr;
                $invoicesCount += (int) $row->cnt;
                $totalSalesBase += (float) $row->total_sales_base;
                $paidSales += (float) $row->paid_sales_base;
                $salesCurrMap[$curr] = (float) $row->total_sales;
                $cashSalesCurrMap[$curr] = (float) $row->paid_sales;
                $creditSalesCurrMap[$curr] = (float) $row->credit_sales;
            }
            $salesByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($salesCurrMap);
            $cashSalesByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($cashSalesCurrMap);
            $creditSalesByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($creditSalesCurrMap);

            $paymentsCount = 0;
            $linkedPayments = 0.0;
            $standalonePayments = 0.0;
            $collectionsCurrMap = [];
            $collectionCountsMap = [];
            foreach ($paymentCurrAggs->get($cycle->id, collect()) as $row) {
                $curr = (string) $row->curr;
                $paymentsCount += (int) $row->cnt;
                $linkedPayments += (float) $row->linked_payments_base;
                $standalonePayments += (float) $row->standalone_payments_base;
                $collectionsCurrMap[$curr] = (float) $row->total_paid;
                $collectionCountsMap[$curr] = (int) $row->cnt;
            }
            $collectionsByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($collectionsCurrMap);
            $collectionCountsByCurrency = CurrencyExchangeService::sortCurrencyCounts($collectionCountsMap);

            $totalSales = round($totalSalesBase, 2);
            $totalCollections = round(max($paidSales, $linkedPayments) + $standalonePayments, 2);

            $cycleReturnsSummary = $returnsByCycle[(int) $cycle->id] ?? [
                'credit_returns_by_currency' => [],
                'cash_returns_by_currency' => [],
                'total_returns_by_currency' => [],
                'credit_returns_base' => 0.0,
                'cash_returns_base' => 0.0,
                'total_returns_base' => 0.0,
                'returns_count' => 0,
            ];

            $expectedCash = $cycle->status === 'closed'
                ? round((float) $cycle->expected_cash, 2)
                : round($totalCollections - (float) $cycleReturnsSummary['cash_returns_base'], 2);

            $isClosed = $cycle->status === 'closed';
            $rawBoxes = $cashBoxesByCycle->get($cycle->id) ?? collect();
            $cycleBoxes = $rawBoxes->map(static fn (CycleCashBox $box): array => [
                'id' => (int) $box->id,
                'currency_code' => (string) $box->currency_code,
                'expected_amount' => round((float) $box->expected_amount, 2),
                'delivered_amount' => round((float) $box->delivered_amount, 2),
                'variance' => $isClosed ? round((float) $box->delivered_amount - (float) $box->expected_amount, 2) : null,
            ])->values()->all();

            $expectedBoxMap = [];
            $deliveredBoxMap = [];
            $varianceBoxMap = [];
            foreach ($rawBoxes as $box) {
                $curr = strtoupper(trim((string) $box->currency_code));
                $exp = round((float) $box->expected_amount, 2);
                $del = round((float) $box->delivered_amount, 2);
                $expectedBoxMap[$curr] = ($expectedBoxMap[$curr] ?? 0.0) + $exp;
                if ($isClosed) {
                    $deliveredBoxMap[$curr] = ($deliveredBoxMap[$curr] ?? 0.0) + $del;
                    $varianceBoxMap[$curr] = ($varianceBoxMap[$curr] ?? 0.0) + ($del - $exp);
                }
            }

            $fallbackExpectedMap = $collectionsCurrMap;
            foreach ($cycleReturnsSummary['cash_returns_by_currency'] as $retCurr => $retAmt) {
                $fallbackExpectedMap[$retCurr] = round(($fallbackExpectedMap[$retCurr] ?? 0.0) - (float) $retAmt, 2);
            }

            $expectedCashByCurrency = $rawBoxes->isNotEmpty()
                ? CurrencyExchangeService::normalizeCurrencyTotals($expectedBoxMap, true)
                : CurrencyExchangeService::normalizeCurrencyTotals($fallbackExpectedMap, true);
            $actualCashByCurrency = $isClosed
                ? CurrencyExchangeService::normalizeCurrencyTotals($deliveredBoxMap)
                : [];
            $cashVarianceByCurrency = $isClosed
                ? CurrencyExchangeService::normalizeCurrencyTotals($varianceBoxMap, true)
                : [];

            $remainingStockCurrMap = [];
            if ($isClosed) {
                $snapItems = is_array($cycle->remaining_stock_snapshot) ? $cycle->remaining_stock_snapshot : [];
                foreach ($snapItems as $sItem) {
                    if (! is_array($sItem)) {
                        continue;
                    }
                    $pid = (int) ($sItem['product_id'] ?? 0);
                    $sCurr = strtoupper(trim((string) ($sItem['currency_code'] ?? ($closedProductCurrencyLookup[$pid] ?? 'SAR'))));
                    $sVal = (float) ($sItem['estimated_value'] ?? $sItem['estimated_value_yer'] ?? 0.0);
                    $remainingStockCurrMap[$sCurr] = ($remainingStockCurrMap[$sCurr] ?? 0.0) + $sVal;
                }
            } else {
                foreach ($openVanStocksByDist->get($cycle->distributor_id, collect()) as $vs) {
                    $prod = $vs->product;
                    if ($prod === null) {
                        continue;
                    }
                    $upc = max(1, (int) $prod->units_per_carton);
                    $tot = (int) $vs->quantity_base_units;
                    $val = round((intdiv($tot, $upc) * (float) $prod->carton_price) + (($tot % $upc) * (float) $prod->small_unit_price), 2);
                    $pCurr = strtoupper(trim((string) ($prod->currency_code ?: 'SAR')));
                    $remainingStockCurrMap[$pCurr] = ($remainingStockCurrMap[$pCurr] ?? 0.0) + $val;
                }
            }
            $remainingStockByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($remainingStockCurrMap);

            return [
                'id' => (int) $cycle->id,
                'distributor_id' => (int) $cycle->distributor_id,
                'distributor_name' => $distributor?->name ?? 'موزع غير معروف',
                'distributor_phone' => Customer::formatLocalPhone($distributor?->phone),
                'regions' => $assignedRegionNames,
                'status' => (string) $cycle->status,
                'opened_at' => $openedAtAden->toIso8601String(),
                'opened_by_name' => $cycle->openedBy?->name,
                'closed_at' => $cycle->closed_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
                'closed_by_name' => $cycle->closedBy?->name ?? $cycle->closedByUser?->name,
                'days_open' => $daysOpen,
                'hours_open' => $hoursOpen,
                'total_hours_open' => $totalHoursOpen,
                'severity' => $severity,
                'custodies_count' => $custodiesCount,
                'unmatched_custodies_count' => $unmatchedCustodiesCount,
                'total_custodies_value_yer' => round($totalCustodiesValue, 2),
                'custodies_by_currency' => $custodiesByCurrency,
                'invoices_count' => $invoicesCount,
                'payments_count' => $paymentsCount,
                'returns_count' => (int) $cycleReturnsSummary['returns_count'],
                'credit_returns_by_currency' => $cycleReturnsSummary['credit_returns_by_currency'],
                'cash_returns_by_currency' => $cycleReturnsSummary['cash_returns_by_currency'],
                'total_returns_by_currency' => $cycleReturnsSummary['total_returns_by_currency'],
                'returns_summary' => $cycleReturnsSummary,
                'total_sales_yer' => $totalSales,
                'sales_by_currency' => $salesByCurrency,
                'cash_sales_by_currency' => $cashSalesByCurrency,
                'credit_sales_by_currency' => $creditSalesByCurrency,
                'total_collections_yer' => $totalCollections,
                'collections_by_currency' => $collectionsByCurrency,
                'collection_counts_by_currency' => $collectionCountsByCurrency,
                'expected_cash_yer' => $expectedCash,
                'expected_cash_by_currency' => $expectedCashByCurrency,
                'actual_cash_yer' => $isClosed ? round((float) $cycle->received_cash, 2) : null,
                'actual_cash_by_currency' => $actualCashByCurrency,
                'received_cash' => number_format((float) $cycle->received_cash, 2, '.', ''),
                'cash_variance_yer' => $isClosed ? round((float) $cycle->cash_variance, 2) : null,
                'cash_variance' => number_format((float) $cycle->cash_variance, 2, '.', ''),
                'cash_variance_by_currency' => $cashVarianceByCurrency,
                'remaining_stock_action' => (string) ($cycle->remaining_stock_action ?? 'none'),
                'remaining_stock_value_yer' => round((float) ($cycle->remaining_stock_value_yer ?? 0), 2),
                'remaining_stock_value_by_currency' => $remainingStockByCurrency,
                'remaining_stock_snapshot' => is_array($cycle->remaining_stock_snapshot) ? $cycle->remaining_stock_snapshot : [],
                'carried_over_from_cycle_id' => $cycle->carried_over_from_cycle_id !== null ? (int) $cycle->carried_over_from_cycle_id : null,
                'carried_over_to_cycle_id' => $cycle->carried_over_to_cycle_id !== null ? (int) $cycle->carried_over_to_cycle_id : null,
                'cash_boxes' => $cycleBoxes,
                'notes' => $cycle->notes,
            ];
        })->values()->all();
    }

    /**
     * Build canonical remaining van stock snapshot rows and per-currency totals.
     *
     * @param  Collection<int, VanStock>  $vanStocks
     * @return array{items: list<array<string, mixed>>, total_value_yer: float, value_by_currency: array<string, float>}
     */
    public function buildVanStockSnapshot(Collection $vanStocks): array
    {
        $items = [];
        $totalValueYer = 0.0;
        $valueByCurrencyMap = [];

        foreach ($vanStocks as $stock) {
            $totalSmallUnits = (int) $stock->quantity_base_units;
            if ($totalSmallUnits <= 0) {
                continue;
            }

            $product = $stock->product;
            $unitsPerCarton = max(1, (int) ($product?->units_per_carton ?? 1));
            $cartons = intdiv($totalSmallUnits, $unitsPerCarton);
            $smallUnits = $totalSmallUnits % $unitsPerCarton;
            $cartonPrice = (float) ($product?->carton_price ?? 0.0);
            $smallUnitPrice = (float) ($product?->small_unit_price ?? 0.0);
            $estimatedValue = round(($cartons * $cartonPrice) + ($smallUnits * $smallUnitPrice), 2);
            $productCurrency = strtoupper(trim((string) ($product?->currency_code ?: 'SAR')));

            $totalValueYer = round($totalValueYer + $estimatedValue, 2);
            $valueByCurrencyMap[$productCurrency] = ($valueByCurrencyMap[$productCurrency] ?? 0.0) + $estimatedValue;

            $majorUnit = $product !== null ? $product->majorUnitName() : 'كرتون';

            $items[] = [
                'product_id' => (int) $stock->product_id,
                'sku' => $product?->sku,
                'product_name' => $product?->name ?? "صنف #{$stock->product_id}",
                'currency_code' => $productCurrency,
                'major_unit_name' => $majorUnit,
                'small_unit_name' => $product?->small_unit_name ?? 'باكت',
                'large_unit_name' => $majorUnit,
                'units_per_carton' => $unitsPerCarton,
                'is_carton_only' => $product !== null ? $product->isCartonOnly() : ($unitsPerCarton === 1),
                'carton_price' => round($cartonPrice, 2),
                'small_unit_price' => round($smallUnitPrice, 2),
                'cartons_qty' => $cartons,
                'small_units_qty' => $smallUnits,
                'total_small_units' => $totalSmallUnits,
                'quantity_base_units' => $totalSmallUnits,
                'quantity_in_base_units' => $totalSmallUnits,
                'estimated_value' => $estimatedValue,
                'estimated_value_yer' => $estimatedValue,
            ];
        }

        return [
            'items' => $items,
            'total_value_yer' => $totalValueYer,
            'value_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($valueByCurrencyMap),
        ];
    }

    /**
     * Aggregate currency receipts breakdown across payments and cash-paid invoices.
     *
     * @param  Collection<int, Invoice>  $invoices
     * @param  Collection<int, Payment>  $payments
     * @return list<array<string, mixed>>
     */
    public function buildCurrencyBreakdown(Collection $invoices, Collection $payments): array
    {
        $currenciesByCode = Currency::query()->get()->keyBy('code');
        $currencyBuckets = [];

        foreach ($payments as $payment) {
            $code = strtoupper(trim((string) (
                $payment->paid_amount !== null && $payment->paid_currency_code
                    ? $payment->paid_currency_code
                    : ($payment->currency_code ?: 'YER')
            )));
            $paidAmt = round((float) ($payment->paid_amount ?? $payment->amount_original ?? 0.0), 2);
            if ($paidAmt < 0.01) {
                continue;
            }
            if (! isset($currencyBuckets[$code])) {
                $curr = $currenciesByCode->get($code);
                $currencyBuckets[$code] = [
                    'currency_code' => $code,
                    'name_ar' => $curr?->name_ar ?? $code,
                    'symbol' => $curr?->symbol ?? $code,
                    'total_original' => 0.0,
                    'total_base_yer' => 0.0,
                    'transactions_count' => 0,
                ];
            }
            $currencyBuckets[$code]['total_original'] = round($currencyBuckets[$code]['total_original'] + $paidAmt, 2);
            $currencyBuckets[$code]['total_base_yer'] = round($currencyBuckets[$code]['total_base_yer'] + (float) $payment->amount_base, 2);
            $currencyBuckets[$code]['transactions_count']++;
        }

        $paymentLinkedInvoiceIds = $payments->pluck('invoice_id')->filter()->flip();
        foreach ($invoices as $invoice) {
            if ((float) $invoice->paid_amount_base > 0.0 && ! $paymentLinkedInvoiceIds->has($invoice->id)) {
                $code = strtoupper(trim((string) ($invoice->currency_code ?: 'YER')));
                $paidOrig = round((float) $invoice->paid_amount_original, 2);
                if ($paidOrig < 0.01) {
                    continue;
                }
                if (! isset($currencyBuckets[$code])) {
                    $curr = $currenciesByCode->get($code);
                    $currencyBuckets[$code] = [
                        'currency_code' => $code,
                        'name_ar' => $curr?->name_ar ?? $code,
                        'symbol' => $curr?->symbol ?? $code,
                        'total_original' => 0.0,
                        'total_base_yer' => 0.0,
                        'transactions_count' => 0,
                    ];
                }
                $currencyBuckets[$code]['total_original'] = round($currencyBuckets[$code]['total_original'] + $paidOrig, 2);
                $currencyBuckets[$code]['total_base_yer'] = round($currencyBuckets[$code]['total_base_yer'] + (float) $invoice->paid_amount_base, 2);
                $currencyBuckets[$code]['transactions_count']++;
            }
        }

        return array_values($currencyBuckets);
    }

    /**
     * Resolve current van stocks for an open cycle or snapshot/return movement stock for a closed cycle.
     *
     * @return list<array<string, mixed>>
     */
    private function resolveCycleVanStocks(SettlementCycle $cycle): array
    {
        if ($cycle->status === 'open') {
            $stocks = VanStock::query()
                ->with('product:id,sku,major_unit_name,name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code')
                ->where('distributor_id', $cycle->distributor_id)
                ->where('quantity_base_units', '>', 0)
                ->orderBy('product_id')
                ->get();

            return $this->buildVanStockSnapshot($stocks)['items'];
        }

        if (is_array($cycle->remaining_stock_snapshot) && $cycle->remaining_stock_snapshot !== []) {
            return $this->hydrateSnapshotCurrencies(array_values($cycle->remaining_stock_snapshot));
        }

        $movements = StockMovement::query()
            ->with('product:id,sku,major_unit_name,name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code')
            ->where('settlement_cycle_id', $cycle->id)
            ->whereIn('movement_type', ['settlement_carryover', 'return_in'])
            ->whereIn('reference_type', ['settlement_cycle', 'settlement_cycle_return'])
            ->where('reference_id', $cycle->id)
            ->orderBy('product_id')
            ->get();

        return $movements->map(static function (StockMovement $movement): array {
            $product = $movement->product;
            $unitsPerCarton = max(1, (int) ($product?->units_per_carton ?? 1));
            $baseUnits = abs((int) $movement->quantity_change);
            $cartons = intdiv($baseUnits, $unitsPerCarton);
            $smallUnits = $baseUnits % $unitsPerCarton;
            $estimatedValue = round(
                ($cartons * (float) ($product?->carton_price ?? 0.0)) + ($smallUnits * (float) ($product?->small_unit_price ?? 0.0)),
                2
            );

            $majorUnit = $product !== null ? $product->majorUnitName() : 'كرتون';
            $productCurrency = strtoupper(trim((string) ($product?->currency_code ?: 'SAR')));

            return [
                'product_id' => (int) $movement->product_id,
                'sku' => $product?->sku,
                'product_name' => $product?->name ?? "صنف #{$movement->product_id}",
                'currency_code' => $productCurrency,
                'major_unit_name' => $majorUnit,
                'small_unit_name' => $product?->small_unit_name ?? 'باكت',
                'large_unit_name' => $majorUnit,
                'units_per_carton' => $unitsPerCarton,
                'is_carton_only' => $product !== null ? $product->isCartonOnly() : ($unitsPerCarton === 1),
                'cartons_qty' => $cartons,
                'small_units_qty' => $smallUnits,
                'total_small_units' => $baseUnits,
                'quantity_base_units' => $baseUnits,
                'estimated_value' => $estimatedValue,
                'estimated_value_yer' => $estimatedValue,
            ];
        })->values()->all();
    }

    /**
     * Backfill native currency_code and estimated_value on legacy snapshot items cleanly in one batch query.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function hydrateSnapshotCurrencies(array $items): array
    {
        if ($items === []) {
            return [];
        }

        $missingProductIds = [];
        foreach ($items as $item) {
            if (is_array($item) && empty($item['currency_code']) && ! empty($item['product_id'])) {
                $missingProductIds[] = (int) $item['product_id'];
            }
        }

        $currencyLookup = $missingProductIds !== []
            ? Product::query()->whereIn('id', array_unique($missingProductIds))->pluck('currency_code', 'id')->all()
            : [];

        return array_map(static function (array $item) use ($currencyLookup): array {
            $pid = (int) ($item['product_id'] ?? 0);
            $curr = strtoupper(trim((string) ($item['currency_code'] ?? ($currencyLookup[$pid] ?? 'SAR'))));
            $val = round((float) ($item['estimated_value'] ?? $item['estimated_value_yer'] ?? 0.0), 2);
            $item['currency_code'] = $curr !== '' ? $curr : 'SAR';
            $item['estimated_value'] = $val;

            return $item;
        }, $items);
    }

    private function parseTimestamp(mixed $value): Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return now('Asia/Aden');
        }

        $trimmed = trim($value);
        $hasTz = (bool) preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $trimmed);

        return $hasTz
            ? Carbon::parse($trimmed)->setTimezone('Asia/Aden')
            : Carbon::parse($trimmed, 'Asia/Aden');
    }
}
