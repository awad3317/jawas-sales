<?php

namespace App\Services\Admin;

use App\Exceptions\DomainValidationException;
use App\Models\AdminSyncLog;
use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\Custody;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SettlementCycle;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VanStock;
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
                'closedByUser:id,name',
            ])
            ->where('status', 'open')
            ->orderByDesc('id')
            ->get();

        $closedCycles = SettlementCycle::query()
            ->with([
                'distributor:id,name,phone,region_id',
                'distributor.assignedRegions:id,name',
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
            'closedByUser:id,name',
        ]);

        $summary = $this->formatCycleSummaries(collect([$cycle]), $now)[0];

        $custodies = Custody::query()
            ->with(['items.product:id,sku,name,small_unit_name,large_unit_name,units_per_carton'])
            ->where('settlement_cycle_id', $cycle->id)
            ->orderByDesc('device_created_at')
            ->orderByDesc('id')
            ->get();

        $formattedCustodies = $custodies->map(static function (Custody $custody): array {
            $paperTotal = round((float) $custody->paper_invoice_total, 2);
            $calcTotal = round((float) $custody->calculated_total, 2);

            return [
                'id' => (int) $custody->id,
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
                'items' => $custody->items->map(static function ($item): array {
                    $product = $item->product;

                    return [
                        'id' => (int) $item->id,
                        'product_id' => (int) $item->product_id,
                        'product_name' => $product?->name ?? "صنف #{$item->product_id}",
                        'small_unit_name' => $product?->small_unit_name ?? 'باكت',
                        'large_unit_name' => $product?->large_unit_name ?? 'كرتون',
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
            ->with('customer:id,name')
            ->where('settlement_cycle_id', $cycle->id)
            ->orderByDesc('id')
            ->get();

        $payments = Payment::query()
            ->with('customer:id,name')
            ->where('settlement_cycle_id', $cycle->id)
            ->orderByDesc('id')
            ->get();

        $currenciesByCode = Currency::query()->get()->keyBy('code');

        $currencyBuckets = [];
        foreach ($payments as $payment) {
            $code = (string) ($payment->currency_code ?: 'YER');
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
            $currencyBuckets[$code]['total_original'] = round($currencyBuckets[$code]['total_original'] + (float) $payment->amount_original, 2);
            $currencyBuckets[$code]['total_base_yer'] = round($currencyBuckets[$code]['total_base_yer'] + (float) $payment->amount_base, 2);
            $currencyBuckets[$code]['transactions_count']++;
        }

        // Capture any cash-paid invoice that had no corresponding linked Payment row (e.g. direct fixture seeding)
        $paymentLinkedInvoiceIds = $payments->pluck('invoice_id')->filter()->flip();
        foreach ($invoices as $invoice) {
            if ((float) $invoice->paid_amount_base > 0.0 && ! $paymentLinkedInvoiceIds->has($invoice->id)) {
                $code = (string) ($invoice->currency_code ?: 'YER');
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
                $currencyBuckets[$code]['total_original'] = round($currencyBuckets[$code]['total_original'] + (float) $invoice->paid_amount_original, 2);
                $currencyBuckets[$code]['total_base_yer'] = round($currencyBuckets[$code]['total_base_yer'] + (float) $invoice->paid_amount_base, 2);
                $currencyBuckets[$code]['transactions_count']++;
            }
        }

        $cashSalesYer = round((float) $invoices->sum('paid_amount_base'), 2);
        $creditSalesYer = round((float) $invoices->sum('remaining_credit_base'), 2);
        $debtCollectionsYer = round((float) $payments->whereNull('invoice_id')->sum('amount_base'), 2);

        return [
            'cycle' => $summary,
            'custodies' => $formattedCustodies,
            'van_stocks' => $vanStocks,
            'financial_summary' => [
                'total_custodies_value_yer' => round((float) $custodies->sum('calculated_total'), 2),
                'total_sales_yer' => $summary['total_sales_yer'],
                'cash_sales_yer' => $cashSalesYer,
                'credit_sales_yer' => $creditSalesYer,
                'payments_collected_yer' => $summary['total_collections_yer'],
                'debt_collections_yer' => $debtCollectionsYer,
                'expected_cash_yer' => $summary['expected_cash_yer'],
                'actual_cash_yer' => $summary['actual_cash_yer'],
                'cash_variance_yer' => $summary['cash_variance_yer'],
                'currency_breakdown' => array_values($currencyBuckets),
            ],
            'recent_invoices' => $invoices->take(30)->map(static fn (Invoice $inv): array => [
                'id' => (int) $inv->id,
                'invoice_number' => (string) $inv->invoice_number,
                'customer_name' => $inv->customer?->name ?? 'بقالة',
                'payment_type' => (string) $inv->payment_type,
                'total_amount' => round((float) $inv->grand_total_base, 2),
                'paid_amount' => round((float) $inv->paid_amount_base, 2),
                'remaining_amount' => round((float) $inv->remaining_credit_base, 2),
                'issued_at' => ($inv->device_created_at ?? $inv->created_at)?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            ])->values()->all(),
            'recent_payments' => $payments->take(30)->map(static fn (Payment $pay): array => [
                'id' => (int) $pay->id,
                'receipt_number' => (string) $pay->receipt_number,
                'customer_name' => $pay->customer?->name ?? 'بقالة',
                'currency_code' => (string) $pay->currency_code,
                'amount_original' => round((float) $pay->amount_original, 2),
                'amount_base' => round((float) $pay->amount_base, 2),
                'is_invoice_linked' => $pay->invoice_id !== null,
                'paid_at' => ($pay->device_created_at ?? $pay->created_at)?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
            ])->values()->all(),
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

            $cycle = SettlementCycle::query()->create([
                'distributor_id' => $distributor->id,
                'status' => 'open',
                'opened_at' => $openedAt,
                'expected_cash' => '0.00',
                'received_cash' => '0.00',
                'cash_variance' => '0.00',
                'notes' => $notes,
            ]);

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'cycle_opened',
                'entity_type' => 'SettlementCycle',
                'entity_id' => $cycle->id,
                'old_values' => null,
                'new_values' => [
                    'distributor_id' => $distributor->id,
                    'distributor_name' => $distributor->name,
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
     * @param  array{actual_cash_yer: float|int|string, notes?: ?string}  $data
     * @return array<string, mixed>
     */
    public function closeCycle(User $admin, SettlementCycle $cycle, array $data): array
    {
        $closedCycle = DB::transaction(function () use ($admin, $cycle, $data): SettlementCycle {
            /** @var SettlementCycle $lockedCycle */
            $lockedCycle = SettlementCycle::query()
                ->whereKey($cycle->id)
                ->with('distributor:id,name')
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

            $expectedCashYer = round(max($invoicePaidSum, $linkedPaymentsSum) + $standalonePaymentsSum, 2);
            $actualCashYer = round((float) $data['actual_cash_yer'], 2);
            $cashVarianceYer = round($actualCashYer - $expectedCashYer, 2);

            // Capture and close remaining van stocks cleanly so next cycle starts at 0
            $vanStocks = VanStock::query()
                ->where('distributor_id', $lockedCycle->distributor_id)
                ->where('quantity_base_units', '>', 0)
                ->with('product:id,name,units_per_carton,small_unit_name,large_unit_name')
                ->lockForUpdate()
                ->get();

            $remainingStockSummary = [];
            foreach ($vanStocks as $vanStock) {
                $qty = (int) $vanStock->quantity_base_units;
                if ($qty <= 0) {
                    continue;
                }

                $split = $vanStock->splitBaseUnits();
                $remainingStockSummary[] = [
                    'product_id' => (int) $vanStock->product_id,
                    'product_name' => $vanStock->product?->name ?? "صنف #{$vanStock->product_id}",
                    'quantity_base_units' => $qty,
                    'cartons_qty' => $split['cartons'],
                    'small_units_qty' => $split['packets'],
                ];

                StockMovement::query()->create([
                    'distributor_id' => $lockedCycle->distributor_id,
                    'product_id' => $vanStock->product_id,
                    'settlement_cycle_id' => $lockedCycle->id,
                    'movement_type' => 'settlement_carryover',
                    'reference_type' => 'settlement_cycle',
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
                'notes' => $notes,
            ]);

            $hasVariance = abs($cashVarianceYer) > 0.009;
            $varianceText = 'مطابق (0 ر.ي)';
            if ($cashVarianceYer < -0.009) {
                $varianceText = 'عجز نقدي بمبلغ '.number_format(abs($cashVarianceYer), 2).' ر.ي';
            } elseif ($cashVarianceYer > 0.009) {
                $varianceText = 'زيادة نقدية بمبلغ '.number_format($cashVarianceYer, 2).' ر.ي';
            }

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
                    'remaining_van_stocks' => $remainingStockSummary,
                    'notes' => $notes,
                    'summary' => "تصفية وإغلاق الدورة #{$lockedCycle->id} للموزع {$distributorName}: المُسلّم ".number_format($actualCashYer, 2)." ر.ي ({$varianceText})",
                ],
                'is_red_flag' => $hasVariance,
                'device_created_at' => $now,
                'created_at' => $now,
            ]);

            return $lockedCycle->fresh() ?? $lockedCycle;
        });

        return $this->getCycleAuditDetail($closedCycle);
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
            ->selectRaw('settlement_cycle_id, COUNT(*) as cnt, SUM(grand_total_base) as total_sales, SUM(paid_amount_base) as paid_sales')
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

        return $cycles->map(function (SettlementCycle $cycle) use (
            $now,
            $custodyAggs,
            $invoiceAggs,
            $paymentAggs,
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

            $isClosed = $cycle->status === 'closed';

            return [
                'id' => (int) $cycle->id,
                'distributor_id' => (int) $cycle->distributor_id,
                'distributor_name' => $distributor?->name ?? 'موزع غير معروف',
                'distributor_phone' => Customer::formatLocalPhone($distributor?->phone),
                'regions' => $assignedRegionNames,
                'status' => (string) $cycle->status,
                'opened_at' => $openedAtAden->toIso8601String(),
                'closed_at' => $cycle->closed_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
                'closed_by_name' => $cycle->closedByUser?->name,
                'days_open' => $daysOpen,
                'hours_open' => $hoursOpen,
                'total_hours_open' => $totalHoursOpen,
                'severity' => $severity,
                'custodies_count' => (int) ($custodyStats?->cnt ?? 0),
                'unmatched_custodies_count' => (int) ($custodyStats?->unmatched_cnt ?? 0),
                'total_custodies_value_yer' => round((float) ($custodyStats?->total_val ?? 0.0), 2),
                'invoices_count' => (int) ($invStats?->cnt ?? 0),
                'payments_count' => (int) ($payStats?->cnt ?? 0),
                'total_sales_yer' => $totalSales,
                'total_collections_yer' => $totalCollections,
                'expected_cash_yer' => $expectedCash,
                'actual_cash_yer' => $isClosed ? round((float) $cycle->received_cash, 2) : null,
                'received_cash' => number_format((float) $cycle->received_cash, 2, '.', ''),
                'cash_variance_yer' => $isClosed ? round((float) $cycle->cash_variance, 2) : null,
                'cash_variance' => number_format((float) $cycle->cash_variance, 2, '.', ''),
                'notes' => $cycle->notes,
            ];
        })->values()->all();
    }

    /**
     * Resolve current van stocks for an open cycle or carryover settlement stock for a closed cycle.
     *
     * @return list<array<string, mixed>>
     */
    private function resolveCycleVanStocks(SettlementCycle $cycle): array
    {
        if ($cycle->status === 'open') {
            $stocks = VanStock::query()
                ->with('product:id,sku,name,small_unit_name,large_unit_name,units_per_carton')
                ->where('distributor_id', $cycle->distributor_id)
                ->where('quantity_base_units', '>', 0)
                ->orderBy('product_id')
                ->get();

            return $stocks->map(static function (VanStock $stock): array {
                $product = $stock->product;
                $unitsPerCarton = max(1, (int) ($product?->units_per_carton ?? 12));
                $baseUnits = (int) $stock->quantity_base_units;

                return [
                    'product_id' => (int) $stock->product_id,
                    'sku' => $product?->sku,
                    'product_name' => $product?->name ?? "صنف #{$stock->product_id}",
                    'small_unit_name' => $product?->small_unit_name ?? 'باكت',
                    'large_unit_name' => $product?->large_unit_name ?? 'كرتون',
                    'units_per_carton' => $unitsPerCarton,
                    'quantity_base_units' => $baseUnits,
                    'cartons_qty' => intdiv($baseUnits, $unitsPerCarton),
                    'small_units_qty' => $baseUnits % $unitsPerCarton,
                ];
            })->values()->all();
        }

        $carryovers = StockMovement::query()
            ->with('product:id,sku,name,small_unit_name,large_unit_name,units_per_carton')
            ->where('settlement_cycle_id', $cycle->id)
            ->where('movement_type', 'settlement_carryover')
            ->where('reference_type', 'settlement_cycle')
            ->where('reference_id', $cycle->id)
            ->orderBy('product_id')
            ->get();

        return $carryovers->map(static function (StockMovement $movement): array {
            $product = $movement->product;
            $unitsPerCarton = max(1, (int) ($product?->units_per_carton ?? 12));
            $baseUnits = abs((int) $movement->quantity_change);

            return [
                'product_id' => (int) $movement->product_id,
                'sku' => $product?->sku,
                'product_name' => $product?->name ?? "صنف #{$movement->product_id}",
                'small_unit_name' => $product?->small_unit_name ?? 'باكت',
                'large_unit_name' => $product?->large_unit_name ?? 'كرتون',
                'units_per_carton' => $unitsPerCarton,
                'quantity_base_units' => $baseUnits,
                'cartons_qty' => intdiv($baseUnits, $unitsPerCarton),
                'small_units_qty' => $baseUnits % $unitsPerCarton,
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
