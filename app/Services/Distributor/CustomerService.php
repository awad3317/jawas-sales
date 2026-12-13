<?php

namespace App\Services\Distributor;

use App\Exceptions\DomainValidationException;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Region;
use App\Models\User;
use App\Services\StatementService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class CustomerService
{
    /**
     * List active customers ordered by name with optional region, search (name/phone/address), and debt filters.
     *
     * @param  array{region_id?: mixed, search?: mixed, has_debt?: mixed}  $filters
     * @return Collection<int, Customer>
     */
    public function listActiveCustomers(User $distributor, array $filters = []): Collection
    {
        $query = Customer::query()
            ->forDistributorRoute($distributor)
            ->with([
                'region:id,name',
                'accounts' => fn ($q) => $q->orderBy('id'),
            ])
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
            ->where('is_active', true);

        if (isset($filters['region_id']) && $filters['region_id'] !== '') {
            $query->where('region_id', (int) $filters['region_id']);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $westernSearch = str_replace(
                ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
                ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
                $search
            );
            $escaped = addcslashes($westernSearch, '%_\\');
            $query->where(function ($sub) use ($escaped): void {
                $sub->where('name', 'like', "%{$escaped}%")
                    ->orWhere('phone', 'like', "%{$escaped}%")
                    ->orWhere('address', 'like', "%{$escaped}%");
            });
        }

        if (isset($filters['has_debt']) && filter_var($filters['has_debt'], FILTER_VALIDATE_BOOLEAN)) {
            $query->where('current_balance', '>', 0);
        }

        return $query
            ->orderBy('name', 'asc')
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * Idempotently create a customer or return the existing record matching client_uuid.
     *
     * @param  array{
     *     client_uuid: string,
     *     name: string,
     *     phone?: ?string,
     *     region_id: int|string,
     *     address?: ?string,
     *     opening_balance?: mixed,
     *     current_balance?: mixed,
     *     device_created_at?: ?string
     * }  $data
     * @return array{customer: Customer, created: bool}
     */
    public function createOrGet(User $distributor, array $data): array
    {
        return DB::transaction(function () use ($distributor, $data): array {
            $requestedRegionId = (int) ($data['region_id'] ?? 0);

            $existing = Customer::query()
                ->where('client_uuid', $data['client_uuid'])
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if (! $distributor->canAccessRegion((int) $existing->region_id)) {
                    throw new AccessDeniedHttpException('لا تملك صلاحية الوصول أو التعامل مع بقالة خارج مناطق خط سيرك.');
                }

                $existing->loadMissing(['region:id,name', 'accounts' => fn ($q) => $q->orderBy('id')]);

                return [
                    'customer' => $existing,
                    'created' => false,
                ];
            }

            if (! $distributor->canAccessRegion($requestedRegionId)) {
                throw DomainValidationException::withMessage(
                    'region_id',
                    'المنطقة المختارة غير مدرجة ضمن خط سيرك المعتمد.'
                );
            }

            $deviceCreatedAt = $this->parseDeviceTimestamp(
                isset($data['device_created_at']) ? (string) $data['device_created_at'] : null
            );
            $now = now('Asia/Aden');

            $normalizedPhone = isset($data['phone'])
                ? Customer::normalizeYemeniPhone((string) $data['phone'])
                : null;

            $cleanAddress = isset($data['address']) && trim((string) $data['address']) !== ''
                ? trim((string) $data['address'])
                : null;

            $initialBalanceRaw = $data['opening_balance'] ?? $data['current_balance'] ?? 0;
            $initialBalance = round((float) $initialBalanceRaw, 2);

            $customer = Customer::query()->create([
                'client_uuid' => $data['client_uuid'],
                'name' => trim($data['name']),
                'phone' => $normalizedPhone,
                'region_id' => (int) $data['region_id'],
                'address' => $cleanAddress,
                'created_by' => $distributor->id,
                'credit_limit' => '0.00',
                'current_balance' => number_format($initialBalance, 2, '.', ''),
                'last_transaction_at' => abs($initialBalance) > 0.009 ? $deviceCreatedAt : null,
                'is_active' => true,
                'device_created_at' => $deviceCreatedAt,
                'synced_at' => $now,
            ]);

            if (abs($initialBalance) > 0.009) {
                StatementService::reconcileCustomerOpeningBalance($customer, $distributor->id);
            }

            return [
                'customer' => ($customer->fresh(['region:id,name', 'accounts' => fn ($q) => $q->orderBy('id')]) ?? $customer),
                'created' => true,
            ];
        });
    }

    /**
     * Update editable customer profile fields atomically and record a detailed before/after audit log entry.
     *
     * @param  array{
     *     name: string,
     *     phone?: ?string,
     *     region_id: int|string,
     *     address?: ?string,
     *     device_created_at?: ?string
     * }  $data
     */
    public function update(User $distributor, Customer $customer, array $data): Customer
    {
        return DB::transaction(function () use ($distributor, $customer, $data): Customer {
            /** @var Customer $lockedCustomer */
            $lockedCustomer = Customer::query()
                ->whereKey($customer->id)
                ->with('region:id,name')
                ->lockForUpdate()
                ->firstOrFail();

            if (
                ! $distributor->canAccessRegion((int) $lockedCustomer->region_id)
                || ! $distributor->canAccessRegion((int) ($data['region_id'] ?? 0))
            ) {
                throw new AccessDeniedHttpException('لا تملك صلاحية تعديل بقالة خارج مناطق خط سيرك.');
            }

            $oldName = trim((string) $lockedCustomer->name);
            $oldPhone = $lockedCustomer->phone !== null && trim((string) $lockedCustomer->phone) !== ''
                ? (string) $lockedCustomer->phone
                : null;
            $oldPhoneLocal = Customer::formatLocalPhone($oldPhone);
            $oldRegionId = (int) $lockedCustomer->region_id;
            $oldRegionName = $lockedCustomer->region?->name;
            $oldAddress = $lockedCustomer->address !== null && trim((string) $lockedCustomer->address) !== ''
                ? trim((string) $lockedCustomer->address)
                : null;

            $newName = trim((string) $data['name']);
            $newPhone = array_key_exists('phone', $data)
                ? ($data['phone'] !== null && trim((string) $data['phone']) !== ''
                    ? Customer::normalizeYemeniPhone((string) $data['phone'])
                    : null)
                : $oldPhone;

            if ($newPhone !== null && $oldPhone !== $newPhone) {
                $duplicateExists = Customer::query()
                    ->where('phone', $newPhone)
                    ->whereKeyNot($lockedCustomer->id)
                    ->exists();

                if ($duplicateExists) {
                    throw DomainValidationException::withMessage(
                        'phone',
                        'رقم الهاتف مسجل مسبقاً لبقالة أخرى.'
                    );
                }
            }

            $newPhoneLocal = Customer::formatLocalPhone($newPhone);
            $newRegionId = (int) $data['region_id'];
            $newRegionName = $newRegionId === $oldRegionId
                ? $oldRegionName
                : Region::query()->whereKey($newRegionId)->value('name');

            $newAddress = array_key_exists('address', $data)
                ? ($data['address'] !== null && trim((string) $data['address']) !== ''
                    ? trim((string) $data['address'])
                    : null)
                : $oldAddress;

            $changes = [];
            $oldAuditValues = [];
            $newAuditValues = [];

            if ($oldName !== $newName) {
                $changes['name'] = [
                    'label' => 'اسم البقالة',
                    'old' => $oldName,
                    'new' => $newName,
                ];
                $oldAuditValues['name'] = $oldName;
                $newAuditValues['name'] = $newName;
            }

            if ($oldPhone !== $newPhone) {
                $oldPhoneDisplay = $oldPhoneLocal ?? 'فارغ';
                $newPhoneDisplay = $newPhoneLocal ?? 'فارغ';
                $changes['phone'] = [
                    'label' => 'رقم الهاتف',
                    'old' => $oldPhoneDisplay,
                    'new' => $newPhoneDisplay,
                    'old_full' => $oldPhone,
                    'new_full' => $newPhone,
                ];
                $oldAuditValues['phone'] = $oldPhoneDisplay;
                $oldAuditValues['phone_full'] = $oldPhone;
                $newAuditValues['phone'] = $newPhoneDisplay;
                $newAuditValues['phone_full'] = $newPhone;
            }

            if ($oldRegionId !== $newRegionId) {
                $oldRegionDisplay = $oldRegionName ?? 'فارغ';
                $newRegionDisplay = $newRegionName ?? 'فارغ';
                $changes['region_id'] = [
                    'label' => 'المنطقة',
                    'old' => $oldRegionDisplay,
                    'new' => $newRegionDisplay,
                    'old_id' => $oldRegionId,
                    'new_id' => $newRegionId,
                ];
                $oldAuditValues['region'] = $oldRegionDisplay;
                $oldAuditValues['region_id'] = $oldRegionId;
                $newAuditValues['region'] = $newRegionDisplay;
                $newAuditValues['region_id'] = $newRegionId;
            }

            if ($oldAddress !== $newAddress) {
                $oldAddressDisplay = $oldAddress ?? 'فارغ';
                $newAddressDisplay = $newAddress ?? 'فارغ';
                $changes['address'] = [
                    'label' => 'العنوان',
                    'old' => $oldAddressDisplay,
                    'new' => $newAddressDisplay,
                ];
                $oldAuditValues['address'] = $oldAddressDisplay;
                $newAuditValues['address'] = $newAddressDisplay;
            }

            if ($changes === []) {
                return $lockedCustomer->load(['region', 'accounts' => fn ($q) => $q->orderBy('id')]);
            }

            $lockedCustomer->update([
                'name' => $newName,
                'phone' => $newPhone,
                'region_id' => $newRegionId,
                'address' => $newAddress,
            ]);

            $now = now('Asia/Aden');
            $deviceCreatedAt = $this->parseDeviceTimestamp(
                isset($data['device_created_at']) ? (string) $data['device_created_at'] : null
            );

            $summary = "تعديل بيانات البقالة ({$oldName}): ".implode(
                ' | ',
                array_map(
                    fn (array $c): string => "{$c['label']} من [{$c['old']}] إلى [{$c['new']}]",
                    $changes
                )
            );

            AuditLog::query()->create([
                'user_id' => $distributor->id,
                'action' => 'customer_updated',
                'entity_type' => 'Customer',
                'entity_id' => $lockedCustomer->id,
                'old_values' => $oldAuditValues,
                'new_values' => array_merge($newAuditValues, [
                    'changes' => $changes,
                    'summary' => $summary,
                ]),
                'is_red_flag' => false,
                'device_created_at' => $deviceCreatedAt,
                'created_at' => $now,
            ]);

            return $lockedCustomer->fresh(['region', 'accounts' => fn ($q) => $q->orderBy('id')]);
        });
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
