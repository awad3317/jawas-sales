<?php

namespace App\Services\Distributor;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class CustomerService
{
    /**
     * List active customers ordered by name with optional region, search (name/phone/address), and debt filters.
     *
     * @param  array{region_id?: mixed, search?: mixed, has_debt?: mixed}  $filters
     * @return Collection<int, Customer>
     */
    public function listActiveCustomers(array $filters = []): Collection
    {
        $query = Customer::query()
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
            ->orderBy('name')
            ->orderBy('id')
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
     *     device_created_at?: ?string
     * }  $data
     * @return array{customer: Customer, created: bool}
     */
    public function createOrGet(User $distributor, array $data): array
    {
        $existing = Customer::query()
            ->where('client_uuid', $data['client_uuid'])
            ->first();

        if ($existing !== null) {
            return [
                'customer' => $existing,
                'created' => false,
            ];
        }

        $deviceCreatedAt = ! empty($data['device_created_at'])
            ? Carbon::parse($data['device_created_at'])
            : now();

        $normalizedPhone = isset($data['phone'])
            ? Customer::normalizeYemeniPhone((string) $data['phone'])
            : null;

        $cleanAddress = isset($data['address']) && trim((string) $data['address']) !== ''
            ? trim((string) $data['address'])
            : null;

        $customer = Customer::query()->create([
            'client_uuid' => $data['client_uuid'],
            'name' => trim($data['name']),
            'phone' => $normalizedPhone,
            'region_id' => (int) $data['region_id'],
            'address' => $cleanAddress,
            'created_by' => $distributor->id,
            'credit_limit' => '0.00',
            'current_balance' => '0.00',
            'last_transaction_at' => null,
            'is_active' => true,
            'device_created_at' => $deviceCreatedAt,
            'synced_at' => now(),
        ]);

        return [
            'customer' => $customer,
            'created' => true,
        ];
    }
}
