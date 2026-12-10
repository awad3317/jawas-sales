<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'password',
        'role',
        'region_id',
        'device_id',
        'last_synced_at',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function assignedRegions(): BelongsToMany
    {
        return $this->belongsToMany(Region::class, 'distributor_region', 'distributor_id', 'region_id')
            ->withTimestamps();
    }

    /**
     * Return active region IDs assigned to this distributor's route.
     *
     * @return array<int, int>
     */
    public function assignedRegionIds(): array
    {
        if ($this->relationLoaded('assignedRegions')) {
            return $this->assignedRegions
                ->filter(fn (Region $region): bool => $region->is_active !== false)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->values()
                ->all();
        }

        return $this->assignedRegions()
            ->where('regions.is_active', true)
            ->pluck('regions.id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function canAccessRegion(int $regionId): bool
    {
        return in_array($regionId, $this->assignedRegionIds(), true);
    }

    public function createdCustomers(): HasMany
    {
        return $this->hasMany(Customer::class, 'created_by');
    }

    public function settlementCycles(): HasMany
    {
        return $this->hasMany(SettlementCycle::class, 'distributor_id');
    }

    public function custodies(): HasMany
    {
        return $this->hasMany(Custody::class, 'distributor_id');
    }

    public function vanStocks(): HasMany
    {
        return $this->hasMany(VanStock::class, 'distributor_id');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'distributor_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'distributor_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'distributor_id');
    }

    public function customerLedgerEntries(): HasMany
    {
        return $this->hasMany(CustomerLedgerEntry::class, 'distributor_id');
    }

    public function clearanceDiscounts(): HasMany
    {
        return $this->hasMany(ClearanceDiscount::class, 'distributor_id');
    }

    public function distributorClearances(): HasMany
    {
        return $this->hasMany(DistributorProductClearance::class, 'distributor_id');
    }

    public function syncBatches(): HasMany
    {
        return $this->hasMany(SyncBatch::class, 'distributor_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
