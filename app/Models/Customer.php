<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_uuid',
        'name',
        'phone',
        'region_id',
        'address',
        'created_by',
        'credit_limit',
        'current_balance',
        'last_transaction_at',
        'is_active',
        'device_created_at',
        'synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credit_limit' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'last_transaction_at' => 'datetime',
            'is_active' => 'boolean',
            'device_created_at' => 'datetime',
            'synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Customer $customer): void {
            $customer->ensureDefaultAccounts();
        });
    }

    /**
     * Retrieve the customer's account for a specific 3-letter currency code.
     */
    public function accountFor(string $currencyCode): ?CustomerAccount
    {
        $normalized = strtoupper(trim($currencyCode));
        if ($normalized === '') {
            return null;
        }

        if ($this->relationLoaded('accounts')) {
            return $this->accounts->first(
                fn (CustomerAccount $account): bool => strtoupper((string) $account->currency_code) === $normalized
            );
        }

        return $this->accounts()->where('currency_code', $normalized)->first();
    }

    /**
     * Ensure default SAR and YER ledger accounts exist (never auto-creates optional currencies such as USD).
     */
    public function ensureDefaultAccounts(): void
    {
        if (! $this->exists) {
            return;
        }

        $sarOpening = $this->getAttribute('opening_balance') !== null
            ? number_format((float) $this->getAttribute('opening_balance'), 2, '.', '')
            : '0.00';
        $sarCurrent = $this->getAttribute('current_balance') !== null
            ? number_format((float) $this->getAttribute('current_balance'), 2, '.', '')
            : '0.00';

        $now = now();

        $inserted = $this->accounts()->getModel()->newQuery()->insertOrIgnore([
            [
                'customer_id' => $this->id,
                'currency_code' => 'SAR',
                'opening_balance' => $sarOpening,
                'current_balance' => $sarCurrent,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'customer_id' => $this->id,
                'currency_code' => 'YER',
                'opening_balance' => '0.00',
                'current_balance' => '0.00',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        if ($inserted > 0 && $this->relationLoaded('accounts')) {
            $this->unsetRelation('accounts');
        }
    }

    /**
     * Open (or reactivate) an optional currency account such as USD for this customer.
     */
    public function openCurrencyAccount(string $currencyCode, float $openingBalance = 0.0): CustomerAccount
    {
        $normalized = strtoupper(trim($currencyCode));
        if (strlen($normalized) !== 3) {
            throw new \InvalidArgumentException("Invalid currency code: {$currencyCode}");
        }

        $formattedBalance = number_format($openingBalance, 2, '.', '');

        /** @var CustomerAccount $account */
        $account = $this->accounts()->firstOrCreate(
            ['currency_code' => $normalized],
            [
                'opening_balance' => $formattedBalance,
                'current_balance' => $formattedBalance,
                'is_active' => true,
            ]
        );

        if (! $account->is_active) {
            $account->forceFill(['is_active' => true])->save();
        }

        if ($account->wasRecentlyCreated && $this->relationLoaded('accounts')) {
            $this->unsetRelation('accounts');
        }

        return $account;
    }

    /**
     * Normalize a Yemeni phone number into canonical 12-digit international format (967XXXXXXXXX).
     */
    public static function normalizeYemeniPhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $trimmed = preg_replace('/^\s+|\s+$/u', '', $phone) ?? trim($phone);
        if ($trimmed === '') {
            return null;
        }

        $arabicIndic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $easternArabic = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $western = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        $converted = str_replace($arabicIndic, $western, $trimmed);
        $converted = str_replace($easternArabic, $western, $converted);
        // Strip whitespace, punctuation formatting, directional marks (RTL/LTR), and Unicode dashes
        $cleaned = preg_replace('/[\s\-\+\(\)\.\p{Cf}\p{Pd}]+/u', '', $converted) ?? $converted;

        if ($cleaned === '') {
            return null;
        }

        if (preg_match('/^\d+$/', $cleaned) !== 1) {
            return $cleaned;
        }

        if (strlen($cleaned) === 14 && str_starts_with($cleaned, '00967')) {
            $cleaned = substr($cleaned, 5);
        } elseif (strlen($cleaned) === 12 && str_starts_with($cleaned, '967')) {
            $cleaned = substr($cleaned, 3);
        } elseif (strlen($cleaned) === 10 && str_starts_with($cleaned, '0')) {
            $cleaned = substr($cleaned, 1);
        }

        if (strlen($cleaned) === 9) {
            return '967'.$cleaned;
        }

        return $cleaned;
    }

    /**
     * Format a stored phone number into its 9-digit local Yemeni representation for UI display.
     */
    public static function formatLocalPhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $normalized = self::normalizeYemeniPhone($phone) ?? trim($phone);

        if (strlen($normalized) === 12 && str_starts_with($normalized, '967')) {
            return substr($normalized, 3);
        }

        return $normalized;
    }

    public function scopeForDistributorRoute(Builder $query, User $distributor): Builder
    {
        $regionIds = $distributor->assignedRegionIds();

        if ($regionIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('region_id', $regionIds);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(CustomerAccount::class);
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(CustomerLedgerEntry::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function salesReturns(): HasMany
    {
        return $this->hasMany(SalesReturn::class);
    }
}
