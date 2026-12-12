<?php

namespace App\Services\Admin;

use App\Exceptions\DomainValidationException;
use App\Models\AdminSyncLog;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AdminSyncService
{
    public const SUPPORTED_ACTIONS = [
        'region.create',
        'region.update',
        'region.toggle',
        'distributor.create',
        'distributor.update',
        'distributor.toggle',
        'distributor.assign_regions',
        'distributor.reset_device',
        'product.create',
        'product.update',
        'product.toggle',
        'currency.update',
        'cycle.open',
        'customer.create',
        'customer.update',
        'customer.toggle',
    ];

    public function __construct(
        public AdminRegionService $regionService,
        public AdminDistributorService $distributorService,
        public AdminProductService $productService,
        public AdminCurrencyService $currencyService,
        public AdminCycleService $cycleService,
        public AdminCustomerService $customerService,
        public AdminBootstrapService $bootstrapService,
    ) {}

    /**
     * Process queued offline admin mutations sequentially with strict UUID idempotency and failure isolation.
     *
     * @param  array{include_bootstrap?: mixed, operations: list<mixed>}  $data
     * @return array<string, mixed>
     */
    public function processBatch(User $admin, array $data): array
    {
        $includeBootstrap = array_key_exists('include_bootstrap', $data) && $data['include_bootstrap'] !== null
            ? filter_var($data['include_bootstrap'], FILTER_VALIDATE_BOOLEAN)
            : true;

        /** @var array<string, int> $regionUuidMap */
        $regionUuidMap = [];
        /** @var array<string, int> $distributorUuidMap */
        $distributorUuidMap = [];
        /** @var array<string, int> $productUuidMap */
        $productUuidMap = [];
        /** @var array<string, int> $customerUuidMap */
        $customerUuidMap = [];

        $results = [];
        $summary = [
            'total' => 0,
            'synced' => 0,
            'duplicate' => 0,
            'failed' => 0,
        ];

        foreach ($data['operations'] ?? [] as $rawOp) {
            $summary['total']++;
            $opResult = $this->processOperation($admin, $rawOp, $regionUuidMap, $distributorUuidMap, $productUuidMap, $customerUuidMap);
            $results[] = $opResult;
            $summary[$opResult['status']]++;
        }

        $syncedAt = now('Asia/Aden');

        $response = [
            'summary' => $summary,
            'results' => $results,
            'synced_at' => $syncedAt->copy()->setTimezone('Asia/Aden')->toIso8601String(),
        ];

        if ($includeBootstrap) {
            $response['bootstrap'] = $this->bootstrapService->buildPayload($admin->fresh() ?? $admin);
        }

        return $response;
    }

    /**
     * @param  array<string, int>  $regionUuidMap
     * @param  array<string, int>  $distributorUuidMap
     * @param  array<string, int>  $productUuidMap
     * @param  array<string, int>  $customerUuidMap
     * @return array<string, mixed>
     */
    private function processOperation(
        User $admin,
        mixed $rawOp,
        array &$regionUuidMap,
        array &$distributorUuidMap,
        array &$productUuidMap,
        array &$customerUuidMap,
    ): array {
        if (! is_array($rawOp)) {
            return $this->failed(null, null, 'صيغة العملية غير صالحة.', ['operation' => ['صيغة العملية غير صالحة.']]);
        }

        $clientUuid = isset($rawOp['client_uuid']) && is_string($rawOp['client_uuid'])
            ? strtolower(trim($rawOp['client_uuid']))
            : null;
        $actionType = isset($rawOp['action_type']) && is_string($rawOp['action_type'])
            ? trim($rawOp['action_type'])
            : null;
        $payload = is_array($rawOp['payload'] ?? null) ? $rawOp['payload'] : [];
        $deviceCreatedAt = isset($rawOp['device_created_at']) && is_string($rawOp['device_created_at'])
            ? $rawOp['device_created_at']
            : null;

        if ($clientUuid === null || ! Str::isUuid($clientUuid)) {
            return $this->failed($clientUuid, $actionType, 'صيغة المعرف المحلي (client_uuid) غير صحيحة.', ['client_uuid' => ['صيغة المعرف المحلي (client_uuid) غير صحيحة.']]);
        }

        if ($actionType === 'cycle.close') {
            return $this->failed(
                $clientUuid,
                $actionType,
                'إغلاق الدورة وتصفيتها يتطلب اتصالاً مباشراً بالإنترنت ولا يُسمح به عبر المزامنة المؤجلة.',
                ['action_type' => ['إغلاق الدورة يتطلب اتصالاً مباشراً بالإنترنت.']]
            );
        }

        if ($actionType === 'customer.office_payment') {
            return $this->failed(
                $clientUuid,
                $actionType,
                'التسديد المباشر في الإدارة يتطلب اتصالاً مباشراً بالإنترنت ولا يُسمح به عبر المزامنة المؤجلة.',
                ['action_type' => ['التسديد المباشر في الإدارة يتطلب اتصالاً مباشراً بالإنترنت.']]
            );
        }

        if ($actionType === null || ! in_array($actionType, self::SUPPORTED_ACTIONS, true)) {
            return $this->failed($clientUuid, $actionType, 'نوع العملية غير مدعوم.', ['action_type' => ['نوع العملية غير مدعوم.']]);
        }

        // 1. Idempotency check BEFORE executing mutation
        $existingLog = AdminSyncLog::query()->where('client_uuid', $clientUuid)->first();
        if ($existingLog !== null) {
            if ($existingLog->action_type === 'region.create' && $existingLog->entity_id !== null) {
                $regionUuidMap[$clientUuid] = (int) $existingLog->entity_id;
            } elseif ($existingLog->action_type === 'distributor.create' && $existingLog->entity_id !== null) {
                $distributorUuidMap[$clientUuid] = (int) $existingLog->entity_id;
            } elseif ($existingLog->action_type === 'product.create' && $existingLog->entity_id !== null) {
                $productUuidMap[$clientUuid] = (int) $existingLog->entity_id;
            } elseif ($existingLog->action_type === 'customer.create' && $existingLog->entity_id !== null) {
                $customerUuidMap[$clientUuid] = (int) $existingLog->entity_id;
            }

            return [
                'client_uuid' => $clientUuid,
                'action_type' => $actionType,
                'status' => 'duplicate',
                'entity_id' => $existingLog->entity_id,
                'message' => 'العملية مسجلة ومزامنة مسبقاً.',
            ];
        }

        try {
            $executed = DB::transaction(function () use (
                $admin,
                $clientUuid,
                $actionType,
                $payload,
                $deviceCreatedAt,
                &$regionUuidMap,
                &$distributorUuidMap,
                &$productUuidMap,
                &$customerUuidMap
            ): array {
                return match ($actionType) {
                    'region.create' => $this->execRegionCreate($admin, $clientUuid, $payload, $deviceCreatedAt, $regionUuidMap),
                    'region.update' => $this->execRegionUpdate($admin, $clientUuid, $payload, $deviceCreatedAt, $regionUuidMap),
                    'region.toggle' => $this->execRegionToggle($admin, $clientUuid, $payload, $deviceCreatedAt, $regionUuidMap),
                    'distributor.create' => $this->execDistributorCreate($admin, $clientUuid, $payload, $deviceCreatedAt, $regionUuidMap, $distributorUuidMap),
                    'distributor.update' => $this->execDistributorUpdate($admin, $clientUuid, $payload, $deviceCreatedAt, $regionUuidMap, $distributorUuidMap),
                    'distributor.toggle' => $this->execDistributorToggle($admin, $clientUuid, $payload, $deviceCreatedAt, $distributorUuidMap),
                    'distributor.assign_regions' => $this->execDistributorAssignRegions($admin, $clientUuid, $payload, $deviceCreatedAt, $regionUuidMap, $distributorUuidMap),
                    'distributor.reset_device' => $this->execDistributorResetDevice($admin, $clientUuid, $payload, $deviceCreatedAt, $distributorUuidMap),
                    'product.create' => $this->execProductCreate($admin, $clientUuid, $payload, $deviceCreatedAt, $productUuidMap),
                    'product.update' => $this->execProductUpdate($admin, $clientUuid, $payload, $deviceCreatedAt, $productUuidMap),
                    'product.toggle' => $this->execProductToggle($admin, $clientUuid, $payload, $deviceCreatedAt, $productUuidMap),
                    'currency.update' => $this->execCurrencyUpdate($admin, $clientUuid, $payload, $deviceCreatedAt),
                    'cycle.open' => $this->execCycleOpen($admin, $clientUuid, $payload, $deviceCreatedAt, $distributorUuidMap),
                    'customer.create' => $this->execCustomerCreate($admin, $clientUuid, $payload, $deviceCreatedAt, $regionUuidMap, $customerUuidMap),
                    'customer.update' => $this->execCustomerUpdate($admin, $clientUuid, $payload, $deviceCreatedAt, $regionUuidMap, $customerUuidMap),
                    'customer.toggle' => $this->execCustomerToggle($admin, $clientUuid, $payload, $deviceCreatedAt, $customerUuidMap),
                };
            });

            return array_merge([
                'client_uuid' => $clientUuid,
                'action_type' => $actionType,
                'status' => 'synced',
            ], $executed);
        } catch (DomainValidationException $e) {
            return $this->failed($clientUuid, $actionType, $e->domainMessage, $e->errors());
        } catch (ValidationException $e) {
            return $this->failed($clientUuid, $actionType, $e->validator->errors()->first() ?: 'بيانات العملية غير صالحة.', $e->errors());
        } catch (ModelNotFoundException) {
            return $this->failed($clientUuid, $actionType, 'السجل المستهدف غير موجود.', ['entity_id' => ['السجل المستهدف غير موجود.']]);
        } catch (Throwable) {
            return $this->failed($clientUuid, $actionType, 'تعذر تنفيذ العملية أثناء المزامنة.', ['operation' => ['تعذر تنفيذ العملية أثناء المزامنة.']]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $regionUuidMap
     * @return array<string, mixed>
     */
    private function execRegionCreate(User $admin, string $clientUuid, array $payload, ?string $deviceCreatedAt, array &$regionUuidMap): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if (mb_strlen($name) < 2) {
            throw DomainValidationException::withMessage('name', 'اسم المنطقة مطلوب ويجب ألا يقل عن حرفين.');
        }

        $res = $this->regionService->create($admin, [
            'client_uuid' => $clientUuid,
            'name' => $name,
            'is_active' => array_key_exists('is_active', $payload) ? (bool) $payload['is_active'] : true,
            'device_created_at' => $deviceCreatedAt,
        ]);

        $region = $res['region'];
        $regionUuidMap[$clientUuid] = (int) $region->id;

        return [
            'entity_id' => $region->id,
            'message' => 'تمت مزامنة إضافة المنطقة بنجاح.',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $regionUuidMap
     * @return array<string, mixed>
     */
    private function execRegionUpdate(User $admin, string $clientUuid, array $payload, ?string $deviceCreatedAt, array $regionUuidMap): array
    {
        $regionId = $this->resolveRegionId($payload['region_id'] ?? $payload['id'] ?? $payload['region_client_uuid'] ?? null, $regionUuidMap);
        $region = Region::query()->findOrFail($regionId);

        $name = trim((string) ($payload['name'] ?? ''));
        if (mb_strlen($name) < 2) {
            throw DomainValidationException::withMessage('name', 'اسم المنطقة مطلوب ويجب ألا يقل عن حرفين.');
        }

        $updated = $this->regionService->update($admin, $region, [
            'name' => $name,
            'is_active' => array_key_exists('is_active', $payload) ? (bool) $payload['is_active'] : (bool) $region->is_active,
            'device_created_at' => $deviceCreatedAt,
        ]);

        $this->recordSyncLog($clientUuid, $admin, 'region.update', $updated->id, ['name' => $updated->name], $deviceCreatedAt);

        return [
            'entity_id' => $updated->id,
            'message' => 'تم تحديث المنطقة بنجاح.',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $regionUuidMap
     * @return array<string, mixed>
     */
    private function execRegionToggle(User $admin, string $clientUuid, array $payload, ?string $deviceCreatedAt, array $regionUuidMap): array
    {
        $regionId = $this->resolveRegionId($payload['region_id'] ?? $payload['id'] ?? $payload['region_client_uuid'] ?? null, $regionUuidMap);
        $region = Region::query()->findOrFail($regionId);

        $updated = $this->regionService->toggle($admin, $region, $deviceCreatedAt);

        $this->recordSyncLog($clientUuid, $admin, 'region.toggle', $updated->id, ['is_active' => (bool) $updated->is_active], $deviceCreatedAt);

        return [
            'entity_id' => $updated->id,
            'message' => 'تم تغيير حالة المنطقة بنجاح.',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $regionUuidMap
     * @param  array<string, int>  $distributorUuidMap
     * @return array<string, mixed>
     */
    private function execDistributorCreate(
        User $admin,
        string $clientUuid,
        array $payload,
        ?string $deviceCreatedAt,
        array $regionUuidMap,
        array &$distributorUuidMap
    ): array {
        $name = trim((string) ($payload['name'] ?? ''));
        $phone = (string) ($payload['phone'] ?? '');
        $password = (string) ($payload['password'] ?? '');

        if (mb_strlen($name) < 2) {
            throw DomainValidationException::withMessage('name', 'اسم الموزع مطلوب.');
        }
        if (mb_strlen($password) < 6) {
            throw DomainValidationException::withMessage('password', 'كلمة المرور يجب ألا تقل عن 6 أحرف.');
        }

        $regionIds = $this->resolveRegionIdList($payload, $regionUuidMap);

        $res = $this->distributorService->create($admin, [
            'client_uuid' => $clientUuid,
            'name' => $name,
            'phone' => $phone,
            'password' => $password,
            'email' => $payload['email'] ?? null,
            'is_active' => array_key_exists('is_active', $payload) ? (bool) $payload['is_active'] : true,
            'region_ids' => $regionIds,
            'device_created_at' => $deviceCreatedAt,
        ]);

        $distributor = $res['distributor'];
        $distributorUuidMap[$clientUuid] = (int) $distributor->id;

        return [
            'entity_id' => $distributor->id,
            'message' => 'تمت مزامنة إنشاء حساب الموزع بنجاح.',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $regionUuidMap
     * @param  array<string, int>  $distributorUuidMap
     * @return array<string, mixed>
     */
    private function execDistributorUpdate(
        User $admin,
        string $clientUuid,
        array $payload,
        ?string $deviceCreatedAt,
        array $regionUuidMap,
        array $distributorUuidMap
    ): array {
        $distId = $this->resolveDistributorId($payload['distributor_id'] ?? $payload['id'] ?? $payload['distributor_client_uuid'] ?? null, $distributorUuidMap);
        $distributor = User::query()->findOrFail($distId);

        $updateData = [
            'name' => trim((string) ($payload['name'] ?? $distributor->name)),
            'phone' => (string) ($payload['phone'] ?? $distributor->phone),
            'password' => $payload['password'] ?? null,
            'email' => array_key_exists('email', $payload) ? $payload['email'] : $distributor->email,
            'is_active' => array_key_exists('is_active', $payload) ? (bool) $payload['is_active'] : (bool) $distributor->is_active,
            'device_created_at' => $deviceCreatedAt,
        ];

        if (array_key_exists('region_ids', $payload) || array_key_exists('region_client_uuids', $payload) || array_key_exists('region_client_uuid', $payload)) {
            $updateData['region_ids'] = $this->resolveRegionIdList($payload, $regionUuidMap);
        }

        $updated = $this->distributorService->update($admin, $distributor, $updateData);

        $this->recordSyncLog($clientUuid, $admin, 'distributor.update', $updated->id, ['name' => $updated->name], $deviceCreatedAt);

        return [
            'entity_id' => $updated->id,
            'message' => 'تم تحديث بيانات الموزع بنجاح.',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $distributorUuidMap
     * @return array<string, mixed>
     */
    private function execDistributorToggle(User $admin, string $clientUuid, array $payload, ?string $deviceCreatedAt, array $distributorUuidMap): array
    {
        $distId = $this->resolveDistributorId($payload['distributor_id'] ?? $payload['id'] ?? $payload['distributor_client_uuid'] ?? null, $distributorUuidMap);
        $distributor = User::query()->findOrFail($distId);

        $updated = $this->distributorService->toggle($admin, $distributor, $deviceCreatedAt);

        $this->recordSyncLog($clientUuid, $admin, 'distributor.toggle', $updated->id, ['is_active' => (bool) $updated->is_active], $deviceCreatedAt);

        return [
            'entity_id' => $updated->id,
            'message' => 'تم تغيير حالة الموزع بنجاح.',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $regionUuidMap
     * @param  array<string, int>  $distributorUuidMap
     * @return array<string, mixed>
     */
    private function execDistributorAssignRegions(
        User $admin,
        string $clientUuid,
        array $payload,
        ?string $deviceCreatedAt,
        array $regionUuidMap,
        array $distributorUuidMap
    ): array {
        $distId = $this->resolveDistributorId($payload['distributor_id'] ?? $payload['id'] ?? $payload['distributor_client_uuid'] ?? null, $distributorUuidMap);
        $distributor = User::query()->findOrFail($distId);

        $regionIds = $this->resolveRegionIdList($payload, $regionUuidMap);
        $updated = $this->distributorService->assignRegions($admin, $distributor, $regionIds, $deviceCreatedAt);

        $this->recordSyncLog($clientUuid, $admin, 'distributor.assign_regions', $updated->id, ['region_ids' => $regionIds], $deviceCreatedAt);

        return [
            'entity_id' => $updated->id,
            'message' => 'تم تحديث خط سير الموزع بنجاح.',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $distributorUuidMap
     * @return array<string, mixed>
     */
    private function execDistributorResetDevice(User $admin, string $clientUuid, array $payload, ?string $deviceCreatedAt, array $distributorUuidMap): array
    {
        $distId = $this->resolveDistributorId($payload['distributor_id'] ?? $payload['id'] ?? $payload['distributor_client_uuid'] ?? null, $distributorUuidMap);
        $distributor = User::query()->findOrFail($distId);

        $updated = $this->distributorService->resetDevice($admin, $distributor, $deviceCreatedAt);

        $this->recordSyncLog($clientUuid, $admin, 'distributor.reset_device', $updated->id, ['device_reset' => true], $deviceCreatedAt);

        return [
            'entity_id' => $updated->id,
            'message' => 'تم تصفير قفل الجهاز للموزع بنجاح.',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $productUuidMap
     * @return array<string, mixed>
     */
    private function execProductCreate(User $admin, string $clientUuid, array $payload, ?string $deviceCreatedAt, array &$productUuidMap): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if (mb_strlen($name) < 2) {
            throw DomainValidationException::withMessage('name', 'اسم المنتج مطلوب ويجب ألا يقل عن حرفين.');
        }

        $isCartonOnly = filter_var($payload['is_carton_only'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $unitsPerCarton = $isCartonOnly ? 1 : (int) ($payload['units_per_carton'] ?? 0);
        if ($unitsPerCarton < 1) {
            throw DomainValidationException::withMessage('units_per_carton', 'عدد الوحدات في الكرتون يجب أن يكون 1 على الأقل.');
        }

        $majorUnit = isset($payload['major_unit_name']) && trim((string) $payload['major_unit_name']) !== ''
            ? trim((string) $payload['major_unit_name'])
            : (isset($payload['large_unit_name']) && trim((string) $payload['large_unit_name']) !== ''
                ? trim((string) $payload['large_unit_name'])
                : 'كرتون');

        $res = $this->productService->create($admin, [
            'client_uuid' => $clientUuid,
            'category_id' => $payload['category_id'] ?? null,
            'sku' => $payload['sku'] ?? null,
            'major_unit_name' => $majorUnit,
            'name' => $name,
            'small_unit_name' => $isCartonOnly ? $majorUnit : ($payload['small_unit_name'] ?? 'باكت'),
            'large_unit_name' => $majorUnit,
            'units_per_carton' => $unitsPerCarton,
            'is_carton_only' => $isCartonOnly,
            'carton_price' => $payload['carton_price'] ?? 0,
            'small_unit_price' => $isCartonOnly ? ($payload['carton_price'] ?? 0) : ($payload['small_unit_price'] ?? 0),
            'currency_code' => $payload['currency_code'] ?? 'SAR',
            'is_active' => array_key_exists('is_active', $payload) ? (bool) $payload['is_active'] : true,
            'has_clearance' => array_key_exists('has_clearance', $payload) ? (bool) $payload['has_clearance'] : false,
            'clearance_carton_price' => $payload['clearance_carton_price'] ?? null,
            'clearance_max_cartons' => $payload['clearance_max_cartons'] ?? null,
            'clearance_ends_at' => $payload['clearance_ends_at'] ?? null,
            'device_created_at' => $deviceCreatedAt,
        ]);

        $product = $res['product'];
        $productUuidMap[$clientUuid] = (int) $product->id;

        return [
            'entity_id' => $product->id,
            'message' => 'تمت مزامنة إضافة المنتج بنجاح.',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $productUuidMap
     * @return array<string, mixed>
     */
    private function execProductUpdate(User $admin, string $clientUuid, array $payload, ?string $deviceCreatedAt, array $productUuidMap): array
    {
        $productId = $this->resolveProductId($payload['product_id'] ?? $payload['id'] ?? $payload['product_client_uuid'] ?? null, $productUuidMap);
        $product = Product::query()->findOrFail($productId);

        $majorUnit = isset($payload['major_unit_name']) && trim((string) $payload['major_unit_name']) !== ''
            ? trim((string) $payload['major_unit_name'])
            : (isset($payload['large_unit_name']) && trim((string) $payload['large_unit_name']) !== ''
                ? trim((string) $payload['large_unit_name'])
                : $product->majorUnitName());

        $updateData = [
            'category_id' => $payload['category_id'] ?? $product->category_id,
            'sku' => array_key_exists('sku', $payload) ? $payload['sku'] : $product->sku,
            'major_unit_name' => $majorUnit,
            'name' => trim((string) ($payload['name'] ?? $product->name)),
            'small_unit_name' => $payload['small_unit_name'] ?? $product->small_unit_name,
            'large_unit_name' => $majorUnit,
            'units_per_carton' => array_key_exists('units_per_carton', $payload) && $payload['units_per_carton'] !== null
                ? (int) $payload['units_per_carton']
                : (int) $product->units_per_carton,
            'is_carton_only' => array_key_exists('is_carton_only', $payload)
                ? filter_var($payload['is_carton_only'], FILTER_VALIDATE_BOOLEAN)
                : (bool) $product->is_carton_only,
            'carton_price' => $payload['carton_price'] ?? $product->carton_price,
            'small_unit_price' => array_key_exists('small_unit_price', $payload) && $payload['small_unit_price'] !== null
                ? $payload['small_unit_price']
                : $product->small_unit_price,
            'currency_code' => array_key_exists('currency_code', $payload) && $payload['currency_code'] !== null
                ? $payload['currency_code']
                : ($product->currency_code ?: 'SAR'),
            'is_active' => array_key_exists('is_active', $payload) ? (bool) $payload['is_active'] : (bool) $product->is_active,
            'device_created_at' => $deviceCreatedAt,
        ];

        if (array_key_exists('has_clearance', $payload)) {
            $updateData['has_clearance'] = (bool) $payload['has_clearance'];
            $updateData['clearance_carton_price'] = $payload['clearance_carton_price'] ?? null;
            $updateData['clearance_max_cartons'] = $payload['clearance_max_cartons'] ?? null;
            $updateData['clearance_ends_at'] = $payload['clearance_ends_at'] ?? null;
        }

        $updated = $this->productService->update($admin, $product, $updateData);

        $this->recordSyncLog($clientUuid, $admin, 'product.update', $updated->id, ['name' => $updated->name], $deviceCreatedAt);

        return [
            'entity_id' => $updated->id,
            'message' => 'تم تحديث بيانات المنتج بنجاح.',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $productUuidMap
     * @return array<string, mixed>
     */
    private function execProductToggle(User $admin, string $clientUuid, array $payload, ?string $deviceCreatedAt, array $productUuidMap): array
    {
        $productId = $this->resolveProductId($payload['product_id'] ?? $payload['id'] ?? $payload['product_client_uuid'] ?? null, $productUuidMap);
        $product = Product::query()->findOrFail($productId);

        $updated = $this->productService->toggle($admin, $product, $deviceCreatedAt);

        $this->recordSyncLog($clientUuid, $admin, 'product.toggle', $updated->id, ['is_active' => (bool) $updated->is_active], $deviceCreatedAt);

        return [
            'entity_id' => $updated->id,
            'message' => 'تم تغيير حالة المنتج بنجاح.',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function execCurrencyUpdate(User $admin, string $clientUuid, array $payload, ?string $deviceCreatedAt): array
    {
        $code = strtoupper(trim((string) ($payload['code'] ?? $payload['currency_code'] ?? $payload['id'] ?? '')));
        if ($code === '') {
            throw DomainValidationException::withMessage('code', 'رمز العملة مطلوب.');
        }

        $currency = Currency::query()->where('code', $code)->firstOrFail();

        $updated = $this->currencyService->update($admin, $currency, [
            'exchange_rate' => $payload['exchange_rate'] ?? $currency->exchange_rate,
            'is_active' => array_key_exists('is_active', $payload) ? $payload['is_active'] : $currency->is_active,
            'device_created_at' => $deviceCreatedAt,
        ]);

        $this->recordSyncLog($clientUuid, $admin, 'currency.update', null, [
            'code' => $updated->code,
            'exchange_rate' => (float) $updated->exchange_rate,
        ], $deviceCreatedAt);

        return [
            'entity_id' => null,
            'message' => "تم تحديث سعر صرف {$updated->code} بنجاح.",
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $distributorUuidMap
     * @return array<string, mixed>
     */
    private function execCycleOpen(User $admin, string $clientUuid, array $payload, ?string $deviceCreatedAt, array $distributorUuidMap): array
    {
        $distId = $this->resolveDistributorId($payload['distributor_id'] ?? $payload['distributor_client_uuid'] ?? null, $distributorUuidMap);

        $result = $this->cycleService->openCycle($admin, [
            'client_uuid' => $clientUuid,
            'distributor_id' => $distId,
            'notes' => $payload['notes'] ?? null,
            'device_created_at' => $deviceCreatedAt,
        ]);

        return [
            'entity_id' => (int) $result['cycle']['id'],
            'message' => 'تم فتح دورة التصفية الجديدة بنجاح.',
        ];
    }

    /**
     * Resolve product_id from numeric ID, offline_<uuid>, or a product_client_uuid in admin_sync_logs.
     *
     * @param  array<string, int>  $productUuidMap
     */
    private function resolveProductId(mixed $raw, array $productUuidMap): int
    {
        if (is_int($raw) || (is_string($raw) && ctype_digit($raw))) {
            return (int) $raw;
        }

        if (is_string($raw)) {
            $clean = strtolower(trim($raw));
            if (str_starts_with($clean, 'offline_')) {
                $clean = substr($clean, strlen('offline_'));
            }

            if (Str::isUuid($clean)) {
                if (isset($productUuidMap[$clean])) {
                    return $productUuidMap[$clean];
                }

                $loggedId = AdminSyncLog::query()
                    ->where('client_uuid', $clean)
                    ->where('action_type', 'product.create')
                    ->value('entity_id');

                if ($loggedId !== null) {
                    return (int) $loggedId;
                }
            }
        }

        throw DomainValidationException::withMessage('product_id', 'تعذر العثور على المنتج المطلوب.');
    }

    /**
     * Resolve region_id from numeric ID, offline_<uuid>, or a region_client_uuid in admin_sync_logs.
     *
     * @param  array<string, int>  $regionUuidMap
     */
    private function resolveRegionId(mixed $raw, array $regionUuidMap): int
    {
        if (is_int($raw) || (is_string($raw) && ctype_digit($raw))) {
            return (int) $raw;
        }

        if (is_string($raw)) {
            $clean = strtolower(trim($raw));
            if (str_starts_with($clean, 'offline_')) {
                $clean = substr($clean, strlen('offline_'));
            }

            if (Str::isUuid($clean)) {
                if (isset($regionUuidMap[$clean])) {
                    return $regionUuidMap[$clean];
                }

                $loggedId = AdminSyncLog::query()
                    ->where('client_uuid', $clean)
                    ->where('action_type', 'region.create')
                    ->value('entity_id');

                if ($loggedId !== null) {
                    return (int) $loggedId;
                }
            }
        }

        throw DomainValidationException::withMessage('region_id', 'تعذر العثور على المنطقة المطلوبة.');
    }

    /**
     * Resolve a combined list of region_ids, region_client_uuid, and region_client_uuids.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $regionUuidMap
     * @return list<int>
     */
    private function resolveRegionIdList(array $payload, array $regionUuidMap): array
    {
        $resolved = [];

        foreach ($payload['region_ids'] ?? [] as $item) {
            $resolved[] = $this->resolveRegionId($item, $regionUuidMap);
        }

        if (! empty($payload['region_client_uuid'])) {
            $resolved[] = $this->resolveRegionId($payload['region_client_uuid'], $regionUuidMap);
        }

        foreach ($payload['region_client_uuids'] ?? [] as $uuidItem) {
            $resolved[] = $this->resolveRegionId($uuidItem, $regionUuidMap);
        }

        return array_values(array_unique($resolved));
    }

    /**
     * @param  array<string, int>  $distributorUuidMap
     */
    private function resolveDistributorId(mixed $raw, array $distributorUuidMap): int
    {
        if (is_int($raw) || (is_string($raw) && ctype_digit($raw))) {
            return (int) $raw;
        }

        if (is_string($raw)) {
            $clean = strtolower(trim($raw));
            if (str_starts_with($clean, 'offline_')) {
                $clean = substr($clean, strlen('offline_'));
            }

            if (Str::isUuid($clean)) {
                if (isset($distributorUuidMap[$clean])) {
                    return $distributorUuidMap[$clean];
                }

                $loggedId = AdminSyncLog::query()
                    ->where('client_uuid', $clean)
                    ->where('action_type', 'distributor.create')
                    ->value('entity_id');

                if ($loggedId !== null) {
                    return (int) $loggedId;
                }
            }
        }

        throw DomainValidationException::withMessage('distributor_id', 'تعذر العثور على الموزع المطلوب.');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $regionUuidMap
     * @param  array<string, int>  $customerUuidMap
     * @return array<string, mixed>
     */
    private function execCustomerCreate(
        User $admin,
        string $clientUuid,
        array $payload,
        ?string $deviceCreatedAt,
        array $regionUuidMap,
        array &$customerUuidMap,
    ): array {
        $name = trim((string) ($payload['name'] ?? ''));
        if (mb_strlen($name) < 2) {
            throw DomainValidationException::withMessage('name', 'اسم البقالة / العميل مطلوب ويجب ألا يقل عن حرفين.');
        }

        $regionId = $this->resolveRegionId($payload['region_id'] ?? $payload['region_client_uuid'] ?? null, $regionUuidMap);

        $res = $this->customerService->create($admin, [
            'client_uuid' => $clientUuid,
            'name' => $name,
            'phone' => $payload['phone'] ?? null,
            'region_id' => $regionId,
            'address' => $payload['address'] ?? null,
            'opening_balance' => $payload['opening_balance'] ?? 0,
            'is_active' => array_key_exists('is_active', $payload) ? (bool) $payload['is_active'] : true,
            'device_created_at' => $deviceCreatedAt,
        ]);

        $customer = $res['customer'];
        $customerUuidMap[$clientUuid] = (int) $customer->id;

        return [
            'entity_id' => $customer->id,
            'message' => 'تمت مزامنة إضافة البقالة بنجاح.',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $regionUuidMap
     * @param  array<string, int>  $customerUuidMap
     * @return array<string, mixed>
     */
    private function execCustomerUpdate(
        User $admin,
        string $clientUuid,
        array $payload,
        ?string $deviceCreatedAt,
        array $regionUuidMap,
        array $customerUuidMap,
    ): array {
        $customerId = $this->resolveCustomerId($payload['customer_id'] ?? $payload['id'] ?? $payload['customer_client_uuid'] ?? null, $customerUuidMap);
        $customer = Customer::query()->findOrFail($customerId);

        $name = trim((string) ($payload['name'] ?? $customer->name));
        if (mb_strlen($name) < 2) {
            throw DomainValidationException::withMessage('name', 'اسم البقالة يجب ألا يقل عن حرفين.');
        }

        $rawRegion = $payload['region_id'] ?? $payload['region_client_uuid'] ?? null;
        $regionId = $rawRegion !== null && $rawRegion !== ''
            ? $this->resolveRegionId($rawRegion, $regionUuidMap)
            : (int) $customer->region_id;

        $updated = $this->customerService->update($admin, $customer, [
            'name' => $name,
            'phone' => array_key_exists('phone', $payload) ? $payload['phone'] : $customer->phone,
            'region_id' => $regionId,
            'address' => array_key_exists('address', $payload) ? $payload['address'] : $customer->address,
            'is_active' => array_key_exists('is_active', $payload) ? (bool) $payload['is_active'] : (bool) $customer->is_active,
            'device_created_at' => $deviceCreatedAt,
        ]);

        $this->recordSyncLog($clientUuid, $admin, 'customer.update', $updated->id, ['name' => $updated->name], $deviceCreatedAt);

        return [
            'entity_id' => $updated->id,
            'message' => 'تمت مزامنة تحديث بيانات البقالة بنجاح.',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, int>  $customerUuidMap
     * @return array<string, mixed>
     */
    private function execCustomerToggle(
        User $admin,
        string $clientUuid,
        array $payload,
        ?string $deviceCreatedAt,
        array $customerUuidMap,
    ): array {
        $customerId = $this->resolveCustomerId($payload['customer_id'] ?? $payload['id'] ?? $payload['customer_client_uuid'] ?? null, $customerUuidMap);
        $customer = Customer::query()->findOrFail($customerId);

        $updated = $this->customerService->toggle($admin, $customer, $deviceCreatedAt);

        $this->recordSyncLog($clientUuid, $admin, 'customer.toggle', $updated->id, ['is_active' => (bool) $updated->is_active], $deviceCreatedAt);

        return [
            'entity_id' => $updated->id,
            'message' => 'تم تغيير حالة البقالة بنجاح.',
        ];
    }

    /**
     * @param  array<string, int>  $customerUuidMap
     */
    private function resolveCustomerId(mixed $raw, array $customerUuidMap): int
    {
        if (is_int($raw) || (is_string($raw) && ctype_digit($raw))) {
            return (int) $raw;
        }

        if (is_string($raw)) {
            $clean = strtolower(trim($raw));
            if (str_starts_with($clean, 'offline_')) {
                $clean = substr($clean, strlen('offline_'));
            }

            if (Str::isUuid($clean)) {
                if (isset($customerUuidMap[$clean])) {
                    return $customerUuidMap[$clean];
                }

                $loggedId = AdminSyncLog::query()
                    ->where('client_uuid', $clean)
                    ->where('action_type', 'customer.create')
                    ->value('entity_id');

                if ($loggedId !== null) {
                    return (int) $loggedId;
                }

                $byCustomerUuid = Customer::query()->where('client_uuid', $clean)->value('id');
                if ($byCustomerUuid !== null) {
                    return (int) $byCustomerUuid;
                }
            }
        }

        throw DomainValidationException::withMessage('customer_id', 'تعذر العثور على البقالة المطلوبة.');
    }

    /**
     * @param  array<string, mixed>  $resultPayload
     */
    private function recordSyncLog(
        string $clientUuid,
        User $admin,
        string $actionType,
        ?int $entityId,
        array $resultPayload,
        ?string $deviceCreatedAt
    ): void {
        AdminSyncLog::query()->create([
            'client_uuid' => $clientUuid,
            'admin_id' => $admin->id,
            'action_type' => $actionType,
            'entity_id' => $entityId,
            'result_payload' => $resultPayload,
            'device_created_at' => $this->parseTimestamp($deviceCreatedAt),
        ]);
    }

    private function parseTimestamp(?string $value): Carbon
    {
        if (blank($value)) {
            return now('Asia/Aden');
        }

        $trimmed = trim($value);
        $hasTz = (bool) preg_match('/(Z|[+-]\d{2}:?\d{2})$/i', $trimmed);

        return $hasTz
            ? Carbon::parse($trimmed)->setTimezone('Asia/Aden')
            : Carbon::parse($trimmed, 'Asia/Aden');
    }

    /**
     * @param  array<string, list<string>>  $errors
     * @return array<string, mixed>
     */
    private function failed(?string $clientUuid, ?string $actionType, string $message, array $errors): array
    {
        return [
            'client_uuid' => $clientUuid,
            'action_type' => $actionType,
            'status' => 'failed',
            'message' => $message,
            'errors' => $errors,
        ];
    }
}
