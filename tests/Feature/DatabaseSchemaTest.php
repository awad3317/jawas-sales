<?php

namespace Tests\Feature;

use App\Models\ClearanceDiscount;
use App\Models\Currency;
use App\Models\Custody;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\User;
use App\Models\VanStock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_domain_tables_exist_with_innodb_engine_and_expected_columns(): void
    {
        $expectedTables = [
            'currencies' => ['code', 'name_ar', 'symbol', 'is_base', 'exchange_rate', 'is_active', 'updated_by', 'updated_at'],
            'exchange_rate_logs' => ['id', 'currency_code', 'old_rate', 'new_rate', 'changed_by', 'created_at'],
            'regions' => ['id', 'name', 'is_active', 'created_at', 'updated_at'],
            'users' => ['id', 'name', 'phone', 'email', 'password', 'role', 'region_id', 'device_id', 'last_synced_at', 'is_active'],
            'categories' => ['id', 'name', 'sort_order', 'is_active', 'created_at', 'updated_at'],
            'products' => ['id', 'category_id', 'sku', 'name', 'small_unit_name', 'large_unit_name', 'units_per_carton', 'small_unit_price', 'carton_price', 'is_active'],
            'clearance_discounts' => ['id', 'product_id', 'distributor_id', 'clearance_carton_price', 'max_base_units', 'used_base_units', 'is_active', 'starts_at', 'ends_at', 'created_by'],
            'customers' => ['id', 'client_uuid', 'name', 'phone', 'region_id', 'address', 'created_by', 'credit_limit', 'current_balance', 'last_transaction_at', 'is_active', 'device_created_at', 'synced_at'],
            'customer_ledger_entries' => ['id', 'customer_id', 'distributor_id', 'settlement_cycle_id', 'entry_type', 'reference_id', 'currency_code', 'exchange_rate', 'amount_original', 'debit', 'credit', 'balance_after', 'device_created_at', 'created_at'],
            'settlement_cycles' => ['id', 'distributor_id', 'status', 'opened_at', 'closed_at', 'closed_by', 'expected_cash', 'received_cash', 'cash_variance', 'notes'],
            'custodies' => ['id', 'client_uuid', 'distributor_id', 'settlement_cycle_id', 'paper_invoice_number', 'paper_invoice_total', 'calculated_total', 'is_matched', 'paper_photo_path', 'is_locked', 'device_created_at', 'synced_at'],
            'custody_items' => ['id', 'custody_id', 'product_id', 'cartons_qty', 'small_units_qty', 'base_units_qty', 'carton_price_snapshot', 'small_unit_price_snapshot', 'line_total'],
            'van_stocks' => ['id', 'distributor_id', 'product_id', 'quantity_base_units', 'updated_at'],
            'stock_movements' => ['id', 'distributor_id', 'product_id', 'settlement_cycle_id', 'movement_type', 'reference_type', 'reference_id', 'quantity_change', 'balance_after', 'device_created_at', 'created_at'],
            'invoices' => ['id', 'client_uuid', 'invoice_number', 'distributor_id', 'customer_id', 'settlement_cycle_id', 'payment_type', 'currency_code', 'exchange_rate', 'subtotal_base', 'discount_total_base', 'grand_total_original', 'grand_total_base', 'paid_amount_original', 'paid_amount_base', 'remaining_credit_base', 'print_count', 'reprint_count', 'gps_lat', 'gps_lng', 'device_created_at', 'synced_at'],
            'invoice_items' => ['id', 'invoice_id', 'product_id', 'unit_type', 'quantity', 'cartons_qty', 'small_units_qty', 'base_units_deducted', 'unit_price_snapshot', 'carton_price_snapshot', 'small_unit_price_snapshot', 'is_clearance', 'clearance_discount_id', 'discount_amount_base', 'line_total_base'],
            'payments' => ['id', 'client_uuid', 'receipt_number', 'distributor_id', 'customer_id', 'settlement_cycle_id', 'invoice_id', 'currency_code', 'exchange_rate', 'amount_original', 'amount_base', 'note', 'print_count', 'device_created_at', 'synced_at'],
            'sync_batches' => ['id', 'batch_uuid', 'distributor_id', 'items_count', 'status', 'payload_summary', 'error_log', 'created_at', 'completed_at'],
            'audit_logs' => ['id', 'user_id', 'action', 'entity_type', 'entity_id', 'old_values', 'new_values', 'is_red_flag', 'device_created_at', 'created_at'],
        ];

        $databaseName = DB::connection()->getDatabaseName();

        foreach ($expectedTables as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
            $this->assertTrue(Schema::hasColumns($table, $columns), "Missing columns in table: {$table}");

            $engine = DB::selectOne(
                'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
                [$databaseName, $table]
            );
            $this->assertSame('InnoDB', $engine?->ENGINE, "Table {$table} is not InnoDB");
        }
    }

    public function test_unique_constraints_enforce_client_uuid_and_van_stock_pair(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('role', 'distributor')->firstOrFail();
        $region = Region::query()->firstOrFail();
        $product = Product::query()->firstOrFail();

        $duplicateCustomerUuid = Customer::query()->firstOrFail()->client_uuid;

        $this->expectException(QueryException::class);

        Customer::query()->create([
            'client_uuid' => $duplicateCustomerUuid,
            'name' => 'بقالة مكررة',
            'region_id' => $region->id,
            'created_by' => $distributor->id,
            'device_created_at' => now(),
        ]);
    }

    public function test_van_stocks_unique_distributor_product_pair_constraint(): void
    {
        $this->seed(DatabaseSeeder::class);

        $existingVanStock = VanStock::query()->firstOrFail();

        $this->expectException(QueryException::class);

        VanStock::query()->create([
            'distributor_id' => $existingVanStock->distributor_id,
            'product_id' => $existingVanStock->product_id,
            'quantity_base_units' => 50,
            'updated_at' => now(),
        ]);
    }

    public function test_foreign_key_restrict_prevents_deleting_customer_and_product_with_financial_records(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customerWithInvoice = Customer::query()->where('name', 'بقالة الأمل')->firstOrFail();
        $productWithRecords = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();
        $openCycle = SettlementCycle::query()->where('status', 'open')->firstOrFail();
        $baseCurrency = Currency::query()->findOrFail('YER');

        $customerRestricted = false;
        try {
            $customerWithInvoice->delete();
        } catch (QueryException) {
            $customerRestricted = true;
        }
        $this->assertTrue($customerRestricted, 'Deleting a customer with invoices/ledger entries must be restricted.');
        $this->assertDatabaseHas('customers', ['id' => $customerWithInvoice->id]);

        $productRestricted = false;
        try {
            $productWithRecords->delete();
        } catch (QueryException) {
            $productRestricted = true;
        }
        $this->assertTrue($productRestricted, 'Deleting a product with stock/invoice records must be restricted.');
        $this->assertDatabaseHas('products', ['id' => $productWithRecords->id]);

        $cycleRestricted = false;
        try {
            $openCycle->delete();
        } catch (QueryException) {
            $cycleRestricted = true;
        }
        $this->assertTrue($cycleRestricted, 'Deleting a settlement cycle with financial records must be restricted.');

        $currencyRestricted = false;
        try {
            $baseCurrency->delete();
        } catch (QueryException) {
            $currencyRestricted = true;
        }
        $this->assertTrue($currencyRestricted, 'Deleting a currency referenced by invoices/payments must be restricted.');
    }

    public function test_seeder_currency_rates_rate_snapshots_and_base_unit_stock_calculations(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Verify Currencies & Multi-Currency Conversion (SAR Base)
        $yer = Currency::query()->findOrFail('YER');
        $sar = Currency::query()->findOrFail('SAR');
        $usd = Currency::query()->findOrFail('USD');

        $this->assertTrue($sar->is_base);
        $this->assertSame('1.0000', $sar->exchange_rate);
        $this->assertSame('530.0000', $yer->exchange_rate);
        $this->assertSame('3.7500', $usd->exchange_rate);
        $this->assertSame('100.00', $yer->convertToBase(53000));
        $this->assertSame('375.00', $usd->convertToBase(100));
        $this->assertGreaterThanOrEqual(1, Currency::ratesVersion());

        // Verify Regions, Users, Open Cycle, Customers, Clearance, Custody
        $this->assertSame(4, Region::query()->count());
        $this->assertDatabaseHas('users', ['name' => 'أحمد باوزير', 'role' => 'distributor']);
        $this->assertDatabaseHas('users', ['name' => 'مدير النظام', 'role' => 'admin']);
        $this->assertSame(1, SettlementCycle::query()->where('status', 'open')->count());
        $this->assertSame(6, Customer::query()->count());
        $this->assertSame('265.00', number_format((float) Customer::query()->sum('current_balance'), 2, '.', ''));
        $this->assertSame(1, ClearanceDiscount::query()->where('is_active', true)->count());
        $this->assertSame(1, Custody::query()->where('paper_invoice_number', '4821')->count());

        // Verify Base-Unit Stock Conversion Helpers on Product & VanStock
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();
        $this->assertSame(['cartons' => 8, 'packets' => 9], $ulker->splitBaseUnits(105));
        $this->assertSame('8 كرتون و 9 باكت', $ulker->formatStock(105));
        $this->assertSame('2 كرتون', $ulker->formatStock(24));
        $this->assertSame('5 باكت', $ulker->formatStock(5));
        $this->assertSame('0 كرتون', $ulker->formatStock(0));

        $ulkerVanStock = VanStock::query()->with('product')->where('product_id', $ulker->id)->firstOrFail();
        $this->assertSame(8, $ulkerVanStock->cartonsCount());
        $this->assertSame(9, $ulkerVanStock->packetsCount());
        $this->assertSame('8 كرتون و 9 باكت', $ulkerVanStock->formatStock());

        // Verify Multi-Currency Rate Snapshot Storage on Invoice, Payment & Ledger
        $distributor = User::query()->where('role', 'distributor')->firstOrFail();
        $customer = Customer::query()->where('name', 'بقالة السعادة')->firstOrFail();
        $cycle = SettlementCycle::query()->where('status', 'open')->firstOrFail();

        $usdInvoice = Invoice::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'invoice_number' => 'INV-USD-01',
            'distributor_id' => $distributor->id,
            'customer_id' => $customer->id,
            'settlement_cycle_id' => $cycle->id,
            'payment_type' => 'credit',
            'currency_code' => 'USD',
            'exchange_rate' => $usd->exchange_rate,
            'subtotal_base' => $usd->convertToBase(100),
            'discount_total_base' => '0.00',
            'grand_total_original' => '100.00',
            'grand_total_base' => $usd->convertToBase(100),
            'paid_amount_original' => '0.00',
            'paid_amount_base' => '0.00',
            'remaining_credit_base' => $usd->convertToBase(100),
            'device_created_at' => now(),
        ]);

        $ledgerEntry = CustomerLedgerEntry::query()->create([
            'customer_id' => $customer->id,
            'distributor_id' => $distributor->id,
            'settlement_cycle_id' => $cycle->id,
            'entry_type' => 'invoice',
            'reference_id' => $usdInvoice->id,
            'currency_code' => 'USD',
            'exchange_rate' => '3.7500',
            'amount_original' => '100.00',
            'debit' => '375.00',
            'credit' => '0.00',
            'balance_after' => '375.00',
            'device_created_at' => now(),
            'created_at' => now(),
        ]);

        $payment = Payment::query()->create([
            'client_uuid' => (string) Str::uuid(),
            'receipt_number' => 'RCP-USD-01',
            'distributor_id' => $distributor->id,
            'customer_id' => $customer->id,
            'settlement_cycle_id' => $cycle->id,
            'invoice_id' => $usdInvoice->id,
            'currency_code' => 'USD',
            'exchange_rate' => '3.7500',
            'amount_original' => '50.00',
            'amount_base' => '187.50',
            'device_created_at' => now(),
        ]);

        $this->assertSame('3.7500', $usdInvoice->fresh()->exchange_rate);
        $this->assertSame('375.00', $usdInvoice->fresh()->grand_total_base);
        $this->assertSame('375.00', $ledgerEntry->fresh()->debit);
        $this->assertSame('187.50', $payment->fresh()->amount_base);
    }
}
