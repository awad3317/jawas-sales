<?php

namespace App\Services\Admin;

use App\Exceptions\DomainValidationException;
use App\Models\AdminSyncLog;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\ClearanceDiscount;
use App\Models\Currency;
use App\Models\DistributorProductClearance;
use App\Models\Product;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Models\VanStock;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminProductService
{
    /**
     * List all products with category and clearance discounts ordered alphabetically.
     *
     * @return Collection<int, Product>
     */
    public function listProducts(): Collection
    {
        $products = Product::query()
            ->with([
                'category:id,name',
                'clearanceDiscounts' => fn ($query) => $query->orderByDesc('id'),
            ])
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $productIds = $products->pluck('id')->all();
        $lockedMap = Product::lockedProductIds($productIds);
        $distClearanceCounts = $productIds === []
            ? []
            : DistributorProductClearance::query()
                ->activeAvailable()
                ->whereIn('product_id', $productIds)
                ->selectRaw('product_id, COUNT(*) as cnt')
                ->groupBy('product_id')
                ->pluck('cnt', 'product_id')
                ->all();

        $products->each(static function (Product $product) use ($lockedMap, $distClearanceCounts): void {
            $product->setAttribute('units_per_carton_locked', isset($lockedMap[(int) $product->id]));
            $product->setAttribute('active_distributor_clearances_count', (int) ($distClearanceCounts[(int) $product->id] ?? 0));
        });

        return $products;
    }

    /**
     * Idempotently create a new product (plus optional clearance discount) and write audit logs.
     *
     * @param  array<string, mixed>  $data
     * @return array{product: Product, created: bool}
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
                    $existingProduct = Product::query()->find($existingLog->entity_id);
                    if ($existingProduct !== null) {
                        return [
                            'product' => $this->loadRelations($existingProduct),
                            'created' => false,
                        ];
                    }
                }
            }

            $name = trim((string) $data['name']);
            $sku = isset($data['sku']) && trim((string) $data['sku']) !== '' ? trim((string) $data['sku']) : null;
            if ($sku !== null && Product::query()->where('sku', $sku)->exists()) {
                throw DomainValidationException::withMessage('sku', 'رمز الصنف (SKU) مسجل مسبقاً.');
            }

            $isCartonOnly = filter_var($data['is_carton_only'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $rawUnitsPerCarton = max(1, (int) ($data['units_per_carton'] ?? 1));
            $unitsPerCarton = $isCartonOnly ? 1 : $rawUnitsPerCarton;
            $effectiveCartonOnly = $isCartonOnly || $unitsPerCarton === 1;
            $cartonPrice = round((float) $data['carton_price'], 2);
            $smallUnitPrice = $isCartonOnly ? $cartonPrice : round((float) ($data['small_unit_price'] ?? 0), 2);
            if ($cartonPrice <= 0.0) {
                throw DomainValidationException::withMessage('carton_price', 'سعر الكرتون يجب أن يكون أكبر من صفر.');
            }
            if ($smallUnitPrice <= 0.0) {
                throw DomainValidationException::withMessage('small_unit_price', 'سعر الوحدة الصغرى يجب أن يكون أكبر من صفر.');
            }

            $currencyCode = isset($data['currency_code']) && trim((string) $data['currency_code']) !== ''
                ? strtoupper(trim((string) $data['currency_code']))
                : 'SAR';

            $currencyRow = Currency::query()
                ->where('code', $currencyCode)
                ->where('is_active', true)
                ->first();
            if ($currencyRow === null) {
                throw DomainValidationException::withMessage('currency_code', 'العملة المختارة غير مفعّلة أو غير موجودة.');
            }

            $hasClearance = filter_var($data['has_clearance'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $clearancePrice = isset($data['clearance_carton_price']) ? round((float) $data['clearance_carton_price'], 2) : null;
            if ($hasClearance) {
                if ($clearancePrice === null || $clearancePrice <= 0.0 || $clearancePrice >= $cartonPrice) {
                    throw DomainValidationException::withMessage(
                        'clearance_carton_price',
                        'سعر التصفية للكرتون يجب أن يكون أكبر من صفر وأقل من سعر الكرتون الأساسي.'
                    );
                }
            }

            $categoryId = $this->resolveCategoryId($data['category_id'] ?? null);
            $majorUnitName = isset($data['major_unit_name']) && trim((string) $data['major_unit_name']) !== ''
                ? trim((string) $data['major_unit_name'])
                : (isset($data['large_unit_name']) && trim((string) $data['large_unit_name']) !== ''
                    ? trim((string) $data['large_unit_name'])
                    : 'كرتون');
            $smallUnitName = $isCartonOnly
                ? $majorUnitName
                : (isset($data['small_unit_name']) && trim((string) $data['small_unit_name']) !== ''
                    ? trim((string) $data['small_unit_name'])
                    : 'باكت');
            $largeUnitName = $majorUnitName;
            $isActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true;

            $product = Product::query()->create([
                'category_id' => $categoryId,
                'sku' => $sku,
                'major_unit_name' => $majorUnitName,
                'name' => $name,
                'small_unit_name' => $smallUnitName,
                'large_unit_name' => $largeUnitName,
                'units_per_carton' => $unitsPerCarton,
                'is_carton_only' => $effectiveCartonOnly,
                'carton_price' => number_format($cartonPrice, 2, '.', ''),
                'small_unit_price' => number_format($smallUnitPrice, 2, '.', ''),
                'currency_code' => $currencyCode,
                'is_active' => $isActive,
            ]);

            $now = now('Asia/Aden');
            $deviceCreatedAt = $this->parseTimestamp($data['device_created_at'] ?? null);

            if ($hasClearance && $clearancePrice !== null) {
                $this->syncGlobalClearance($admin, $product, true, $clearancePrice, $data);
            }

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'product_created',
                'entity_type' => 'Product',
                'entity_id' => $product->id,
                'old_values' => null,
                'new_values' => [
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'major_unit_name' => $majorUnitName,
                    'units_per_carton' => $unitsPerCarton,
                    'is_carton_only' => $effectiveCartonOnly,
                    'carton_price' => $cartonPrice,
                    'small_unit_price' => $smallUnitPrice,
                    'currency_code' => $currencyCode,
                    'is_active' => $isActive,
                    'summary' => "إضافة منتج جديد: {$product->name} ({$majorUnitName}: {$cartonPrice} {$currencyCode})",
                ],
                'is_red_flag' => false,
                'device_created_at' => $deviceCreatedAt,
                'created_at' => $now,
            ]);

            if ($clientUuid !== null) {
                AdminSyncLog::query()->create([
                    'client_uuid' => $clientUuid,
                    'admin_id' => $admin->id,
                    'action_type' => 'product.create',
                    'entity_id' => $product->id,
                    'result_payload' => ['product_id' => $product->id, 'name' => $product->name],
                    'device_created_at' => $deviceCreatedAt,
                ]);
            }

            return [
                'product' => $this->loadRelations($product),
                'created' => true,
            ];
        });
    }

    /**
     * Update product pricing, unit configuration, and optional clearance discount with old/new AuditLog diff.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $admin, Product $product, array $data): Product
    {
        return DB::transaction(function () use ($admin, $product, $data): Product {
            /** @var Product $locked */
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'name' => $locked->name,
                'sku' => $locked->sku,
                'units_per_carton' => (int) $locked->units_per_carton,
                'is_carton_only' => $locked->isCartonOnly(),
                'carton_price' => (float) $locked->carton_price,
                'small_unit_price' => (float) $locked->small_unit_price,
                'currency_code' => strtoupper(trim((string) ($locked->currency_code ?: 'SAR'))),
                'is_active' => (bool) $locked->is_active,
            ];

            $newName = trim((string) $data['name']);
            $newSku = isset($data['sku']) && trim((string) $data['sku']) !== '' ? trim((string) $data['sku']) : null;
            if ($newSku !== null && $newSku !== $locked->sku) {
                $dupSku = Product::query()
                    ->where('sku', $newSku)
                    ->whereKeyNot($locked->id)
                    ->exists();
                if ($dupSku) {
                    throw DomainValidationException::withMessage('sku', 'رمز الصنف (SKU) مسجل مسبقاً.');
                }
            }

            $hasHistory = $locked->hasInventoryOrHistory();
            $currentUnitsPerCarton = max(1, (int) $locked->units_per_carton);
            $currentCartonOnly = (bool) $locked->is_carton_only;
            $requestedCartonOnly = array_key_exists('is_carton_only', $data)
                ? filter_var($data['is_carton_only'], FILTER_VALIDATE_BOOLEAN)
                : $currentCartonOnly;

            $requestedUnitsPerCarton = array_key_exists('units_per_carton', $data)
                && $data['units_per_carton'] !== null
                && $data['units_per_carton'] !== ''
                ? max(1, (int) $data['units_per_carton'])
                : $currentUnitsPerCarton;

            if ($hasHistory && $requestedUnitsPerCarton !== $currentUnitsPerCarton) {
                throw DomainValidationException::withMessage(
                    'units_per_carton',
                    'لا يمكن تعديل معامل التحويل (عدد الوحدات في الكرتون) لوجود مخزون نشط أو حركات سابقة.'
                );
            }

            $currentCurrencyCode = strtoupper(trim((string) ($locked->currency_code ?: 'SAR')));
            $requestedCurrencyCode = isset($data['currency_code']) && trim((string) $data['currency_code']) !== ''
                ? strtoupper(trim((string) $data['currency_code']))
                : $currentCurrencyCode;

            $currencyRow = Currency::query()
                ->where('code', $requestedCurrencyCode)
                ->where('is_active', true)
                ->first();
            if ($currencyRow === null) {
                throw DomainValidationException::withMessage('currency_code', 'العملة المختارة غير مفعّلة أو غير موجودة.');
            }

            if ($hasHistory && $requestedCurrencyCode !== $currentCurrencyCode) {
                throw DomainValidationException::withMessage(
                    'currency_code',
                    'لا يمكن تعديل عملة الصنف لوجود مخزون نشط أو حركات سابقة.'
                );
            }

            $cartonPrice = round((float) $data['carton_price'], 2);
            if ($cartonPrice <= 0.0) {
                throw DomainValidationException::withMessage('carton_price', 'سعر الكرتون يجب أن يكون أكبر من صفر.');
            }

            $majorUnitName = isset($data['major_unit_name']) && trim((string) $data['major_unit_name']) !== ''
                ? trim((string) $data['major_unit_name'])
                : (isset($data['large_unit_name']) && trim((string) $data['large_unit_name']) !== ''
                    ? trim((string) $data['large_unit_name'])
                    : $locked->majorUnitName());

            if ($hasHistory) {
                $unitsPerCarton = $currentUnitsPerCarton;
                if ($requestedCartonOnly && $currentUnitsPerCarton > 1) {
                    $smallUnitName = (string) ($locked->small_unit_name ?: 'باكت');
                    $smallUnitPrice = round((float) $locked->small_unit_price, 2);
                } else {
                    $smallUnitName = isset($data['small_unit_name']) && trim((string) $data['small_unit_name']) !== ''
                        ? trim((string) $data['small_unit_name'])
                        : (string) ($locked->small_unit_name ?: 'باكت');
                    $smallUnitPrice = array_key_exists('small_unit_price', $data)
                        && $data['small_unit_price'] !== null
                        && $data['small_unit_price'] !== ''
                        ? round((float) $data['small_unit_price'], 2)
                        : round((float) $locked->small_unit_price, 2);
                }
            } else {
                $hasExplicitUnits = array_key_exists('units_per_carton', $data)
                    && $data['units_per_carton'] !== null
                    && $data['units_per_carton'] !== '';
                $unitsPerCarton = ($requestedCartonOnly && ! $hasExplicitUnits)
                    ? 1
                    : $requestedUnitsPerCarton;

                if ($requestedCartonOnly && $unitsPerCarton === 1) {
                    $smallUnitName = $majorUnitName;
                    $smallUnitPrice = $cartonPrice;
                } else {
                    $smallUnitName = isset($data['small_unit_name']) && trim((string) $data['small_unit_name']) !== ''
                        ? trim((string) $data['small_unit_name'])
                        : (string) ($locked->small_unit_name ?: 'باكت');
                    $smallUnitPrice = array_key_exists('small_unit_price', $data)
                        && $data['small_unit_price'] !== null
                        && $data['small_unit_price'] !== ''
                        ? round((float) $data['small_unit_price'], 2)
                        : round((float) $locked->small_unit_price, 2);
                }
            }

            if ($smallUnitPrice <= 0.0) {
                throw DomainValidationException::withMessage('small_unit_price', 'سعر الوحدة الصغرى يجب أن يكون أكبر من صفر.');
            }

            $effectiveCartonOnly = $requestedCartonOnly || $unitsPerCarton === 1;
            if (! $currentCartonOnly && $requestedCartonOnly && $unitsPerCarton > 1) {
                $this->assertNoLooseUnitsInCustodyOrCarryover($locked, $unitsPerCarton);
            }

            $hasClearanceSpecified = array_key_exists('has_clearance', $data);
            $hasClearance = $hasClearanceSpecified ? filter_var($data['has_clearance'], FILTER_VALIDATE_BOOLEAN) : false;
            $clearancePrice = isset($data['clearance_carton_price']) ? round((float) $data['clearance_carton_price'], 2) : null;
            if ($hasClearanceSpecified && $hasClearance) {
                if ($clearancePrice === null || $clearancePrice <= 0.0 || $clearancePrice >= $cartonPrice) {
                    throw DomainValidationException::withMessage(
                        'clearance_carton_price',
                        'سعر التصفية للكرتون يجب أن يكون أكبر من صفر وأقل من سعر الكرتون الأساسي.'
                    );
                }
            }

            $categoryId = array_key_exists('category_id', $data) && $data['category_id'] !== null
                ? (int) $data['category_id']
                : (int) $locked->category_id;

            $locked->update([
                'category_id' => $categoryId,
                'sku' => $newSku,
                'major_unit_name' => $majorUnitName,
                'name' => $newName,
                'small_unit_name' => $smallUnitName,
                'large_unit_name' => $majorUnitName,
                'units_per_carton' => $unitsPerCarton,
                'is_carton_only' => $effectiveCartonOnly,
                'carton_price' => number_format($cartonPrice, 2, '.', ''),
                'small_unit_price' => number_format($smallUnitPrice, 2, '.', ''),
                'currency_code' => $requestedCurrencyCode,
                'is_active' => array_key_exists('is_active', $data)
                    ? (bool) $data['is_active']
                    : (bool) $locked->is_active,
            ]);

            if ($hasClearanceSpecified) {
                $this->syncGlobalClearance($admin, $locked, $hasClearance, $clearancePrice, $data);
            }

            $now = now('Asia/Aden');
            $deviceCreatedAt = $this->parseTimestamp($data['device_created_at'] ?? null);

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'product_updated',
                'entity_type' => 'Product',
                'entity_id' => $locked->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'name' => $locked->name,
                    'sku' => $locked->sku,
                    'units_per_carton' => (int) $locked->units_per_carton,
                    'is_carton_only' => (bool) $locked->is_carton_only,
                    'carton_price' => (float) $locked->carton_price,
                    'small_unit_price' => (float) $locked->small_unit_price,
                    'currency_code' => $requestedCurrencyCode,
                    'is_active' => (bool) $locked->is_active,
                    'summary' => "تعديل أسعار المنتج: {$locked->name} (كرتون: {$cartonPrice} {$requestedCurrencyCode} | حبة: {$smallUnitPrice} {$requestedCurrencyCode})",
                ],
                'is_red_flag' => false,
                'device_created_at' => $deviceCreatedAt,
                'created_at' => $now,
            ]);

            return $this->loadRelations($locked->fresh() ?? $locked);
        });
    }

    /**
     * Toggle a product's active visibility flag with audit logging.
     */
    public function toggle(User $admin, Product $product, ?string $deviceCreatedAt = null): Product
    {
        return DB::transaction(function () use ($admin, $product, $deviceCreatedAt): Product {
            /** @var Product $locked */
            $locked = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            $oldActive = (bool) $locked->is_active;
            $locked->update(['is_active' => ! $oldActive]);

            $now = now('Asia/Aden');
            $statusLabel = $locked->is_active ? 'تفعيل' : 'تعطيل';

            AuditLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'product_toggled',
                'entity_type' => 'Product',
                'entity_id' => $locked->id,
                'old_values' => ['is_active' => $oldActive],
                'new_values' => [
                    'is_active' => (bool) $locked->is_active,
                    'summary' => "{$statusLabel} منتج: {$locked->name}",
                ],
                'is_red_flag' => false,
                'device_created_at' => $this->parseTimestamp($deviceCreatedAt),
                'created_at' => $now,
            ]);

            return $this->loadRelations($locked->fresh() ?? $locked);
        });
    }

    public function loadRelations(Product $product): Product
    {
        $loaded = $product->load([
            'category:id,name',
            'clearanceDiscounts' => fn ($query) => $query->orderByDesc('id'),
        ]);
        $loaded->setAttribute('units_per_carton_locked', $loaded->hasInventoryOrHistory());
        $loaded->setAttribute(
            'active_distributor_clearances_count',
            DistributorProductClearance::query()->activeAvailable()->where('product_id', $loaded->id)->count()
        );

        return $loaded;
    }

    /**
     * Guard against enabling carton-only mode while loose remainder small units exist in vans or unapplied carryovers.
     */
    private function assertNoLooseUnitsInCustodyOrCarryover(Product $product, int $unitsPerCarton): void
    {
        if ($unitsPerCarton <= 1) {
            return;
        }

        $smallUnitLabel = trim((string) ($product->small_unit_name ?: 'حبة'));
        $conflicts = [];

        $vanStocks = VanStock::query()
            ->with('distributor:id,name')
            ->where('product_id', $product->id)
            ->where('quantity_base_units', '>', 0)
            ->lockForUpdate()
            ->get();

        foreach ($vanStocks as $vanStock) {
            $qty = (int) $vanStock->quantity_base_units;
            $remainder = $qty % $unitsPerCarton;
            if ($remainder > 0) {
                $distributorName = $vanStock->distributor?->name ?? "موزع #{$vanStock->distributor_id}";
                $conflicts[] = "{$distributorName} ({$remainder} {$smallUnitLabel})";
            }
        }

        $unappliedCarryOvers = SettlementCycle::query()
            ->with('distributor:id,name')
            ->where('status', 'closed')
            ->where('remaining_stock_action', 'carry_over')
            ->whereNull('carried_over_to_cycle_id')
            ->whereNotNull('remaining_stock_snapshot')
            ->lockForUpdate()
            ->get();

        foreach ($unappliedCarryOvers as $cycle) {
            foreach ((array) $cycle->remaining_stock_snapshot as $item) {
                if ((int) ($item['product_id'] ?? 0) !== (int) $product->id) {
                    continue;
                }
                $qty = (int) ($item['quantity_base_units'] ?? $item['total_small_units'] ?? 0);
                $remainder = $qty > 0 ? ($qty % $unitsPerCarton) : 0;
                if ($remainder > 0) {
                    $distributorName = $cycle->distributor?->name ?? "موزع #{$cycle->distributor_id}";
                    $conflicts[] = "{$distributorName} (رصيد مرحّل: {$remainder} {$smallUnitLabel})";
                }
            }
        }

        if ($conflicts !== []) {
            $list = implode('، ', array_values(array_unique($conflicts)));
            throw DomainValidationException::withMessage(
                'is_carton_only',
                "لا يمكن تفعيل وضع البيع بالكرتون فقط لوجود وحدات فَرط متبقية في عهدة: {$list}. يرجى تصفيتها أو بيعها أولاً."
            );
        }
    }

    /**
     * Upsert or deactivate a global clearance discount (distributor_id = null) for the product.
     *
     * @param  array<string, mixed>  $data
     */
    private function syncGlobalClearance(
        User $admin,
        Product $product,
        bool $enabled,
        ?float $clearancePrice,
        array $data
    ): void {
        if (! $enabled || $clearancePrice === null) {
            ClearanceDiscount::query()
                ->where('product_id', $product->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            return;
        }

        $now = now('Asia/Aden');
        $unitsPerCarton = max(1, (int) $product->units_per_carton);
        $maxCartons = max(1, (int) ($data['clearance_max_cartons'] ?? 10));
        $maxBaseUnits = $maxCartons * $unitsPerCarton;
        $endsAt = ! empty($data['clearance_ends_at']) ? $this->parseTimestamp($data['clearance_ends_at']) : null;

        /** @var ClearanceDiscount|null $existingGlobal */
        $existingGlobal = ClearanceDiscount::query()
            ->where('product_id', $product->id)
            ->whereNull('distributor_id')
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first();

        if ($existingGlobal !== null) {
            $safeMaxBase = max($maxBaseUnits, ((int) $existingGlobal->used_base_units) + $unitsPerCarton);
            $existingGlobal->update([
                'clearance_carton_price' => number_format($clearancePrice, 2, '.', ''),
                'max_base_units' => $safeMaxBase,
                'ends_at' => $endsAt,
                'is_active' => true,
            ]);

            return;
        }

        ClearanceDiscount::query()->create([
            'product_id' => $product->id,
            'distributor_id' => null,
            'clearance_carton_price' => number_format($clearancePrice, 2, '.', ''),
            'max_base_units' => $maxBaseUnits,
            'used_base_units' => 0,
            'is_active' => true,
            'starts_at' => $now,
            'ends_at' => $endsAt,
            'created_by' => $admin->id,
        ]);
    }

    private function resolveCategoryId(mixed $rawCategoryId): int
    {
        if (is_numeric($rawCategoryId) && (int) $rawCategoryId > 0) {
            return (int) $rawCategoryId;
        }

        $existing = Category::query()->orderBy('sort_order')->orderBy('id')->first();
        if ($existing !== null) {
            return (int) $existing->id;
        }

        $fallback = Category::query()->create([
            'name' => 'أصناف عامة',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        return (int) $fallback->id;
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
