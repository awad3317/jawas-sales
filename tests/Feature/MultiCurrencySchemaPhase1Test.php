<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomerAccount;
use App\Models\CustomerLedgerEntry;
use App\Models\CycleCashBox;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\User;
use Database\Seeders\CleanStartSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class MultiCurrencySchemaPhase1Test extends TestCase
{
    use RefreshDatabase;

    public function test_phase1_tables_and_columns_exist_with_expected_schema(): void
    {
        $this->assertTrue(Schema::hasTable('customer_accounts'));
        $this->assertTrue(Schema::hasColumns('customer_accounts', [
            'id',
            'customer_id',
            'currency_code',
            'opening_balance',
            'current_balance',
            'is_active',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasTable('cycle_cash_boxes'));
        $this->assertTrue(Schema::hasColumns('cycle_cash_boxes', [
            'id',
            'settlement_cycle_id',
            'currency_code',
            'expected_amount',
            'delivered_amount',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('products', ['currency_code']));
        $this->assertTrue(Schema::hasColumns('invoices', ['customer_account_id', 'currency_code', 'checkout_group_uuid']));
        $this->assertTrue(Schema::hasColumns('payments', [
            'customer_account_id',
            'paid_currency_code',
            'paid_amount',
            'exchange_rate',
            'account_amount',
        ]));
        $this->assertTrue(Schema::hasColumns('customer_ledger_entries', ['customer_account_id', 'currency_code']));
    }

    public function test_creating_customer_automatically_provisions_only_sar_and_yer_accounts(): void
    {
        $region = Region::query()->create(['name' => 'المكلا', 'is_active' => true]);
        $creator = User::query()->create([
            'name' => 'موزع تجريبي',
            'phone' => '967770001111',
            'email' => 'dist-phase1@jawas-sales.local',
            'password' => Hash::make('password'),
            'role' => 'distributor',
            'region_id' => $region->id,
            'is_active' => true,
        ]);

        $customer = Customer::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة التأسيس',
            'phone' => '967771112233',
            'region_id' => $region->id,
            'created_by' => $creator->id,
            'current_balance' => '250.00',
            'is_active' => true,
            'device_created_at' => now('Asia/Aden'),
        ]);

        $accounts = $customer->accounts()->orderBy('currency_code')->get();
        $this->assertCount(2, $accounts);
        $this->assertSame(['SAR', 'YER'], $accounts->pluck('currency_code')->all());

        $sarAccount = $customer->accountFor('SAR');
        $yerAccount = $customer->accountFor('YER');
        $usdAccount = $customer->accountFor('USD');

        $this->assertNotNull($sarAccount);
        $this->assertSame('250.00', $sarAccount->current_balance);
        $this->assertTrue($sarAccount->is_active);

        $this->assertNotNull($yerAccount);
        $this->assertSame('0.00', $yerAccount->current_balance);
        $this->assertTrue($yerAccount->is_active);

        $this->assertNull($usdAccount);
    }

    public function test_open_currency_account_unlocks_usd_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);

        /** @var Customer $customer */
        $customer = Customer::query()->firstOrFail();

        $this->assertNull($customer->accountFor('USD'));

        $usdAccount = $customer->openCurrencyAccount('usd', 150.50);

        $this->assertSame('USD', $usdAccount->currency_code);
        $this->assertSame('150.50', $usdAccount->opening_balance);
        $this->assertSame('150.50', $usdAccount->current_balance);
        $this->assertTrue($usdAccount->is_active);

        $this->assertCount(3, $customer->accounts()->get());
        $this->assertSame($usdAccount->id, $customer->accountFor('USD')?->id);

        // Idempotent second call does not create duplicate account
        $sameUsd = $customer->openCurrencyAccount('USD', 999.00);
        $this->assertSame($usdAccount->id, $sameUsd->id);
        $this->assertCount(3, $customer->accounts()->get());
    }

    public function test_customer_accounts_enforce_unique_customer_and_currency_constraint(): void
    {
        $this->seed(DatabaseSeeder::class);

        /** @var Customer $customer */
        $customer = Customer::query()->firstOrFail();

        $this->expectException(QueryException::class);

        CustomerAccount::query()->create([
            'customer_id' => $customer->id,
            'currency_code' => 'SAR',
            'opening_balance' => '0.00',
            'current_balance' => '0.00',
            'is_active' => true,
        ]);
    }

    public function test_cycle_cash_boxes_enforce_unique_cycle_and_currency_constraint(): void
    {
        $this->seed(DatabaseSeeder::class);

        /** @var SettlementCycle $cycle */
        $cycle = SettlementCycle::query()->where('status', 'open')->firstOrFail();

        $box = CycleCashBox::query()->create([
            'settlement_cycle_id' => $cycle->id,
            'currency_code' => 'SAR',
            'expected_amount' => '1500.00',
            'delivered_amount' => '1500.00',
        ]);

        $this->assertSame($cycle->id, $box->settlementCycle->id);
        $this->assertTrue($cycle->cashBoxes()->where('currency_code', 'SAR')->exists());

        $this->expectException(QueryException::class);

        CycleCashBox::query()->create([
            'settlement_cycle_id' => $cycle->id,
            'currency_code' => 'SAR',
            'expected_amount' => '200.00',
            'delivered_amount' => '200.00',
        ]);
    }

    public function test_customer_account_relationships_with_invoice_payment_and_ledger_entry_work(): void
    {
        $this->seed(DatabaseSeeder::class);

        /** @var User $distributor */
        $distributor = User::query()->where('role', 'distributor')->firstOrFail();
        /** @var SettlementCycle $cycle */
        $cycle = SettlementCycle::query()->where('status', 'open')->firstOrFail();
        /** @var Customer $customer */
        $customer = Customer::query()->where('name', 'بقالة السعادة')->firstOrFail();
        $sarAccount = $customer->accountFor('SAR');
        $this->assertNotNull($sarAccount);

        $category = Category::query()->firstOrFail();
        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'REL-SAR-01',
            'name' => 'منتج علاقات العملات',
            'small_unit_name' => 'حبة',
            'large_unit_name' => 'كرتون',
            'major_unit_name' => 'كرتون',
            'units_per_carton' => 12,
            'small_unit_price' => '1.00',
            'carton_price' => '12.00',
            'currency_code' => 'SAR',
            'is_active' => true,
        ]);
        $this->assertSame('SAR', $product->currency->code);

        $groupUuid = (string) Str::uuid();

        $invoice = Invoice::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'checkout_group_uuid' => $groupUuid,
            'invoice_number' => 'INV-REL-01',
            'distributor_id' => $distributor->id,
            'customer_id' => $customer->id,
            'customer_account_id' => $sarAccount->id,
            'settlement_cycle_id' => $cycle->id,
            'payment_type' => 'credit',
            'currency_code' => 'SAR',
            'exchange_rate' => '530.0000',
            'subtotal_base' => '53000.00',
            'discount_total_base' => '0.00',
            'grand_total_original' => '100.00',
            'grand_total_base' => '53000.00',
            'paid_amount_original' => '0.00',
            'paid_amount_base' => '0.00',
            'remaining_credit_base' => '53000.00',
            'device_created_at' => now('Asia/Aden'),
        ]);

        $payment = Payment::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'receipt_number' => 'RCP-REL-01',
            'distributor_id' => $distributor->id,
            'customer_id' => $customer->id,
            'customer_account_id' => $sarAccount->id,
            'settlement_cycle_id' => $cycle->id,
            'invoice_id' => $invoice->id,
            'currency_code' => 'YER',
            'paid_currency_code' => 'YER',
            'paid_amount' => '5300.00',
            'exchange_rate' => '530.0000',
            'amount_original' => '5300.00',
            'amount_base' => '5300.00',
            'account_amount' => '10.00',
            'device_created_at' => now('Asia/Aden'),
        ]);

        $ledgerEntry = CustomerLedgerEntry::query()->create([
            'customer_id' => $customer->id,
            'customer_account_id' => $sarAccount->id,
            'distributor_id' => $distributor->id,
            'settlement_cycle_id' => $cycle->id,
            'entry_type' => 'invoice',
            'reference_id' => $invoice->id,
            'currency_code' => 'SAR',
            'exchange_rate' => '1.0000',
            'amount_original' => '100.00',
            'debit' => '100.00',
            'credit' => '0.00',
            'balance_after' => '100.00',
            'device_created_at' => now('Asia/Aden'),
            'created_at' => now('Asia/Aden'),
        ]);

        $this->assertSame($customer->id, $sarAccount->customer->id);
        $this->assertSame($sarAccount->id, $invoice->customerAccount?->id);
        $this->assertSame($groupUuid, $invoice->checkout_group_uuid);
        $this->assertSame($sarAccount->id, $payment->customerAccount?->id);
        $this->assertSame('YER', $payment->paidCurrency?->code);
        $this->assertSame('10.00', $payment->account_amount);
        $this->assertSame($sarAccount->id, $ledgerEntry->customerAccount?->id);

        $this->assertCount(1, $sarAccount->invoices);
        $this->assertCount(1, $sarAccount->payments);
        $this->assertCount(1, $sarAccount->ledgerEntries);
    }

    public function test_clean_start_seeder_seeds_active_currencies(): void
    {
        $this->seed(CleanStartSeeder::class);

        $this->assertSame(3, Currency::query()->whereIn('code', ['SAR', 'YER', 'USD'])->where('is_active', true)->count());
    }

    public function test_database_seeder_seeds_active_currencies_and_default_customer_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, Currency::query()->whereIn('code', ['SAR', 'YER', 'USD'])->where('is_active', true)->count());
        $this->assertGreaterThan(0, Customer::query()->count());

        foreach (Customer::query()->get() as $customer) {
            $codes = $customer->accounts()->orderBy('currency_code')->pluck('currency_code')->all();
            $this->assertSame(['SAR', 'YER'], $codes);
        }
    }
}
