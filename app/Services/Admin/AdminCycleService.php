<?php

namespace App\Services\Admin;

use App\Exceptions\DomainValidationException;
use App\Models\AdminSyncLog;
use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\Custody;
use App\Models\Customer;
use App\Models\DistributorProductClearance;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SettlementCycle;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VanStock;
use App\Support\CurrencyMath;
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
            $custodyCurrency = strtoupper((string) ($custody->currency_code ?: 'SAR'));

            return [
                'id' => (int) $custody->id,
                'paper_invoice_number' => (string) $custody->paper_invoice_number,
                'currency_code' => $custodyCurrency,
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
                        'currency_code' => strtoupper((string) ($item->currency_code ?: $custodyCurrency)),
                        'product_name' => $product?->name ?? "صنف #{$item->product_id}",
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
                'customer:id,name,phone,region_id,address,current_balance,balance_yer',
                'customer.region:id,name',
                'distributor:id,name',
                'items.product:id,name,sku,major_unit_name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code',
            ])
            ->where('settlement_cycle_id', $cycle->id)
            ->orderByDesc('id')
            ->get();

        $payments = Payment::query()
            ->with([
                'customer:id,name,phone,region_id,address,current_balance,balance_yer',
                'customer.region:id,name',
                'distributor:id,name',
                'currency:code,name_ar,symbol',
                'invoice:id,invoice_number,currency_code',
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

        $currencyBuckets = $this->buildCurrencyBreakdown($invoices, $payments);

        $cashSalesYer = round((float) $invoices->sum('paid_amount_base'), 2);
        $creditSalesYer = round((float) $invoices->sum('remaining_credit_base'), 2);
        $debtCollectionsYer = round((float) $payments->whereNull('invoice_id')->sum('amount_base'), 2);
        $totalCustodiesYer = round((float) $custodies->sum('calculated_total'), 2);
        $carriedOverInValueYer = $cycle->carriedOverFromCycle !== null
            ? round((float) $cycle->carriedOverFromCycle->remaining_stock_value_yer, 2)
            : 0.0;
        $remainingVanValueYer = round(collect($vanStocks)->sum(fn (array $item): float => (float) ($item['estimated_value_yer'] ?? 0)), 2);

        $carriedOverFromInfo = null;
        if ($cycle->carriedOverFromCycle !== null) {
            $sourceCycle = $cycle->carriedOverFromCycle;
            $carriedOverFromInfo = [
                'cycle_id' => (int) $sourceCycle->id,
                'closed_at' => $sourceCycle->closed_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
                'value_yer' => round((float) $sourceCycle->remaining_stock_value_yer, 2),
                'items' => is_array($sourceCycle->remaining_stock_snapshot) ? $sourceCycle->remaining_stock_snapshot : [],
            ];
        }

        return [
            'cycle' => $summary,
            'custodies' => $formattedCustodies,
            'van_stocks' => $vanStocks,
            'remaining_stock' => $vanStocks,
            'invoices' => $formattedInvoices,
            'payments' => $formattedPayments,
            'carried_over_from_cycle' => $carriedOverFromInfo,
            'remaining_stock_action' => (string) ($cycle->remaining_stock_action ?? 'none'),
            'remaining_stock_value_yer' => round((float) ($cycle->remaining_stock_value_yer ?? 0), 2),
            'remaining_stock_snapshot' => is_array($cycle->remaining_stock_snapshot) ? $cycle->remaining_stock_snapshot : [],
            'carried_over_to_cycle_id' => $cycle->carried_over_to_cycle_id !== null ? (int) $cycle->carried_over_to_cycle_id : null,
            'inventory_reconciliation' => [
                'total_received_custodies_yer' => $totalCustodiesYer,
                'carried_over_in_value_yer' => $carriedOverInValueYer,
                'total_stock_charged_yer' => round($totalCustodiesYer + $carriedOverInValueYer, 2),
                'total_sales_yer' => $summary['total_sales_yer'],
                'remaining_van_stock_value_yer' => $remainingVanValueYer,
            ],
            'financial_summary' => [
                'total_custodies_value_yer' => $totalCustodiesYer,
                'custodies_by_currency' => $summary['custodies_by_currency'],
                'total_sales_yer' => $summary['total_sales_yer'],
                'sales_by_currency' => $summary['sales_by_currency'],
                'cash_sales_yer' => $cashSalesYer,
                'credit_sales_yer' => $creditSalesYer,
                'cash_sales_by_currency' => [
                    'SAR' => round((float) $invoices->where('currency_code', 'SAR')->sum('paid_amount_base'), 2),
                    'YER' => round((float) $invoices->where('currency_code', 'YER')->sum('paid_amount_base'), 2),
                ],
                'credit_sales_by_currency' => [
                    'SAR' => round((float) $invoices->where('currency_code', 'SAR')->sum('remaining_credit_base'), 2),
                    'YER' => round((float) $invoices->where('currency_code', 'YER')->sum('remaining_credit_base'), 2),
                ],
                'payments_collected_yer' => $summary['total_collections_yer'],
                'debt_collections_yer' => $debtCollectionsYer,
                'expected_cash_yer' => $summary['expected_cash_yer'],
                'expected_cash_sar' => $summary['expected_cash_sar'],
                'expected_cash_by_currency' => $summary['expected_cash_by_currency'],
                'total_rounding_diff_yer' => $summary['total_rounding_diff_yer'],
                'actual_cash_yer' => $summary['actual_cash_yer'],
                'received_cash_sar' => $summary['received_cash_sar'],
                'delivered_cash_yer' => $summary['delivered_cash_yer'],
                'delivered_cash_sar' => $summary['delivered_cash_sar'],
                'delivered_cash_usd' => $summary['delivered_cash_usd'],
                'cash_variance_yer' => $summary['cash_variance_yer'],
                'cash_variance_sar' => $summary['cash_variance_sar'],
                'cash_breakdown' => $summary['cash_breakdown'],
                'currency_breakdown' => $currencyBuckets,
            ],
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
                        'summary' => 'ترحيل مخزون بقيمة '.number_format((float) $pendingCarryoverCycle->remaining_stock_value_yer, 2)." ر.س تلقائياً من الدورة #{$pendingCarryoverCycle->id} إلى الدورة #{$cycle->id}",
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

            $expectedCashSar = round(max($invoicePaidSum, $linkedPaymentsSum) + $standalonePaymentsSum, 2);

            $expectedByCurrency = ['YER' => 0.0, 'SAR' => 0.0, 'USD' => 0.0];
            $paymentByCurrencyRows = Payment::query()
                ->where('settlement_cycle_id', $lockedCycle->id)
                ->selectRaw('currency_code, COALESCE(SUM(amount_original), 0) as total_original')
                ->groupBy('currency_code')
                ->get();
            foreach ($paymentByCurrencyRows as $row) {
                $code = strtoupper(trim((string) $row->currency_code));
                if ($code !== '') {
                    $expectedByCurrency[$code] = round((float) $row->total_original, 2);
                }
            }

            $totalRoundingDiffYer = round((float) Invoice::query()
                ->where('settlement_cycle_id', $lockedCycle->id)
                ->sum('rounding_diff_yer'), 2);

            $currenciesByCode = Currency::query()->get()->keyBy('code');
            $yerRate = max(0.0001, (float) ($currenciesByCode->get('YER')?->exchange_rate ?? 530.0));
            $usdRate = max(0.0001, (float) ($currenciesByCode->get('USD')?->exchange_rate ?? 3.75));
            $yerMode = $currenciesByCode->get('YER')?->resolvedRateMode() ?? CurrencyMath::MODE_UNITS_PER_SAR;
            $usdMode = $currenciesByCode->get('USD')?->resolvedRateMode() ?? CurrencyMath::MODE_SAR_PER_UNIT;

            $hasDualPayload = (array_key_exists('delivered_cash_yer', $data) && $data['delivered_cash_yer'] !== null)
                || (array_key_exists('delivered_cash_sar', $data) && $data['delivered_cash_sar'] !== null);

            if ($hasDualPayload) {
                $deliveredYer = round((float) ($data['delivered_cash_yer'] ?? 0), 2);
                $deliveredSar = round((float) ($data['delivered_cash_sar'] ?? 0), 2);
                $deliveredUsd = round((float) ($data['delivered_cash_usd'] ?? 0), 2);

                $varYer = round($deliveredYer - ($expectedByCurrency['YER'] ?? 0.0), 2);
                $varSar = round($deliveredSar - ($expectedByCurrency['SAR'] ?? 0.0), 2);
                $varUsd = round($deliveredUsd - ($expectedByCurrency['USD'] ?? 0.0), 2);

                if (abs($varYer) < 0.01 && abs($varSar) < 0.01 && abs($varUsd) < 0.01) {
                    $cashVarianceSar = 0.0;
                    $actualCashSar = $expectedCashSar;
                    $hasVariance = false;
                } else {
                    $yerVarInSar = $varYer !== 0.0
                        ? CurrencyMath::toSar(abs($varYer), 'YER', $yerRate, $yerMode) * ($varYer >= 0 ? 1.0 : -1.0)
                        : 0.0;
                    $usdVarInSar = $varUsd !== 0.0
                        ? CurrencyMath::toSar(abs($varUsd), 'USD', $usdRate, $usdMode) * ($varUsd >= 0 ? 1.0 : -1.0)
                        : 0.0;
                    $cashVarianceSar = round($varSar + $yerVarInSar + $usdVarInSar, 2);
                    $actualCashSar = round(
                        $deliveredSar
                        + ($deliveredYer > 0 ? CurrencyMath::toSar($deliveredYer, 'YER', $yerRate, $yerMode) : 0.0)
                        + ($deliveredUsd > 0 ? CurrencyMath::toSar($deliveredUsd, 'USD', $usdRate, $usdMode) : 0.0),
                        2
                    );
                    $hasVariance = true;
                }
            } else {
                $actualCashSar = round((float) ($data['actual_cash_yer'] ?? 0), 2);
                $cashVarianceSar = round($actualCashSar - $expectedCashSar, 2);
                $hasVariance = abs($cashVarianceSar) > 0.009;
                $deliveredSar = $actualCashSar;
                $deliveredYer = null;
                $deliveredUsd = null;
                $varSar = round($actualCashSar - ($expectedByCurrency['SAR'] ?? 0.0), 2);
                $varYer = $expectedByCurrency['YER'] > 0 ? -$expectedByCurrency['YER'] : 0.0;
                $varUsd = $expectedByCurrency['USD'] > 0 ? -$expectedByCurrency['USD'] : 0.0;
            }

            $cashBreakdown = [
                'YER' => ['expected' => round((float) ($expectedByCurrency['YER'] ?? 0), 2), 'delivered' => $deliveredYer, 'variance' => $varYer],
                'SAR' => ['expected' => round((float) ($expectedByCurrency['SAR'] ?? 0), 2), 'delivered' => $deliveredSar, 'variance' => $varSar],
                'USD' => ['expected' => round((float) ($expectedByCurrency['USD'] ?? 0), 2), 'delivered' => $deliveredUsd, 'variance' => $varUsd],
                'total_rounding_diff_yer' => $totalRoundingDiffYer,
            ];

            // Inspect remaining van stock with explicit return_to_warehouse vs carry_over resolution
            $vanStocks = VanStock::query()
                ->where('distributor_id', $lockedCycle->distributor_id)
                ->where('quantity_base_units', '>', 0)
                ->with('product:id,sku,major_unit_name,name,units_per_carton,is_carton_only,small_unit_name,large_unit_name,carton_price,small_unit_price')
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
                'expected_cash' => number_format($expectedCashSar, 2, '.', ''),
                'received_cash' => number_format($actualCashSar, 2, '.', ''),
                'cash_variance' => number_format($cashVarianceSar, 2, '.', ''),
                'delivered_cash_yer' => $deliveredYer !== null ? number_format($deliveredYer, 2, '.', '') : null,
                'delivered_cash_sar' => $deliveredSar !== null ? number_format($deliveredSar, 2, '.', '') : null,
                'delivered_cash_usd' => $deliveredUsd !== null ? number_format($deliveredUsd, 2, '.', '') : null,
                'cash_breakdown' => $cashBreakdown,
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

            if (! $hasVariance) {
                $varianceText = 'مطابق (0.00)';
            } elseif ($hasDualPayload) {
                $parts = [];
                if (abs($varSar) >= 0.01) {
                    $parts[] = ($varSar < 0 ? 'عجز ' : 'زيادة ').number_format(abs($varSar), 2).' ر.س';
                }
                if (abs($varYer) >= 0.01) {
                    $parts[] = ($varYer < 0 ? 'عجز ' : 'زيادة ').number_format(abs($varYer), 2).' ر.ي';
                }
                if (abs($varUsd) >= 0.01) {
                    $parts[] = ($varUsd < 0 ? 'عجز ' : 'زيادة ').number_format(abs($varUsd), 2).' $';
                }
                $varianceText = $parts !== [] ? implode(' | ', $parts) : 'فارق صرف';
            } elseif ($cashVarianceSar < -0.009) {
                $varianceText = 'عجز نقدي بمبلغ '.number_format(abs($cashVarianceSar), 2).' ر.س';
            } else {
                $varianceText = 'زيادة نقدية بمبلغ '.number_format($cashVarianceSar, 2).' ر.س';
            }

            $stockActionNote = match ($stockAction) {
                'return_to_warehouse' => ' • إرجاع متبقي للمستودع ('.number_format($snapshot['total_value_yer'], 2).' ر.س)',
                'carry_over' => ' • ترحيل متبقي للدورة القادمة ('.number_format($snapshot['total_value_yer'], 2).' ر.س)',
                default => '',
            };

            $distributorName = $lockedCycle->distributor?->name ?? "#{$lockedCycle->distributor_id}";
            $deliveredSummary = $hasDualPayload
                ? number_format((float) $deliveredSar, 2).' ر.س + '.number_format((float) $deliveredYer, 2).' ر.ي'
                : number_format($actualCashSar, 2).' ر.س';

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'cycle_closed',
                'entity_type' => 'SettlementCycle',
                'entity_id' => $lockedCycle->id,
                'old_values' => ['status' => 'open'],
                'new_values' => [
                    'status' => 'closed',
                    'expected_cash_sar' => $expectedCashSar,
                    'expected_cash_yer' => $expectedCashSar,
                    'actual_cash_yer' => $actualCashSar,
                    'delivered_cash_yer' => $deliveredYer,
                    'delivered_cash_sar' => $deliveredSar,
                    'delivered_cash_usd' => $deliveredUsd,
                    'cash_breakdown' => $cashBreakdown,
                    'cash_variance_yer' => $cashVarianceSar,
                    'remaining_stock_action' => $stockAction,
                    'remaining_stock_value_yer' => $snapshot['total_value_yer'],
                    'remaining_van_stocks' => $snapshot['items'],
                    'notes' => $notes,
                    'summary' => "تصفية وإغلاق الدورة #{$lockedCycle->id} للموزع {$distributorName}: المُسلّم {$deliveredSummary} ({$varianceText}){$stockActionNote}",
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

        $custodyAggs = Custody::query()
            ->selectRaw('settlement_cycle_id, COUNT(*) as cnt, SUM(CASE WHEN is_matched = 0 THEN 1 ELSE 0 END) as unmatched_cnt, SUM(calculated_total) as total_val')
            ->whereIn('settlement_cycle_id', $cycleIds)
            ->groupBy('settlement_cycle_id')
            ->get()
            ->keyBy('settlement_cycle_id');

        $invoiceAggs = Invoice::query()
            ->selectRaw('settlement_cycle_id, COUNT(*) as cnt, SUM(grand_total_base) as total_sales, SUM(paid_amount_base) as paid_sales, SUM(COALESCE(rounding_diff_yer, 0)) as total_rounding_diff_yer')
            ->whereIn('settlement_cycle_id', $cycleIds)
            ->groupBy('settlement_cycle_id')
            ->get()
            ->keyBy('settlement_cycle_id');

        $paymentAggs = Payment::query()
            ->selectRaw('settlement_cycle_id, COUNT(*) as cnt, SUM(amount_base) as total_payments, SUM(CASE WHEN invoice_id IS NOT NULL THEN amount_base ELSE 0 END) as linked_payments, SUM(CASE WHEN invoice_id IS NULL THEN amount_base ELSE 0 END) as standalone_payments')
            ->whereIn('settlement_cycle_id', $cycleIds)
            ->groupBy('settlement_cycle_id')
            ->get()
            ->keyBy('settlement_cycle_id');

        $paymentCashBoxRows = Payment::query()
            ->selectRaw('settlement_cycle_id, currency_code, COALESCE(SUM(amount_original), 0) as total_original')
            ->whereIn('settlement_cycle_id', $cycleIds)
            ->groupBy('settlement_cycle_id', 'currency_code')
            ->get();

        $cashBoxesByCycle = [];
        foreach ($paymentCashBoxRows as $row) {
            $cid = (int) $row->settlement_cycle_id;
            if (! isset($cashBoxesByCycle[$cid])) {
                $cashBoxesByCycle[$cid] = ['YER' => 0.0, 'SAR' => 0.0, 'USD' => 0.0];
            }
            $code = strtoupper(trim((string) $row->currency_code));
            if ($code !== '') {
                $cashBoxesByCycle[$cid][$code] = round((float) $row->total_original, 2);
            }
        }

        $salesByCurrencyRows = Invoice::query()
            ->selectRaw('settlement_cycle_id, currency_code, COALESCE(SUM(grand_total_base), 0) as total_sales')
            ->whereIn('settlement_cycle_id', $cycleIds)
            ->groupBy('settlement_cycle_id', 'currency_code')
            ->get();

        $salesByCurrencyMap = [];
        foreach ($salesByCurrencyRows as $row) {
            $cid = (int) $row->settlement_cycle_id;
            if (! isset($salesByCurrencyMap[$cid])) {
                $salesByCurrencyMap[$cid] = ['SAR' => 0.0, 'YER' => 0.0];
            }
            $code = strtoupper(trim((string) ($row->currency_code ?: 'SAR'))) ?: 'SAR';
            $salesByCurrencyMap[$cid][$code] = round((float) $row->total_sales, 2);
        }

        $custodiesByCurrencyRows = Custody::query()
            ->selectRaw('settlement_cycle_id, currency_code, COALESCE(SUM(calculated_total), 0) as total_val')
            ->whereIn('settlement_cycle_id', $cycleIds)
            ->groupBy('settlement_cycle_id', 'currency_code')
            ->get();

        $custodiesByCurrencyMap = [];
        foreach ($custodiesByCurrencyRows as $row) {
            $cid = (int) $row->settlement_cycle_id;
            if (! isset($custodiesByCurrencyMap[$cid])) {
                $custodiesByCurrencyMap[$cid] = ['SAR' => 0.0, 'YER' => 0.0];
            }
            $code = strtoupper(trim((string) ($row->currency_code ?: 'SAR'))) ?: 'SAR';
            $custodiesByCurrencyMap[$cid][$code] = round((float) $row->total_val, 2);
        }

        return $cycles->map(function (SettlementCycle $cycle) use (
            $now,
            $custodyAggs,
            $invoiceAggs,
            $paymentAggs,
            $cashBoxesByCycle,
            $salesByCurrencyMap,
            $custodiesByCurrencyMap,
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

            $custodyStats = $custodyAggs->get($cycle->id);
            $invStats = $invoiceAggs->get($cycle->id);
            $payStats = $paymentAggs->get($cycle->id);

            $totalSales = round((float) ($invStats?->total_sales ?? 0.0), 2);
            $paidSales = (float) ($invStats?->paid_sales ?? 0.0);
            $linkedPayments = (float) ($payStats?->linked_payments ?? 0.0);
            $standalonePayments = (float) ($payStats?->standalone_payments ?? 0.0);
            $totalCollections = round(max($paidSales, $linkedPayments) + $standalonePayments, 2);

            $expectedCash = $cycle->status === 'closed'
                ? round((float) $cycle->expected_cash, 2)
                : $totalCollections;
            $expectedCashByCurrency = $cashBoxesByCycle[$cycle->id] ?? ['YER' => 0.0, 'SAR' => 0.0, 'USD' => 0.0];
            $salesByCurrency = $salesByCurrencyMap[$cycle->id] ?? ['SAR' => 0.0, 'YER' => 0.0];
            $custodiesByCurrency = $custodiesByCurrencyMap[$cycle->id] ?? ['SAR' => 0.0, 'YER' => 0.0];
            $totalRoundingDiffYer = round((float) ($invStats?->total_rounding_diff_yer ?? 0.0), 2);

            $isClosed = $cycle->status === 'closed';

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
                'custodies_count' => (int) ($custodyStats?->cnt ?? 0),
                'unmatched_custodies_count' => (int) ($custodyStats?->unmatched_cnt ?? 0),
                'total_custodies_value_yer' => round((float) ($custodyStats?->total_val ?? 0.0), 2),
                'custodies_by_currency' => $custodiesByCurrency,
                'invoices_count' => (int) ($invStats?->cnt ?? 0),
                'payments_count' => (int) ($payStats?->cnt ?? 0),
                'total_sales_yer' => $totalSales,
                'sales_by_currency' => $salesByCurrency,
                'total_collections_yer' => $totalCollections,
                'expected_cash_yer' => $expectedCash,
                'expected_cash_sar' => $expectedCash,
                'expected_cash_by_currency' => $expectedCashByCurrency,
                'total_rounding_diff_yer' => $totalRoundingDiffYer,
                'actual_cash_yer' => $isClosed ? round((float) $cycle->received_cash, 2) : null,
                'received_cash_sar' => $isClosed ? round((float) $cycle->received_cash, 2) : null,
                'received_cash' => number_format((float) $cycle->received_cash, 2, '.', ''),
                'delivered_cash_yer' => $isClosed && $cycle->delivered_cash_yer !== null ? round((float) $cycle->delivered_cash_yer, 2) : null,
                'delivered_cash_sar' => $isClosed && $cycle->delivered_cash_sar !== null ? round((float) $cycle->delivered_cash_sar, 2) : null,
                'delivered_cash_usd' => $isClosed && $cycle->delivered_cash_usd !== null ? round((float) $cycle->delivered_cash_usd, 2) : null,
                'cash_variance_yer' => $isClosed ? round((float) $cycle->cash_variance, 2) : null,
                'cash_variance_sar' => $isClosed ? round((float) $cycle->cash_variance, 2) : null,
                'cash_variance' => number_format((float) $cycle->cash_variance, 2, '.', ''),
                'cash_breakdown' => $isClosed && is_array($cycle->cash_breakdown) ? $cycle->cash_breakdown : null,
                'remaining_stock_action' => (string) ($cycle->remaining_stock_action ?? 'none'),
                'remaining_stock_value_yer' => round((float) ($cycle->remaining_stock_value_yer ?? 0), 2),
                'remaining_stock_snapshot' => is_array($cycle->remaining_stock_snapshot) ? $cycle->remaining_stock_snapshot : [],
                'carried_over_from_cycle_id' => $cycle->carried_over_from_cycle_id !== null ? (int) $cycle->carried_over_from_cycle_id : null,
                'carried_over_to_cycle_id' => $cycle->carried_over_to_cycle_id !== null ? (int) $cycle->carried_over_to_cycle_id : null,
                'notes' => $cycle->notes,
            ];
        })->values()->all();
    }

    /**
     * Build canonical remaining van stock snapshot rows and total valuation in YER.
     *
     * @param  Collection<int, VanStock>  $vanStocks
     * @return array{items: list<array<string, mixed>>, total_value_yer: float}
     */
    public function buildVanStockSnapshot(Collection $vanStocks): array
    {
        $items = [];
        $totalValueYer = 0.0;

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

            $totalValueYer = round($totalValueYer + $estimatedValue, 2);

            $majorUnit = $product !== null ? $product->majorUnitName() : 'كرتون';

            $items[] = [
                'product_id' => (int) $stock->product_id,
                'sku' => $product?->sku,
                'currency_code' => strtoupper((string) ($product?->currency_code ?: 'SAR')),
                'product_name' => $product?->name ?? "صنف #{$stock->product_id}",
                'major_unit_name' => $majorUnit,
                'small_unit_name' => $product?->small_unit_name ?? 'باكت',
                'large_unit_name' => $majorUnit,
                'units_per_carton' => $unitsPerCarton,
                'is_carton_only' => $product !== null ? $product->isCartonOnly() : ($unitsPerCarton === 1),
                'cartons_qty' => $cartons,
                'small_units_qty' => $smallUnits,
                'total_small_units' => $totalSmallUnits,
                'quantity_base_units' => $totalSmallUnits,
                'estimated_value_yer' => $estimatedValue,
            ];
        }

        return [
            'items' => $items,
            'total_value_yer' => $totalValueYer,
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
            $code = (string) ($payment->currency_code ?: CurrencyMath::BASE_CURRENCY);
            if (! isset($currencyBuckets[$code])) {
                $curr = $currenciesByCode->get($code);
                $currencyBuckets[$code] = [
                    'currency_code' => $code,
                    'name_ar' => $curr?->name_ar ?? $code,
                    'symbol' => $curr?->symbol ?? CurrencyMath::currencySymbol($code),
                    'total_original' => 0.0,
                    'total_base_sar' => 0.0,
                    'total_base_yer' => 0.0,
                    'transactions_count' => 0,
                ];
            }
            $baseSar = round((float) ($payment->amount_sar ?? $payment->amount_base), 2);
            $currencyBuckets[$code]['total_original'] = round($currencyBuckets[$code]['total_original'] + (float) $payment->amount_original, 2);
            $currencyBuckets[$code]['total_base_sar'] = round($currencyBuckets[$code]['total_base_sar'] + $baseSar, 2);
            $currencyBuckets[$code]['total_base_yer'] = $currencyBuckets[$code]['total_base_sar'];
            $currencyBuckets[$code]['transactions_count']++;
        }

        $paymentLinkedInvoiceIds = $payments->pluck('invoice_id')->filter()->flip();
        foreach ($invoices as $invoice) {
            if ((float) $invoice->paid_amount_base > 0.0 && ! $paymentLinkedInvoiceIds->has($invoice->id)) {
                $code = (string) ($invoice->payment_currency_code ?: $invoice->currency_code ?: CurrencyMath::BASE_CURRENCY);
                if (! isset($currencyBuckets[$code])) {
                    $curr = $currenciesByCode->get($code);
                    $currencyBuckets[$code] = [
                        'currency_code' => $code,
                        'name_ar' => $curr?->name_ar ?? $code,
                        'symbol' => $curr?->symbol ?? CurrencyMath::currencySymbol($code),
                        'total_original' => 0.0,
                        'total_base_sar' => 0.0,
                        'total_base_yer' => 0.0,
                        'transactions_count' => 0,
                    ];
                }
                $baseSar = round((float) $invoice->paid_amount_base, 2);
                $currencyBuckets[$code]['total_original'] = round($currencyBuckets[$code]['total_original'] + (float) $invoice->paid_amount_original, 2);
                $currencyBuckets[$code]['total_base_sar'] = round($currencyBuckets[$code]['total_base_sar'] + $baseSar, 2);
                $currencyBuckets[$code]['total_base_yer'] = $currencyBuckets[$code]['total_base_sar'];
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
            return array_values($cycle->remaining_stock_snapshot);
        }

        $movements = StockMovement::query()
            ->with('product:id,sku,major_unit_name,name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price')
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

            return [
                'product_id' => (int) $movement->product_id,
                'sku' => $product?->sku,
                'product_name' => $product?->name ?? "صنف #{$movement->product_id}",
                'major_unit_name' => $majorUnit,
                'small_unit_name' => $product?->small_unit_name ?? 'باكت',
                'large_unit_name' => $majorUnit,
                'units_per_carton' => $unitsPerCarton,
                'is_carton_only' => $product !== null ? $product->isCartonOnly() : ($unitsPerCarton === 1),
                'cartons_qty' => $cartons,
                'small_units_qty' => $smallUnits,
                'total_small_units' => $baseUnits,
                'quantity_base_units' => $baseUnits,
                'estimated_value_yer' => $estimatedValue,
            ];
        })->values()->all();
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
