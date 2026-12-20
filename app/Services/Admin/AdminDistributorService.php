<?php

namespace App\Services\Admin;

use App\Exceptions\DomainValidationException;
use App\Http\Resources\Admin\AdminDistributorResource;
use App\Models\AdminSyncLog;
use App\Models\AuditLog;
use App\Models\Custody;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\DistributorProductClearance;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Region;
use App\Models\SalesReturn;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Models\VanStock;
use App\Services\CurrencyExchangeService;
use App\Services\SalesReturnService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminDistributorService
{
    public function __construct(
        public AdminCycleService $cycleService,
        public AdminTransactionService $transactionService,
    ) {}

    /**
     * List all field distributors with assigned routes, open cycle summary, and route store counts (zero N+1).
     *
     * @return Collection<int, User>
     */
    public function listDistributors(): Collection
    {
        $distributors = User::query()
            ->where('role', 'distributor')
            ->with([
                'assignedRegions:id,name,is_active',
                'settlementCycles' => fn ($query) => $query
                    ->select(['id', 'distributor_id', 'status', 'opened_at', 'expected_cash'])
                    ->where('status', 'open')
                    ->latest('opened_at'),
            ])
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return $this->hydrateCustomerCounts($distributors);
    }

    /**
     * Idempotently create a field distributor account and sync its distributor_region routes.
     *
     * @param  array{
     *     client_uuid?: ?string,
     *     name: string,
     *     phone: string,
     *     password: string,
     *     email?: ?string,
     *     is_active?: bool,
     *     region_ids?: list<int|string>,
     *     device_created_at?: ?string
     * }  $data
     * @return array{distributor: User, created: bool}
     */
    public function create(User $admin, array $data): array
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
                    $existingUser = User::query()
                        ->where('role', 'distributor')
                        ->find($existingLog->entity_id);

                    if ($existingUser !== null) {
                        return [
                            'distributor' => $this->loadDistributorRelations($existingUser),
                            'created' => false,
                        ];
                    }
                }
            }

            $normalizedPhone = Customer::normalizeYemeniPhone((string) $data['phone']);
            if ($normalizedPhone === null || preg_match('/^967\d{9}$/', $normalizedPhone) !== 1) {
                throw DomainValidationException::withMessage('phone', 'رقم الهاتف يجب أن يتكون من 9 أرقام صحيحة.');
            }

            if (User::query()->where('phone', $normalizedPhone)->exists()) {
                throw DomainValidationException::withMessage('phone', 'رقم الهاتف مسجل مسبقاً لمستخدم آخر.');
            }

            $cleanEmail = isset($data['email']) && trim((string) $data['email']) !== ''
                ? strtolower(trim((string) $data['email']))
                : null;

            if ($cleanEmail !== null && User::query()->whereRaw('LOWER(email) = ?', [$cleanEmail])->exists()) {
                throw DomainValidationException::withMessage('email', 'البريد الإلكتروني مسجل مسبقاً.');
            }

            $regionIds = $this->validateAndNormalizeRegionIds($data['region_ids'] ?? []);
            $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;
            $now = now('Asia/Aden');
            $deviceCreatedAt = $this->parseTimestamp($data['device_created_at'] ?? null);

            $distributor = User::query()->create([
                'name' => trim((string) $data['name']),
                'phone' => $normalizedPhone,
                'email' => $cleanEmail,
                'password' => Hash::make((string) $data['password']),
                'role' => 'distributor',
                'region_id' => $regionIds[0] ?? null,
                'is_active' => $isActive,
            ]);

            if ($regionIds !== []) {
                $distributor->assignedRegions()->sync($regionIds);
            }

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'distributor_created',
                'entity_type' => 'User',
                'entity_id' => $distributor->id,
                'old_values' => null,
                'new_values' => [
                    'name' => $distributor->name,
                    'phone' => $distributor->phone,
                    'region_ids' => $regionIds,
                    'is_active' => (bool) $distributor->is_active,
                    'summary' => "إضافة موزع جديد: {$distributor->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $deviceCreatedAt,
                'created_at' => $now,
            ]);

            if ($clientUuid !== null) {
                AdminSyncLog::query()->create([
                    'client_uuid' => $clientUuid,
                    'admin_id' => $admin->id,
                    'action_type' => 'distributor.create',
                    'entity_id' => $distributor->id,
                    'result_payload' => ['distributor_id' => $distributor->id, 'phone' => $distributor->phone],
                    'device_created_at' => $deviceCreatedAt,
                ]);
            }

            return [
                'distributor' => $this->loadDistributorRelations($distributor),
                'created' => true,
            ];
        });
    }

    /**
     * Update distributor profile, optional password, status, and assigned route regions.
     *
     * @param  array{
     *     name: string,
     *     phone: string,
     *     password?: ?string,
     *     email?: ?string,
     *     is_active?: bool,
     *     region_ids?: list<int|string>,
     *     device_created_at?: ?string
     * }  $data
     */
    public function update(User $admin, User $distributor, array $data): User
    {
        $this->ensureTargetIsDistributor($distributor);

        return DB::transaction(function () use ($admin, $distributor, $data): User {
            /** @var User $locked */
            $locked = User::query()
                ->whereKey($distributor->id)
                ->with('assignedRegions:id,name')
                ->lockForUpdate()
                ->firstOrFail();

            $normalizedPhone = Customer::normalizeYemeniPhone((string) $data['phone']);
            if ($normalizedPhone === null || preg_match('/^967\d{9}$/', $normalizedPhone) !== 1) {
                throw DomainValidationException::withMessage('phone', 'رقم الهاتف يجب أن يتكون من 9 أرقام صحيحة.');
            }

            if (User::query()->where('phone', $normalizedPhone)->whereKeyNot($locked->id)->exists()) {
                throw DomainValidationException::withMessage('phone', 'رقم الهاتف مسجل مسبقاً لمستخدم آخر.');
            }

            $cleanEmail = array_key_exists('email', $data)
                ? ($data['email'] !== null && trim((string) $data['email']) !== ''
                    ? strtolower(trim((string) $data['email']))
                    : null)
                : $locked->email;

            if (
                $cleanEmail !== null
                && User::query()->whereRaw('LOWER(email) = ?', [$cleanEmail])->whereKeyNot($locked->id)->exists()
            ) {
                throw DomainValidationException::withMessage('email', 'البريد الإلكتروني مسجل مسبقاً.');
            }

            $oldValues = [
                'name' => $locked->name,
                'phone' => $locked->phone,
                'email' => $locked->email,
                'is_active' => (bool) $locked->is_active,
                'region_ids' => $locked->assignedRegions->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
            ];

            $newActive = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : (bool) $locked->is_active;

            $updatePayload = [
                'name' => trim((string) $data['name']),
                'phone' => $normalizedPhone,
                'email' => $cleanEmail,
                'is_active' => $newActive,
            ];

            if (isset($data['password']) && is_string($data['password']) && trim($data['password']) !== '') {
                $updatePayload['password'] = Hash::make($data['password']);
            }

            $newRegionIds = $oldValues['region_ids'];
            if (array_key_exists('region_ids', $data)) {
                $newRegionIds = $this->validateAndNormalizeRegionIds($data['region_ids'] ?? []);
                $updatePayload['region_id'] = $newRegionIds[0] ?? null;
                $locked->assignedRegions()->sync($newRegionIds);
            }

            $locked->update($updatePayload);

            if (! $newActive) {
                $locked->tokens()->delete();
            }

            $now = now('Asia/Aden');
            $deviceCreatedAt = $this->parseTimestamp($data['device_created_at'] ?? null);

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'distributor_updated',
                'entity_type' => 'User',
                'entity_id' => $locked->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'name' => $locked->name,
                    'phone' => $locked->phone,
                    'is_active' => (bool) $locked->is_active,
                    'region_ids' => $newRegionIds,
                    'summary' => "تعديل بيانات الموزع: {$locked->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $deviceCreatedAt,
                'created_at' => $now,
            ]);

            return $this->loadDistributorRelations($locked->fresh() ?? $locked);
        });
    }

    /**
     * Toggle a distributor's active status, revoking all Sanctum tokens immediately on deactivation.
     */
    public function toggle(User $admin, User $distributor, ?string $deviceCreatedAt = null): User
    {
        $this->ensureTargetIsDistributor($distributor);

        return DB::transaction(function () use ($admin, $distributor, $deviceCreatedAt): User {
            /** @var User $locked */
            $locked = User::query()->whereKey($distributor->id)->lockForUpdate()->firstOrFail();

            $oldActive = (bool) $locked->is_active;
            $locked->update(['is_active' => ! $oldActive]);

            if (! $locked->is_active) {
                $locked->tokens()->delete();
            }

            $now = now('Asia/Aden');
            $actionText = $locked->is_active ? 'تفعيل حساب' : 'تعطيل وسحب جلسات';

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'distributor_toggled',
                'entity_type' => 'User',
                'entity_id' => $locked->id,
                'old_values' => ['is_active' => $oldActive],
                'new_values' => [
                    'is_active' => (bool) $locked->is_active,
                    'summary' => "{$actionText} الموزع: {$locked->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $this->parseTimestamp($deviceCreatedAt),
                'created_at' => $now,
            ]);

            return $this->loadDistributorRelations($locked->fresh() ?? $locked);
        });
    }

    /**
     * Sync distributor_region pivot table for a distributor's assigned routes.
     *
     * @param  list<int|string>  $regionIds
     */
    public function assignRegions(User $admin, User $distributor, array $regionIds, ?string $deviceCreatedAt = null): User
    {
        $this->ensureTargetIsDistributor($distributor);

        return DB::transaction(function () use ($admin, $distributor, $regionIds, $deviceCreatedAt): User {
            /** @var User $locked */
            $locked = User::query()
                ->whereKey($distributor->id)
                ->with('assignedRegions:id,name')
                ->lockForUpdate()
                ->firstOrFail();

            $oldIds = $locked->assignedRegions->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
            $normalizedIds = $this->validateAndNormalizeRegionIds($regionIds);

            $locked->assignedRegions()->sync($normalizedIds);
            $locked->update(['region_id' => $normalizedIds[0] ?? null]);

            $now = now('Asia/Aden');

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'distributor_regions_updated',
                'entity_type' => 'User',
                'entity_id' => $locked->id,
                'old_values' => ['region_ids' => $oldIds],
                'new_values' => [
                    'region_ids' => $normalizedIds,
                    'summary' => "تحديث مناطق خط سير الموزع: {$locked->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $this->parseTimestamp($deviceCreatedAt),
                'created_at' => $now,
            ]);

            return $this->loadDistributorRelations($locked->fresh() ?? $locked);
        });
    }

    /**
     * Clear the distributor's device lock (device_id = null), revoke active Sanctum tokens, and record audit log.
     */
    public function resetDevice(User $admin, User $distributor, ?string $deviceCreatedAt = null): User
    {
        $this->ensureTargetIsDistributor($distributor);

        return DB::transaction(function () use ($admin, $distributor, $deviceCreatedAt): User {
            /** @var User $locked */
            $locked = User::query()->whereKey($distributor->id)->lockForUpdate()->firstOrFail();

            $oldDeviceId = $locked->device_id;
            $locked->update(['device_id' => null]);
            $revokedTokens = $locked->tokens()->delete();

            $now = now('Asia/Aden');

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'distributor_device_reset',
                'entity_type' => 'User',
                'entity_id' => $locked->id,
                'old_values' => ['device_id' => $oldDeviceId],
                'new_values' => [
                    'device_id' => null,
                    'revoked_tokens' => $revokedTokens,
                    'summary' => "تصفير قفل الجهاز للموزع: {$locked->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $this->parseTimestamp($deviceCreatedAt),
                'created_at' => $now,
            ]);

            return $this->loadDistributorRelations($locked->fresh() ?? $locked);
        });
    }

    public function loadDistributorRelations(User $distributor): User
    {
        $distributor->load([
            'assignedRegions:id,name,is_active',
            'settlementCycles' => fn ($query) => $query
                ->select(['id', 'distributor_id', 'status', 'opened_at', 'expected_cash'])
                ->where('status', 'open')
                ->latest('opened_at'),
        ]);

        return $this->hydrateCustomerCounts(new Collection([$distributor]))->firstOrFail();
    }

    /**
     * Build a complete operational and financial distributor profile with zero N+1 queries.
     *
     * @return array<string, mixed>
     */
    public function getProfile(User $distributor): array
    {
        $this->ensureTargetIsDistributor($distributor);

        $now = now('Asia/Aden');
        $loadedDistributor = $this->loadDistributorRelations($distributor);
        $distributorArray = (new AdminDistributorResource($loadedDistributor))->resolve();
        $distributorArray['regions'] = $distributorArray['assigned_regions'] ?? [];
        $distributorArray['created_at'] = $loadedDistributor->created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String();

        $cycles = SettlementCycle::query()
            ->with([
                'distributor:id,name,phone,region_id',
                'distributor.assignedRegions:id,name',
                'openedBy:id,name',
                'closedBy:id,name',
                'closedByUser:id,name',
            ])
            ->where('distributor_id', $loadedDistributor->id)
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END ASC")
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $cyclesHistory = $this->cycleService->formatCycleSummaries($cycles, $now);

        /** @var SettlementCycle|null $activeCycleModel */
        $activeCycleModel = $cycles->firstWhere('status', 'open');
        $activeCycleSummary = null;
        if ($activeCycleModel !== null) {
            foreach ($cyclesHistory as $cItem) {
                if ((int) $cItem['id'] === (int) $activeCycleModel->id) {
                    $activeCycleSummary = $cItem;
                    break;
                }
            }
        }

        $pendingCarryover = null;
        if ($activeCycleModel === null) {
            /** @var SettlementCycle|null $pendingCycle */
            $pendingCycle = SettlementCycle::query()
                ->where('distributor_id', $loadedDistributor->id)
                ->where('status', 'closed')
                ->where('remaining_stock_action', 'carry_over')
                ->whereNull('carried_over_to_cycle_id')
                ->orderByDesc('id')
                ->first();

            if ($pendingCycle !== null) {
                $pendingItems = is_array($pendingCycle->remaining_stock_snapshot) ? $pendingCycle->remaining_stock_snapshot : [];
                $pendingCurrMap = [];
                $missingPids = [];
                foreach ($pendingItems as $pi) {
                    if (is_array($pi) && empty($pi['currency_code']) && ! empty($pi['product_id'])) {
                        $missingPids[] = (int) $pi['product_id'];
                    }
                }
                $pidCurrMap = $missingPids !== []
                    ? Product::query()->whereIn('id', array_unique($missingPids))->pluck('currency_code', 'id')->all()
                    : [];
                foreach ($pendingItems as &$pi) {
                    if (! is_array($pi)) {
                        continue;
                    }
                    $pid = (int) ($pi['product_id'] ?? 0);
                    $curr = strtoupper(trim((string) ($pi['currency_code'] ?? ($pidCurrMap[$pid] ?? 'SAR'))));
                    $pi['currency_code'] = $curr;
                    $val = round((float) ($pi['estimated_value'] ?? $pi['estimated_value_yer'] ?? 0.0), 2);
                    $pi['estimated_value'] = $val;
                    $pendingCurrMap[$curr] = ($pendingCurrMap[$curr] ?? 0.0) + $val;
                }
                unset($pi);

                $pendingCarryover = [
                    'from_cycle_id' => (int) $pendingCycle->id,
                    'closed_at' => $pendingCycle->closed_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
                    'value_yer' => round((float) $pendingCycle->remaining_stock_value_yer, 2),
                    'value_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($pendingCurrMap),
                    'items' => $pendingItems,
                ];
            }
        }

        $vanStocksRows = VanStock::query()
            ->with('product:id,sku,major_unit_name,name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code')
            ->where('distributor_id', $loadedDistributor->id)
            ->where('quantity_base_units', '>', 0)
            ->orderBy('product_id')
            ->get();
        $vanSnapshot = $this->cycleService->buildVanStockSnapshot($vanStocksRows);

        $productsById = $vanStocksRows
            ->pluck('product')
            ->filter()
            ->keyBy('id');

        $activeClearancesByProduct = DistributorProductClearance::query()
            ->activeAvailable()
            ->with(['createdBy:id,name', 'product:id,sku,major_unit_name,name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code'])
            ->where('distributor_id', $loadedDistributor->id)
            ->orderByDesc('id')
            ->get()
            ->keyBy('product_id');

        $vanSnapshot['items'] = array_map(function (array $item) use ($activeClearancesByProduct, $productsById): array {
            $pid = (int) ($item['product_id'] ?? 0);
            /** @var DistributorProductClearance|null $clearance */
            $clearance = $activeClearancesByProduct->get($pid);
            /** @var Product|null $prod */
            $prod = $productsById->get($pid) ?? ($clearance?->relationLoaded('product') ? $clearance->product : null);
            $item['whole_cartons'] = (int) ($item['cartons_qty'] ?? 0);
            $item['active_clearance'] = $clearance !== null ? $this->formatDistributorClearance($clearance, $prod) : null;

            return $item;
        }, $vanSnapshot['items']);

        // Current Cycle Financial Stats
        $currentStats = [
            'total_custodies_yer' => 0.0,
            'custodies_by_currency' => [],
            'carried_over_value_yer' => 0.0,
            'carried_over_by_currency' => [],
            'total_sales_yer' => 0.0,
            'sales_by_currency' => [],
            'cash_sales_yer' => 0.0,
            'cash_sales_by_currency' => [],
            'credit_sales_yer' => 0.0,
            'credit_sales_by_currency' => [],
            'payments_collected_yer' => 0.0,
            'collections_by_currency' => [],
            'expected_cash_yer' => 0.0,
            'expected_cash_by_currency' => [],
            'invoices_count' => 0,
            'payments_count' => 0,
            'returns_count' => 0,
            'credit_returns_yer' => 0.0,
            'cash_returns_yer' => 0.0,
            'total_returns_yer' => 0.0,
            'credit_returns_by_currency' => [],
            'cash_returns_by_currency' => [],
            'total_returns_by_currency' => [],
            'currency_breakdown' => [],
        ];

        if ($activeCycleModel !== null) {
            $cycleCustodies = Custody::query()
                ->where('settlement_cycle_id', $activeCycleModel->id)
                ->get(['currency_code', 'calculated_total']);
            $cycleCustodiesYer = (float) $cycleCustodies->sum('calculated_total');
            $carriedInYer = $activeCycleModel->carried_over_from_cycle_id !== null
                ? (float) (SettlementCycle::query()->whereKey($activeCycleModel->carried_over_from_cycle_id)->value('remaining_stock_value_yer') ?? 0.0)
                : 0.0;

            $cycleInvoices = Invoice::query()
                ->where('settlement_cycle_id', $activeCycleModel->id)
                ->get(['id', 'currency_code', 'grand_total_original', 'grand_total_base', 'paid_amount_base', 'paid_amount_original', 'remaining_credit_base']);
            $cyclePayments = Payment::query()
                ->where('settlement_cycle_id', $activeCycleModel->id)
                ->get(['id', 'invoice_id', 'currency_code', 'paid_currency_code', 'paid_amount', 'amount_original', 'amount_base']);

            $cycleReturnsSummary = SalesReturnService::summarizeReturnsByCycle([(int) $activeCycleModel->id])[(int) $activeCycleModel->id] ?? [
                'credit_returns_by_currency' => [],
                'cash_returns_by_currency' => [],
                'total_returns_by_currency' => [],
                'credit_returns_base' => 0.0,
                'cash_returns_base' => 0.0,
                'total_returns_base' => 0.0,
                'returns_count' => 0,
            ];

            $paidSales = (float) $cycleInvoices->sum('paid_amount_base');
            $linkedPayments = (float) $cyclePayments->whereNotNull('invoice_id')->sum('amount_base');
            $standalonePayments = (float) $cyclePayments->whereNull('invoice_id')->sum('amount_base');
            $expectedCash = round(max($paidSales, $linkedPayments) + $standalonePayments - (float) $cycleReturnsSummary['cash_returns_base'], 2);

            $cusCurrMap = [];
            foreach ($cycleCustodies as $cc) {
                $curr = strtoupper(trim((string) ($cc->currency_code ?: 'SAR')));
                $cusCurrMap[$curr] = ($cusCurrMap[$curr] ?? 0.0) + (float) $cc->calculated_total;
            }

            $currentStats = [
                'total_custodies_yer' => round($cycleCustodiesYer, 2),
                'custodies_by_currency' => CurrencyExchangeService::normalizeCurrencyTotals($cusCurrMap),
                'carried_over_value_yer' => round($carriedInYer, 2),
                'carried_over_by_currency' => [],
                'total_sales_yer' => round((float) $cycleInvoices->sum('grand_total_base'), 2),
                'sales_by_currency' => $activeCycleSummary['sales_by_currency'] ?? [],
                'cash_sales_yer' => round($paidSales, 2),
                'cash_sales_by_currency' => $activeCycleSummary['cash_sales_by_currency'] ?? [],
                'credit_sales_yer' => round((float) $cycleInvoices->sum('remaining_credit_base'), 2),
                'credit_sales_by_currency' => $activeCycleSummary['credit_sales_by_currency'] ?? [],
                'payments_collected_yer' => $expectedCash,
                'collections_by_currency' => $activeCycleSummary['collections_by_currency'] ?? [],
                'expected_cash_yer' => $expectedCash,
                'expected_cash_by_currency' => $activeCycleSummary['expected_cash_by_currency'] ?? [],
                'invoices_count' => $cycleInvoices->count(),
                'payments_count' => $cyclePayments->count(),
                'returns_count' => (int) $cycleReturnsSummary['returns_count'],
                'credit_returns_yer' => (float) $cycleReturnsSummary['credit_returns_base'],
                'cash_returns_yer' => (float) $cycleReturnsSummary['cash_returns_base'],
                'total_returns_yer' => (float) $cycleReturnsSummary['total_returns_base'],
                'credit_returns_by_currency' => $cycleReturnsSummary['credit_returns_by_currency'],
                'cash_returns_by_currency' => $cycleReturnsSummary['cash_returns_by_currency'],
                'total_returns_by_currency' => $cycleReturnsSummary['total_returns_by_currency'],
                'currency_breakdown' => $this->cycleService->buildCurrencyBreakdown($cycleInvoices, $cyclePayments),
            ];
        }

        // Lifetime Financial Aggregates (Constant O(1) queries)
        $lifetimeInvAgg = Invoice::query()
            ->where('distributor_id', $loadedDistributor->id)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(grand_total_base), 0) as total_sales, COALESCE(SUM(paid_amount_base), 0) as paid_sales')
            ->first();
        $lifetimePayAgg = Payment::query()
            ->where('distributor_id', $loadedDistributor->id)
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(amount_base), 0) as total_payments, COALESCE(SUM(CASE WHEN invoice_id IS NOT NULL THEN amount_base ELSE 0 END), 0) as linked_payments, COALESCE(SUM(CASE WHEN invoice_id IS NULL THEN amount_base ELSE 0 END), 0) as standalone_payments')
            ->first();
        $lifetimeCycleAgg = SettlementCycle::query()
            ->where('distributor_id', $loadedDistributor->id)
            ->selectRaw("COUNT(*) as total_cnt, SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) as closed_cnt")
            ->first();

        $lifetimeSalesCurrRaw = Invoice::query()
            ->where('distributor_id', $loadedDistributor->id)
            ->selectRaw("COALESCE(NULLIF(currency_code, ''), 'SAR') as curr, COALESCE(SUM(grand_total_original), 0) as total_sales")
            ->groupBy('curr')
            ->pluck('total_sales', 'curr')
            ->all();
        $lifetimeSalesByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($lifetimeSalesCurrRaw);

        $lifetimePayCurrRaw = Payment::query()
            ->where('distributor_id', $loadedDistributor->id)
            ->selectRaw("CASE WHEN paid_amount IS NOT NULL AND COALESCE(paid_currency_code, '') != '' THEN paid_currency_code ELSE currency_code END as curr, COALESCE(SUM(COALESCE(paid_amount, amount_original)), 0) as total_paid")
            ->groupBy('curr')
            ->pluck('total_paid', 'curr')
            ->all();
        $lifetimeCollectionsByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($lifetimePayCurrRaw);

        $lifetimeCollections = round(
            max((float) ($lifetimeInvAgg?->paid_sales ?? 0.0), (float) ($lifetimePayAgg?->linked_payments ?? 0.0))
                + (float) ($lifetimePayAgg?->standalone_payments ?? 0.0),
            2
        );

        $lifetimeStats = [
            'total_sales_yer' => round((float) ($lifetimeInvAgg?->total_sales ?? 0.0), 2),
            'sales_by_currency' => $lifetimeSalesByCurrency,
            'total_collections_yer' => $lifetimeCollections,
            'collections_by_currency' => $lifetimeCollectionsByCurrency,
            'total_invoices_count' => (int) ($lifetimeInvAgg?->cnt ?? 0),
            'total_payments_count' => (int) ($lifetimePayAgg?->cnt ?? 0),
            'total_cycles_count' => (int) ($lifetimeCycleAgg?->total_cnt ?? 0),
            'closed_cycles_count' => (int) ($lifetimeCycleAgg?->closed_cnt ?? 0),
        ];

        // Recent Custodies (15)
        $recentCustodies = Custody::query()
            ->with(['items.product:id,major_unit_name,name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,currency_code'])
            ->where('distributor_id', $loadedDistributor->id)
            ->orderByDesc('device_created_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(static function (Custody $custody): array {
                return [
                    'id' => (int) $custody->id,
                    'settlement_cycle_id' => (int) $custody->settlement_cycle_id,
                    'currency_code' => strtoupper(trim((string) ($custody->currency_code ?: 'SAR'))),
                    'paper_invoice_number' => (string) $custody->paper_invoice_number,
                    'paper_invoice_total' => round((float) $custody->paper_invoice_total, 2),
                    'calculated_total' => round((float) $custody->calculated_total, 2),
                    'is_matched' => (bool) $custody->is_matched,
                    'paper_photo_url' => $custody->paper_photo_path ? "/api/v1/admin/custodies/{$custody->id}/photo" : null,
                    'items_count' => $custody->items->count(),
                    'device_created_at' => $custody->device_created_at?->copy()->setTimezone('Asia/Aden')->toIso8601String(),
                ];
            })
            ->values()
            ->all();

        // Recent Invoices (20) & Payments (20)
        $recentInvoices = Invoice::query()
            ->with([
                'customer:id,name,phone,region_id,address,current_balance',
                'customer.region:id,name',
                'customerAccount:id,customer_id,currency_code',
                'distributor:id,name',
                'items.product:id,name,sku,major_unit_name,small_unit_name,large_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code',
            ])
            ->where('distributor_id', $loadedDistributor->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn (Invoice $inv): array => $this->transactionService->formatInvoiceItem($inv, $now))
            ->values()
            ->all();

        $recentPayments = Payment::query()
            ->with([
                'customer:id,name,phone,region_id,address,current_balance',
                'customer.region:id,name',
                'customerAccount:id,customer_id,currency_code',
                'distributor:id,name',
                'currency:code,name_ar,symbol',
                'invoice:id,invoice_number',
            ])
            ->where('distributor_id', $loadedDistributor->id)
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn (Payment $pay): array => $this->transactionService->formatPaymentItem($pay, $now))
            ->values()
            ->all();

        $recentSalesReturns = SalesReturn::query()
            ->with([
                'invoice:id,invoice_number',
                'customer:id,name',
                'distributor:id,name',
                'items.product:id,name,major_unit_name,large_unit_name,small_unit_name,units_per_carton,is_carton_only,currency_code',
            ])
            ->where('distributor_id', $loadedDistributor->id)
            ->orderByDesc('returned_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(static fn (SalesReturn $ret): array => SalesReturnService::formatReturnSummary($ret))
            ->values()
            ->all();

        // Route Customers ordered by highest balance + Route Market Debt by Currency
        $assignedRegionIds = $loadedDistributor->assignedRegions->pluck('id')->all();
        $marketDebtByCurrency = [];
        if ($assignedRegionIds !== []) {
            $routeDebtRaw = CustomerAccount::query()
                ->join('customers', 'customers.id', '=', 'customer_accounts.customer_id')
                ->whereIn('customers.region_id', $assignedRegionIds)
                ->where('customers.is_active', true)
                ->where('customer_accounts.is_active', true)
                ->where('customer_accounts.current_balance', '>', 0)
                ->selectRaw('customer_accounts.currency_code as curr, COALESCE(SUM(customer_accounts.current_balance), 0) as total_debt')
                ->groupBy('customer_accounts.currency_code')
                ->pluck('total_debt', 'curr')
                ->all();
            $marketDebtByCurrency = CurrencyExchangeService::normalizeCurrencyTotals($routeDebtRaw);
        }

        $routeCustomers = $assignedRegionIds === []
            ? []
            : Customer::query()
                ->with([
                    'region:id,name',
                    'accounts' => fn ($q) => $q->orderBy('id'),
                ])
                ->whereIn('region_id', $assignedRegionIds)
                ->orderByDesc('current_balance')
                ->orderBy('name')
                ->get()
                ->map(static function (Customer $customer): array {
                    $bal = round((float) $customer->current_balance, 2);

                    return [
                        'id' => (int) $customer->id,
                        'name' => (string) $customer->name,
                        'phone_local' => Customer::formatLocalPhone($customer->phone),
                        'region_id' => $customer->region_id !== null ? (int) $customer->region_id : null,
                        'region_name' => $customer->region?->name,
                        'current_balance' => number_format($bal, 2, '.', ''),
                        'balance_status' => $bal > 0.009 ? 'debt' : ($bal < -0.009 ? 'credit' : 'settled'),
                        'is_active' => (bool) $customer->is_active,
                        'accounts' => $customer->accounts->map(static fn (CustomerAccount $acc): array => [
                            'id' => (int) $acc->id,
                            'currency_code' => (string) $acc->currency_code,
                            'opening_balance' => number_format((float) $acc->opening_balance, 2, '.', ''),
                            'current_balance' => number_format((float) $acc->current_balance, 2, '.', ''),
                            'is_active' => (bool) $acc->is_active,
                        ])->values()->all(),
                    ];
                })
                ->values()
                ->all();

        return [
            'distributor' => $distributorArray,
            'active_cycle' => $activeCycleSummary,
            'pending_carryover' => $pendingCarryover,
            'van_stocks' => $vanSnapshot['items'],
            'total_van_stock_value_yer' => $vanSnapshot['total_value_yer'],
            'total_van_stock_value_by_currency' => $vanSnapshot['value_by_currency'],
            'remaining_stock_value_by_currency' => $vanSnapshot['value_by_currency'],
            'market_debt_by_currency' => $marketDebtByCurrency,
            'expected_cash_by_currency' => $currentStats['expected_cash_by_currency'],
            'sales_by_currency' => $currentStats['sales_by_currency'],
            'collections_by_currency' => $currentStats['collections_by_currency'],
            'credit_returns_by_currency' => $currentStats['credit_returns_by_currency'],
            'cash_returns_by_currency' => $currentStats['cash_returns_by_currency'],
            'total_returns_by_currency' => $currentStats['total_returns_by_currency'],
            'lifetime_sales_by_currency' => $lifetimeSalesByCurrency,
            'lifetime_collections_by_currency' => $lifetimeCollectionsByCurrency,
            'stats' => [
                'current_cycle' => $currentStats,
                'lifetime' => $lifetimeStats,
            ],
            'recent_custodies' => $recentCustodies,
            'recent_invoices' => $recentInvoices,
            'recent_payments' => $recentPayments,
            'recent_sales_returns' => $recentSalesReturns,
            'cycles_history' => $cyclesHistory,
            'route_customers' => $routeCustomers,
        ];
    }

    /**
     * Assign or update a distributor-specific product clearance price (supports cartons and small/base units).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createDistributorClearance(User $admin, User $distributor, array $data): array
    {
        $this->ensureTargetIsDistributor($distributor);

        return DB::transaction(function () use ($admin, $distributor, $data): array {
            $now = now('Asia/Aden');

            /** @var SettlementCycle|null $activeCycle */
            $activeCycle = SettlementCycle::query()
                ->where('distributor_id', $distributor->id)
                ->where('status', 'open')
                ->latest('opened_at')
                ->lockForUpdate()
                ->first();

            if ($activeCycle === null) {
                throw DomainValidationException::withMessage(
                    'settlement_cycle_id',
                    'لا توجد دورة تصفية مفتوحة لهذا الموزع حالياً.'
                );
            }

            /** @var Product|null $product */
            $product = Product::query()
                ->whereKey((int) $data['product_id'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if ($product === null) {
                throw DomainValidationException::withMessage(
                    'product_id',
                    'المنتج المحدد غير موجود أو معطّل.'
                );
            }

            $majorUnit = $product->majorUnitName();
            $smallUnit = $product->small_unit_name ?: 'باكت';
            $isCartonOnly = $product->isCartonOnly();
            $unitsPerCarton = max(1, (int) $product->units_per_carton);
            $productCurrency = strtoupper(trim((string) ($product->currency_code ?: 'SAR')));
            $currencySym = app(CurrencyExchangeService::class)->currencySymbol($productCurrency);
            $regularCartonPrice = round((float) $product->carton_price, 2);
            $regularUnitPrice = round((float) $product->small_unit_price, 2);

            $hasCartonPrice = array_key_exists('clearance_price', $data)
                && $data['clearance_price'] !== null
                && $data['clearance_price'] !== '';
            $hasUnitPrice = array_key_exists('clearance_unit_price', $data)
                && $data['clearance_unit_price'] !== null
                && $data['clearance_unit_price'] !== '';

            $maxCartonsInput = (int) ($data['max_cartons'] ?? 0);
            $maxUnitsInput = (int) ($data['max_units'] ?? $data['max_small_units'] ?? 0);
            $hasMaxBaseUnits = array_key_exists('max_base_units', $data)
                && $data['max_base_units'] !== null
                && $data['max_base_units'] !== '';

            $vanStock = VanStock::query()
                ->where('distributor_id', $distributor->id)
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->first();

            $availableBase = $vanStock !== null ? max(0, (int) $vanStock->quantity_base_units) : 0;

            if ($isCartonOnly) {
                if ($hasUnitPrice || $maxUnitsInput > 0) {
                    throw DomainValidationException::withMessage(
                        'clearance_unit_price',
                        "المنتج ({$product->name}) يُباع بالوحدة الكبرى ({$majorUnit}) فقط ولا يدعم تصفية الوحدات الصغرى."
                    );
                }

                if (! $hasCartonPrice) {
                    throw DomainValidationException::withMessage(
                        'clearance_price',
                        "سعر تصفية {$majorUnit} مطلوب للمنتج {$product->name}."
                    );
                }

                $clearancePrice = round((float) $data['clearance_price'], 2);
                if ($clearancePrice <= 0.0 || $clearancePrice >= $regularCartonPrice) {
                    throw DomainValidationException::withMessage(
                        'clearance_price',
                        "سعر التصفية يجب أن يكون أكبر من صفر وأقل من سعر الـ {$majorUnit} الأساسي (".number_format($regularCartonPrice, 2)." {$currencySym})."
                    );
                }

                $clearanceUnitPrice = null;
                $availableCartons = intdiv($availableBase, $unitsPerCarton);
                $totalMaxBaseUnits = $hasMaxBaseUnits
                    ? (int) $data['max_base_units']
                    : ($maxCartonsInput * $unitsPerCarton);
                $requestedCartons = intdiv($totalMaxBaseUnits, $unitsPerCarton);

                if ($availableCartons <= 0) {
                    throw DomainValidationException::withMessage(
                        'max_cartons',
                        "لا توجد وحدات كبرى ({$majorUnit}) متاحة في سيارة الموزع لهذا الصنف."
                    );
                }

                if ($totalMaxBaseUnits < 1 || ($unitsPerCarton > 1 && $requestedCartons < 1)) {
                    throw DomainValidationException::withMessage(
                        'max_cartons',
                        'الحد الأقصى للكمية يجب أن يكون 1 على الأقل.'
                    );
                }

                if ($totalMaxBaseUnits > $availableBase) {
                    throw DomainValidationException::withMessage(
                        'max_cartons',
                        "الحد الأقصى المطلوب ({$requestedCartons} {$majorUnit}) يتجاوز المتوفر في سيارة الموزع ({$availableCartons} {$majorUnit})."
                    );
                }

                $maxCartons = $requestedCartons;
            } else {
                if (! $hasCartonPrice && ! $hasUnitPrice) {
                    throw DomainValidationException::withMessage(
                        'clearance_price',
                        'سعر التصفية مطلوب (سعر الكرتون أو سعر الوحدة الصغرى).'
                    );
                }

                if ($hasCartonPrice && $hasUnitPrice) {
                    $clearancePrice = round((float) $data['clearance_price'], 2);
                    $clearanceUnitPrice = round((float) $data['clearance_unit_price'], 2);

                    if ($clearancePrice <= 0.0 || $clearancePrice > $regularCartonPrice) {
                        throw DomainValidationException::withMessage(
                            'clearance_price',
                            "سعر تصفية {$majorUnit} يجب أن يكون أكبر من صفر ولا يتجاوز السعر الأساسي (".number_format($regularCartonPrice, 2)." {$currencySym})."
                        );
                    }

                    if ($clearanceUnitPrice <= 0.0 || ($regularUnitPrice > 0.0 && $clearanceUnitPrice > $regularUnitPrice)) {
                        throw DomainValidationException::withMessage(
                            'clearance_unit_price',
                            "سعر تصفية {$smallUnit} يجب أن يكون أكبر من صفر ولا يتجاوز السعر الأساسي (".number_format($regularUnitPrice, 2)." {$currencySym})."
                        );
                    }

                    $isCartonDiscount = $clearancePrice < $regularCartonPrice;
                    $isUnitDiscount = $regularUnitPrice > 0.0 && $clearanceUnitPrice < $regularUnitPrice;
                    if (! $isCartonDiscount && ! $isUnitDiscount) {
                        throw DomainValidationException::withMessage(
                            'clearance_price',
                            'يجب أن يكون سعر التصفية أقل من السعر الأساسي للوحدة الكبرى أو الصغرى على الأقل.'
                        );
                    }
                } elseif ($hasUnitPrice) {
                    $clearanceUnitPrice = round((float) $data['clearance_unit_price'], 2);
                    if ($clearanceUnitPrice <= 0.0 || ($regularUnitPrice > 0.0 && $clearanceUnitPrice >= $regularUnitPrice)) {
                        throw DomainValidationException::withMessage(
                            'clearance_unit_price',
                            "سعر تصفية {$smallUnit} يجب أن يكون أكبر من صفر وأقل من السعر الأساسي (".number_format($regularUnitPrice, 2)." {$currencySym})."
                        );
                    }

                    $derivedCartonPrice = round($clearanceUnitPrice * $unitsPerCarton, 2);
                    $clearancePrice = $regularCartonPrice > 0.0
                        ? min($regularCartonPrice, $derivedCartonPrice)
                        : $derivedCartonPrice;
                } else {
                    $clearancePrice = round((float) $data['clearance_price'], 2);
                    if ($clearancePrice <= 0.0 || $clearancePrice >= $regularCartonPrice) {
                        throw DomainValidationException::withMessage(
                            'clearance_price',
                            "سعر التصفية يجب أن يكون أكبر من صفر وأقل من سعر الـ {$majorUnit} الأساسي (".number_format($regularCartonPrice, 2)." {$currencySym})."
                        );
                    }

                    $derivedUnitPrice = round($clearancePrice / $unitsPerCarton, 2);
                    $clearanceUnitPrice = $regularUnitPrice > 0.0
                        ? min($regularUnitPrice, $derivedUnitPrice)
                        : $derivedUnitPrice;
                }

                $totalMaxBaseUnits = $hasMaxBaseUnits
                    ? (int) $data['max_base_units']
                    : (($maxCartonsInput * $unitsPerCarton) + $maxUnitsInput);

                if ($availableBase <= 0) {
                    throw DomainValidationException::withMessage(
                        'max_cartons',
                        'لا توجد كمية متاحة في سيارة الموزع لهذا الصنف.'
                    );
                }

                if ($totalMaxBaseUnits < 1) {
                    throw DomainValidationException::withMessage(
                        'max_cartons',
                        'الحد الأقصى للكمية يجب أن يكون وحدة واحدة على الأقل.'
                    );
                }

                if ($totalMaxBaseUnits > $availableBase) {
                    $reqFormatted = $product->formatStock($totalMaxBaseUnits);
                    $availFormatted = $product->formatStock($availableBase);

                    throw DomainValidationException::withMessage(
                        'max_cartons',
                        "الحد الأقصى المطلوب ({$reqFormatted}) يتجاوز المتوفر في سيارة الموزع ({$availFormatted})."
                    );
                }

                $maxCartons = intdiv($totalMaxBaseUnits, $unitsPerCarton);
            }

            $reason = isset($data['reason']) && trim((string) $data['reason']) !== ''
                ? trim((string) $data['reason'])
                : null;

            $existingActiveRows = DistributorProductClearance::query()
                ->where('distributor_id', $distributor->id)
                ->where('product_id', $product->id)
                ->where('is_active', true)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->get();

            /** @var DistributorProductClearance|null $currentCycleActive */
            $currentCycleActive = $existingActiveRows->first(
                static fn (DistributorProductClearance $row): bool => (int) $row->settlement_cycle_id === (int) $activeCycle->id
            );

            $existingUsedBase = $currentCycleActive !== null
                ? $currentCycleActive->effectiveUsedBaseUnits($unitsPerCarton)
                : 0;

            if ($currentCycleActive !== null && $existingUsedBase > 0) {
                if ($totalMaxBaseUnits < $existingUsedBase) {
                    $usedFormatted = $product->formatStock($existingUsedBase);

                    throw DomainValidationException::withMessage(
                        'max_base_units',
                        "الحد الأقصى الجديد لا يمكن أن يقل عن الكمية المستهلكة بالفعل ({$usedFormatted})."
                    );
                }

                foreach ($existingActiveRows as $row) {
                    if ((int) $row->id !== (int) $currentCycleActive->id) {
                        $row->update([
                            'is_active' => false,
                            'deactivated_at' => $now,
                        ]);
                    }
                }

                $isStillActive = $totalMaxBaseUnits > $existingUsedBase;
                $currentCycleActive->update([
                    'clearance_price' => number_format($clearancePrice, 2, '.', ''),
                    'clearance_unit_price' => $clearanceUnitPrice !== null ? number_format($clearanceUnitPrice, 2, '.', '') : null,
                    'max_cartons' => $maxCartons,
                    'max_base_units' => $totalMaxBaseUnits,
                    'used_cartons' => intdiv($existingUsedBase, $unitsPerCarton),
                    'used_base_units' => $existingUsedBase,
                    'reason' => $reason,
                    'is_active' => $isStillActive,
                    'created_by' => $admin->id,
                    'deactivated_at' => $isStillActive ? null : $now,
                ]);
                $clearance = $currentCycleActive->fresh() ?? $currentCycleActive;
            } else {
                foreach ($existingActiveRows as $row) {
                    $row->update([
                        'is_active' => false,
                        'deactivated_at' => $now,
                    ]);
                }

                $clearance = DistributorProductClearance::query()->create([
                    'distributor_id' => $distributor->id,
                    'product_id' => $product->id,
                    'settlement_cycle_id' => $activeCycle->id,
                    'clearance_price' => number_format($clearancePrice, 2, '.', ''),
                    'clearance_unit_price' => $clearanceUnitPrice !== null ? number_format($clearanceUnitPrice, 2, '.', '') : null,
                    'max_cartons' => $maxCartons,
                    'max_base_units' => $totalMaxBaseUnits,
                    'used_cartons' => 0,
                    'used_base_units' => 0,
                    'reason' => $reason,
                    'is_active' => true,
                    'created_by' => $admin->id,
                    'deactivated_at' => null,
                ]);
            }

            $clearance->setRelation('createdBy', $admin);
            $clearance->setRelation('product', $product);

            $quotaFormatted = $product->formatStock($totalMaxBaseUnits);
            $summaryPrice = $clearanceUnitPrice !== null
                ? number_format($clearancePrice, 2)." {$currencySym}/{$majorUnit} • ".number_format($clearanceUnitPrice, 2)." {$currencySym}/{$smallUnit}"
                : number_format($clearancePrice, 2)." {$currencySym}/{$majorUnit}";

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'distributor_clearance_created',
                'entity_type' => 'DistributorProductClearance',
                'entity_id' => $clearance->id,
                'old_values' => null,
                'new_values' => [
                    'distributor_id' => $distributor->id,
                    'distributor_name' => $distributor->name,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'clearance_price' => $clearancePrice,
                    'clearance_unit_price' => $clearanceUnitPrice,
                    'max_cartons' => $maxCartons,
                    'max_base_units' => $totalMaxBaseUnits,
                    'reason' => $reason,
                    'summary' => "تخصيص سعر تصفية للموزع {$distributor->name} — {$product->name}: {$summaryPrice} (سقف {$quotaFormatted})",
                ],
                'is_red_flag' => false,
                'device_created_at' => $now,
                'created_at' => $now,
            ]);

            return $this->formatDistributorClearance($clearance, $product);
        });
    }

    /**
     * Deactivate a distributor-specific product clearance with audit logging.
     *
     * @return array<string, mixed>
     */
    public function deactivateDistributorClearance(User $admin, User $distributor, DistributorProductClearance $clearance): array
    {
        $this->ensureTargetIsDistributor($distributor);

        return DB::transaction(function () use ($admin, $distributor, $clearance): array {
            /** @var DistributorProductClearance $locked */
            $locked = DistributorProductClearance::query()
                ->with(['product:id,name,major_unit_name,large_unit_name,small_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code', 'createdBy:id,name'])
                ->whereKey($clearance->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $locked->distributor_id !== (int) $distributor->id) {
                throw DomainValidationException::withMessage(
                    'clearance',
                    'عرض التصفية المحدد لا يتبع هذا الموزع.'
                );
            }

            $now = now('Asia/Aden');
            $locked->update([
                'is_active' => false,
                'deactivated_at' => $now,
            ]);

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'distributor_clearance_deactivated',
                'entity_type' => 'DistributorProductClearance',
                'entity_id' => $locked->id,
                'old_values' => ['is_active' => true],
                'new_values' => [
                    'is_active' => false,
                    'distributor_id' => $distributor->id,
                    'product_id' => $locked->product_id,
                    'summary' => "إلغاء سعر التصفية الخاص للموزع {$distributor->name} — ".($locked->product?->name ?? "صنف #{$locked->product_id}"),
                ],
                'is_red_flag' => false,
                'device_created_at' => $now,
                'created_at' => $now,
            ]);

            $fresh = $locked->fresh(['product:id,name,major_unit_name,large_unit_name,small_unit_name,units_per_carton,is_carton_only,carton_price,small_unit_price,currency_code', 'createdBy:id,name']) ?? $locked;

            return $this->formatDistributorClearance($fresh, $fresh->product);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function formatDistributorClearance(DistributorProductClearance $clearance, ?Product $product = null): array
    {
        $prod = $product ?? ($clearance->relationLoaded('product') ? $clearance->product : null);
        $upc = max(1, (int) ($prod?->units_per_carton ?? 1));
        $isCartonOnly = $prod !== null ? $prod->isCartonOnly() : ($upc === 1);

        $maxBase = $clearance->effectiveMaxBaseUnits($upc);
        $usedBase = $clearance->effectiveUsedBaseUnits($upc);
        $remBase = $clearance->remainingBaseUnits($upc);
        $maxParts = $clearance->splitMaxUnits($upc);
        $remParts = $clearance->splitRemainingUnits($upc);

        $unitPrice = null;
        if (! $isCartonOnly) {
            if ($prod !== null) {
                $unitPrice = number_format($clearance->effectiveClearanceUnitPrice($prod), 2, '.', '');
            } elseif ($clearance->clearance_unit_price !== null) {
                $unitPrice = number_format((float) $clearance->clearance_unit_price, 2, '.', '');
            }
        }

        return [
            'id' => (int) $clearance->id,
            'distributor_id' => (int) $clearance->distributor_id,
            'product_id' => (int) $clearance->product_id,
            'settlement_cycle_id' => $clearance->settlement_cycle_id !== null ? (int) $clearance->settlement_cycle_id : null,
            'clearance_price' => number_format((float) $clearance->clearance_price, 2, '.', ''),
            'clearance_unit_price' => $unitPrice,
            'max_cartons' => (int) $clearance->max_cartons,
            'used_cartons' => (int) $clearance->used_cartons,
            'remaining_cartons' => $clearance->remainingCartons($upc),
            'max_base_units' => $maxBase,
            'used_base_units' => $usedBase,
            'remaining_base_units' => $remBase,
            'max_cartons_part' => $maxParts['max_cartons_part'],
            'max_units_part' => $maxParts['max_units_part'],
            'remaining_cartons_part' => $remParts['remaining_cartons_part'],
            'remaining_units_part' => $remParts['remaining_units_part'],
            'formatted_max_quota' => $prod !== null ? $prod->formatStock($maxBase) : null,
            'formatted_remaining_quota' => $prod !== null ? $prod->formatStock($remBase) : null,
            'reason' => $clearance->reason,
            'is_active' => (bool) $clearance->is_active,
            'created_by_name' => $clearance->relationLoaded('createdBy') ? $clearance->createdBy?->name : null,
        ];
    }

    /**
     * @param  Collection<int, User>  $distributors
     * @return Collection<int, User>
     */
    private function hydrateCustomerCounts(Collection $distributors): Collection
    {
        if ($distributors->isEmpty()) {
            return $distributors;
        }

        $countsByRegion = Customer::query()
            ->where('is_active', true)
            ->selectRaw('region_id, COUNT(*) as cnt')
            ->groupBy('region_id')
            ->pluck('cnt', 'region_id');

        foreach ($distributors as $dist) {
            $total = 0;
            foreach ($dist->assignedRegions as $region) {
                $total += (int) ($countsByRegion[$region->id] ?? 0);
            }
            $dist->setAttribute('route_customers_count', $total);
        }

        return $distributors;
    }

    private function ensureTargetIsDistributor(User $user): void
    {
        if ($user->role !== 'distributor') {
            throw DomainValidationException::withMessage('distributor', 'الحساب المحدد ليس حساب موزع.');
        }
    }

    /**
     * @param  array<int, mixed>  $rawRegionIds
     * @return list<int>
     */
    private function validateAndNormalizeRegionIds(array $rawRegionIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $rawRegionIds),
            fn (int $id): bool => $id > 0
        )));

        if ($cleanIds === []) {
            return [];
        }

        $existingCount = Region::query()->whereIn('id', $cleanIds)->count();
        if ($existingCount !== count($cleanIds)) {
            throw DomainValidationException::withMessage('region_ids', 'إحدى المناطق المختارة غير موجودة في النظام.');
        }

        return $cleanIds;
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
