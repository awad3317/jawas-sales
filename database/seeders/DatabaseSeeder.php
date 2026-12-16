<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ClearanceDiscount;
use App\Models\Currency;
use App\Models\Custody;
use App\Models\CustodyItem;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\ExchangeRateLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VanStock;
use App\Services\StatementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with realistic Jawas distribution data.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $now = now();

            // 1. Regions
            $regionNames = ['المكلا', 'فوه', 'الشحر', 'الديس'];
            $regions = [];
            foreach ($regionNames as $regionName) {
                $regions[$regionName] = Region::query()->updateOrCreate(
                    ['name' => $regionName],
                    ['is_active' => true]
                );
            }

            // 2. Users (Admin + Distributor أحمد باوزير)
            $admin = User::query()->updateOrCreate(
                ['phone' => '967770000001'],
                [
                    'name' => 'مدير النظام',
                    'email' => 'admin@jawas-sales.local',
                    'password' => Hash::make('password'),
                    'role' => 'admin',
                    'region_id' => $regions['المكلا']->id,
                    'is_active' => true,
                ]
            );

            $distributor = User::query()->updateOrCreate(
                ['phone' => '967770000002'],
                [
                    'name' => 'أحمد باوزير',
                    'email' => 'ahmed@jawas-sales.local',
                    'password' => Hash::make('password'),
                    'role' => 'distributor',
                    'region_id' => $regions['المكلا']->id,
                    'device_id' => 'JAWAS-ANDROID-001',
                    'last_synced_at' => $now,
                    'is_active' => true,
                ]
            );
            $distributor->assignedRegions()->sync([
                $regions['المكلا']->id,
                $regions['فوه']->id,
            ]);

            $shihrDistributor = User::query()->updateOrCreate(
                ['phone' => '967770000003'],
                [
                    'name' => 'سعيد العمودي',
                    'email' => 'saeed@jawas-sales.local',
                    'password' => Hash::make('password'),
                    'role' => 'distributor',
                    'region_id' => $regions['الشحر']->id,
                    'device_id' => 'JAWAS-ANDROID-002',
                    'last_synced_at' => $now,
                    'is_active' => true,
                ]
            );
            $shihrDistributor->assignedRegions()->sync([
                $regions['الشحر']->id,
            ]);

            // 3. Currencies (YER base = 1.0000, SAR = 530.0000, USD = 2000.0000)
            $currenciesData = [
                [
                    'code' => 'YER',
                    'name_ar' => 'ريال يمني',
                    'symbol' => 'ر.ي',
                    'is_base' => true,
                    'exchange_rate' => '1.0000',
                    'is_active' => true,
                ],
                [
                    'code' => 'SAR',
                    'name_ar' => 'ريال سعودي',
                    'symbol' => 'ر.س',
                    'is_base' => false,
                    'exchange_rate' => '530.0000',
                    'is_active' => true,
                ],
                [
                    'code' => 'USD',
                    'name_ar' => 'دولار أمريكي',
                    'symbol' => '$',
                    'is_base' => false,
                    'exchange_rate' => '2000.0000',
                    'is_active' => true,
                ],
            ];

            foreach ($currenciesData as $currencyItem) {
                Currency::query()->updateOrCreate(
                    ['code' => $currencyItem['code']],
                    array_merge($currencyItem, [
                        'updated_by' => $admin->id,
                        'updated_at' => $now,
                    ])
                );
            }

            if (ExchangeRateLog::query()->count() === 0) {
                ExchangeRateLog::query()->create([
                    'currency_code' => 'SAR',
                    'old_rate' => '525.0000',
                    'new_rate' => '530.0000',
                    'changed_by' => $admin->id,
                    'created_at' => $now,
                ]);

                ExchangeRateLog::query()->create([
                    'currency_code' => 'USD',
                    'old_rate' => '1990.0000',
                    'new_rate' => '2000.0000',
                    'changed_by' => $admin->id,
                    'created_at' => $now,
                ]);
            }

            // 4. Open Settlement Cycle for أحمد باوزير
            $cycle = SettlementCycle::query()->firstOrCreate(
                [
                    'distributor_id' => $distributor->id,
                    'status' => 'open',
                ],
                [
                    'opened_at' => $now->copy()->subDays(4),
                    'expected_cash' => '85000.00',
                    'received_cash' => '0.00',
                    'cash_variance' => '0.00',
                    'notes' => 'دورة تحصيل وتوزيع نشطة — خط المكلا وفوه والشحر',
                ]
            );

            // 5. Categories & Products
            $categoriesData = [
                'بسكويت' => 1,
                'شوكولاتة' => 2,
                'عصائر' => 3,
            ];

            $categories = [];
            foreach ($categoriesData as $catName => $sortOrder) {
                $categories[$catName] = Category::query()->updateOrCreate(
                    ['name' => $catName],
                    ['sort_order' => $sortOrder, 'is_active' => true]
                );
            }

            $productsSpec = [
                'ulker' => [
                    'category_id' => $categories['بسكويت']->id,
                    'sku' => 'JWS-BSC-001',
                    'name' => 'بسكويت أولكر',
                    'small_unit_name' => 'باكت',
                    'large_unit_name' => 'كرتون',
                    'units_per_carton' => 12,
                    'small_unit_price' => '500.00',
                    'carton_price' => '5800.00',
                    'currency_code' => 'YER',
                    'stock_base_units' => 105, // 8 cartons + 9 packets
                ],
                'rani' => [
                    'category_id' => $categories['عصائر']->id,
                    'sku' => 'JWS-JUC-001',
                    'name' => 'عصير راني حبيبات',
                    'small_unit_name' => 'باكت',
                    'large_unit_name' => 'كرتون',
                    'units_per_carton' => 12,
                    'small_unit_price' => '400.00',
                    'carton_price' => '4200.00',
                    'currency_code' => 'YER',
                    'stock_base_units' => 134, // 11 cartons + 2 packets
                ],
                'galaxy' => [
                    'category_id' => $categories['شوكولاتة']->id,
                    'sku' => 'JWS-CHC-001',
                    'name' => 'شوكولاتة جالكسي ميني',
                    'small_unit_name' => 'باكت',
                    'large_unit_name' => 'كرتون',
                    'units_per_carton' => 12,
                    'small_unit_price' => '550.00',
                    'carton_price' => '6000.00',
                    'currency_code' => 'YER',
                    'stock_base_units' => 64, // 5 cartons + 4 packets
                ],
                'tiffany' => [
                    'category_id' => $categories['بسكويت']->id,
                    'sku' => 'JWS-BSC-002',
                    'name' => 'ويفر تيفاني',
                    'small_unit_name' => 'باكت',
                    'large_unit_name' => 'كرتون',
                    'units_per_carton' => 12,
                    'small_unit_price' => '350.00',
                    'carton_price' => '4000.00',
                    'currency_code' => 'YER',
                    'stock_base_units' => 25, // 2 cartons + 1 packet
                ],
            ];

            $products = [];
            foreach ($productsSpec as $key => $spec) {
                $stockUnits = $spec['stock_base_units'];
                unset($spec['stock_base_units']);

                $product = Product::query()->updateOrCreate(
                    ['sku' => $spec['sku']],
                    array_merge($spec, ['is_active' => true])
                );

                $products[$key] = $product;

                VanStock::query()->updateOrCreate(
                    [
                        'distributor_id' => $distributor->id,
                        'product_id' => $product->id,
                    ],
                    [
                        'quantity_base_units' => $stockUnits,
                        'updated_at' => $now,
                    ]
                );
            }

            // 6. Active Clearance Discount on بسكويت أولكر (3,500 YER, max 12 base units = 1 carton)
            ClearanceDiscount::query()->firstOrCreate(
                [
                    'product_id' => $products['ulker']->id,
                    'distributor_id' => $distributor->id,
                    'is_active' => true,
                ],
                [
                    'clearance_carton_price' => '3500.00',
                    'max_base_units' => 12,
                    'used_base_units' => 0,
                    'starts_at' => $now->copy()->subDay(),
                    'ends_at' => $now->copy()->addDays(14),
                    'created_by' => $admin->id,
                ]
            );

            // 7. Sample Custody (#4821 — 58,000 YER)
            $custodyUuid = '11111111-1111-4111-8111-111111111101';
            if (! Custody::query()->where('client_uuid', $custodyUuid)->exists()) {
                $custody = Custody::query()->create([
                    'client_uuid' => $custodyUuid,
                    'distributor_id' => $distributor->id,
                    'settlement_cycle_id' => $cycle->id,
                    'currency_code' => 'YER',
                    'paper_invoice_number' => '4821',
                    'paper_invoice_total' => '58000.00',
                    'calculated_total' => '58000.00',
                    'is_matched' => true,
                    'paper_photo_path' => 'custodies/2026/12/invoice-4821.jpg',
                    'is_locked' => true,
                    'device_created_at' => $now->copy()->subDays(3),
                    'synced_at' => $now->copy()->subDays(3),
                ]);

                $custodyLines = [
                    ['product' => $products['ulker'], 'cartons' => 5, 'price' => '5800.00', 'total' => '29000.00'],
                    ['product' => $products['rani'], 'cartons' => 5, 'price' => '4200.00', 'total' => '21000.00'],
                    ['product' => $products['tiffany'], 'cartons' => 2, 'price' => '4000.00', 'total' => '8000.00'],
                ];

                foreach ($custodyLines as $line) {
                    $baseUnits = $line['product']->toBaseUnits($line['cartons']);

                    CustodyItem::query()->create([
                        'custody_id' => $custody->id,
                        'product_id' => $line['product']->id,
                        'cartons_qty' => $line['cartons'],
                        'small_units_qty' => 0,
                        'base_units_qty' => $baseUnits,
                        'carton_price_snapshot' => $line['price'],
                        'small_unit_price_snapshot' => $line['product']->small_unit_price,
                        'line_total' => $line['total'],
                    ]);

                    StockMovement::query()->create([
                        'distributor_id' => $distributor->id,
                        'product_id' => $line['product']->id,
                        'settlement_cycle_id' => $cycle->id,
                        'movement_type' => 'custody_in',
                        'reference_type' => 'custody',
                        'reference_id' => $custody->id,
                        'quantity_change' => $baseUnits,
                        'balance_after' => $baseUnits,
                        'device_created_at' => $now->copy()->subDays(3),
                        'created_at' => $now->copy()->subDays(3),
                    ]);
                }
            }

            // 8. Sample 6 Grocery Store Customers matching PWA screens
            $customersSpec = [
                [
                    'client_uuid' => '22222222-2222-4222-8222-222222222201',
                    'name' => 'بقالة الأمل',
                    'phone' => '967771234567',
                    'region' => 'المكلا',
                    'address' => 'شارع الستين، بجانب مسجد الشهداء',
                    'credit_limit' => '100000.00',
                    'current_balance' => '15000.00',
                    'days_ago' => 0,
                ],
                [
                    'client_uuid' => '22222222-2222-4222-8222-222222222202',
                    'name' => 'سوبر ماركت النور',
                    'phone' => '967772345678',
                    'region' => 'فوه',
                    'address' => 'حي المساكن، مقابل مكتب البريد',
                    'credit_limit' => '150000.00',
                    'current_balance' => '42500.00',
                    'days_ago' => 0,
                ],
                [
                    'client_uuid' => '22222222-2222-4222-8222-222222222203',
                    'name' => 'بقالة السعادة',
                    'phone' => '967773456789',
                    'region' => 'الشحر',
                    'address' => 'السوق العام، بجوار فرزة الشحر',
                    'credit_limit' => '80000.00',
                    'current_balance' => '0.00',
                    'days_ago' => 1,
                ],
                [
                    'client_uuid' => '22222222-2222-4222-8222-222222222204',
                    'name' => 'تموينات البركة',
                    'phone' => '967774567890',
                    'region' => 'المكلا',
                    'address' => 'الديس، خلف مدرسة الملاحي',
                    'credit_limit' => '120000.00',
                    'current_balance' => '28000.00',
                    'days_ago' => 2,
                ],
                [
                    'client_uuid' => '22222222-2222-4222-8222-222222222205',
                    'name' => 'بقالة الخير',
                    'phone' => '967775678901',
                    'region' => 'فوه',
                    'address' => 'إنشاءات فوه، الخط البحري',
                    'credit_limit' => '80000.00',
                    'current_balance' => '0.00',
                    'days_ago' => 3,
                ],
                [
                    'client_uuid' => '22222222-2222-4222-8222-222222222206',
                    'name' => 'بقالة الريان',
                    'phone' => '967776789012',
                    'region' => 'المكلا',
                    'address' => 'روكب، الشارع الرئيسي',
                    'credit_limit' => '150000.00',
                    'current_balance' => '54500.00',
                    'days_ago' => 4,
                ],
            ];

            $seededCustomers = [];
            foreach ($customersSpec as $item) {
                $txTime = $now->copy()->subDays($item['days_ago']);

                $seededCustomers[$item['name']] = Customer::query()->updateOrCreate(
                    ['client_uuid' => $item['client_uuid']],
                    [
                        'name' => $item['name'],
                        'phone' => $item['phone'],
                        'region_id' => $regions[$item['region']]->id,
                        'address' => $item['address'],
                        'created_by' => $distributor->id,
                        'credit_limit' => $item['credit_limit'],
                        'current_balance' => $item['current_balance'],
                        'last_transaction_at' => $txTime,
                        'is_active' => true,
                        'device_created_at' => $now->copy()->subDays(5),
                        'synced_at' => $now->copy()->subDays(5),
                    ]
                );
            }

            // 9. Sample Invoice (#104), Payment (#52), and Ledger Entries for بقالة الأمل
            $invoiceUuid = '33333333-3333-4333-8333-333333333301';
            if (! Invoice::query()->where('client_uuid', $invoiceUuid)->exists()) {
                $amal = $seededCustomers['بقالة الأمل'];

                CustomerLedgerEntry::query()->create([
                    'customer_id' => $amal->id,
                    'distributor_id' => $distributor->id,
                    'settlement_cycle_id' => $cycle->id,
                    'entry_type' => 'opening_balance',
                    'reference_id' => null,
                    'currency_code' => 'YER',
                    'exchange_rate' => '1.0000',
                    'amount_original' => '5000.00',
                    'debit' => '5000.00',
                    'credit' => '0.00',
                    'balance_after' => '5000.00',
                    'note' => 'رصيد افتتاحي',
                    'device_created_at' => $now->copy()->subDays(5),
                    'created_at' => $now->copy()->subDays(5),
                ]);

                $invoice = Invoice::query()->create([
                    'client_uuid' => $invoiceUuid,
                    'invoice_number' => 'INV-104',
                    'distributor_id' => $distributor->id,
                    'customer_id' => $amal->id,
                    'settlement_cycle_id' => $cycle->id,
                    'payment_type' => 'partial',
                    'currency_code' => 'YER',
                    'exchange_rate' => '1.0000',
                    'subtotal_base' => '15000.00',
                    'discount_total_base' => '0.00',
                    'grand_total_original' => '15000.00',
                    'grand_total_base' => '15000.00',
                    'paid_amount_original' => '5000.00',
                    'paid_amount_base' => '5000.00',
                    'remaining_credit_base' => '10000.00',
                    'reprint_count' => 0,
                    'device_created_at' => $now,
                    'synced_at' => $now,
                ]);

                InvoiceItem::query()->create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $products['ulker']->id,
                    'unit_type' => 'carton',
                    'quantity' => 2,
                    'cartons_qty' => 2,
                    'small_units_qty' => 0,
                    'base_units_deducted' => 24,
                    'unit_price_snapshot' => '5800.00',
                    'carton_price_snapshot' => '5800.00',
                    'small_unit_price_snapshot' => '500.00',
                    'is_clearance' => false,
                    'discount_amount_base' => '0.00',
                    'line_total_base' => '11600.00',
                ]);

                InvoiceItem::query()->create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $products['rani']->id,
                    'unit_type' => 'small',
                    'quantity' => 8,
                    'cartons_qty' => 0,
                    'small_units_qty' => 8,
                    'base_units_deducted' => 8,
                    'unit_price_snapshot' => '425.00',
                    'carton_price_snapshot' => '4200.00',
                    'small_unit_price_snapshot' => '425.00',
                    'is_clearance' => false,
                    'discount_amount_base' => '0.00',
                    'line_total_base' => '3400.00',
                ]);

                $payment = Payment::query()->create([
                    'client_uuid' => (string) Str::uuid(),
                    'receipt_number' => 'RCP-52',
                    'distributor_id' => $distributor->id,
                    'customer_id' => $amal->id,
                    'settlement_cycle_id' => $cycle->id,
                    'invoice_id' => $invoice->id,
                    'currency_code' => 'YER',
                    'exchange_rate' => '1.0000',
                    'amount_original' => '5000.00',
                    'amount_base' => '5000.00',
                    'note' => 'دفعة مقدمة على الفاتورة #104',
                    'device_created_at' => $now,
                    'synced_at' => $now,
                ]);

                CustomerLedgerEntry::query()->create([
                    'customer_id' => $amal->id,
                    'distributor_id' => $distributor->id,
                    'settlement_cycle_id' => $cycle->id,
                    'entry_type' => 'invoice',
                    'reference_id' => $invoice->id,
                    'currency_code' => 'YER',
                    'exchange_rate' => '1.0000',
                    'amount_original' => '15000.00',
                    'debit' => '15000.00',
                    'credit' => '0.00',
                    'balance_after' => '20000.00',
                    'note' => 'فاتورة بيع #104',
                    'device_created_at' => $now,
                    'created_at' => $now,
                ]);

                CustomerLedgerEntry::query()->create([
                    'customer_id' => $amal->id,
                    'distributor_id' => $distributor->id,
                    'settlement_cycle_id' => $cycle->id,
                    'entry_type' => 'payment',
                    'reference_id' => $payment->id,
                    'currency_code' => 'YER',
                    'exchange_rate' => '1.0000',
                    'amount_original' => '5000.00',
                    'debit' => '0.00',
                    'credit' => '5000.00',
                    'balance_after' => '15000.00',
                    'note' => 'دفعة نقدية سند #52',
                    'device_created_at' => $now,
                    'created_at' => $now,
                ]);
            }

            // 10. Place seeded YER sample balances cleanly into their YER accounts and link sample ledger/invoice/payment rows
            foreach ($seededCustomers as $seededCustomer) {
                $seededCustomer->ensureDefaultAccounts();
                $yerAcc = $seededCustomer->accountFor('YER');
                $sarAcc = $seededCustomer->accountFor('SAR');

                if ($yerAcc !== null && $sarAcc !== null) {
                    $yerAcc->update([
                        'opening_balance' => '0.00',
                        'current_balance' => $seededCustomer->current_balance,
                    ]);
                    $sarAcc->update([
                        'opening_balance' => '0.00',
                        'current_balance' => '0.00',
                    ]);

                    Invoice::query()
                        ->where('customer_id', $seededCustomer->id)
                        ->whereNull('customer_account_id')
                        ->where('currency_code', 'YER')
                        ->update(['customer_account_id' => $yerAcc->id]);

                    Payment::query()
                        ->where('customer_id', $seededCustomer->id)
                        ->whereNull('customer_account_id')
                        ->update([
                            'customer_account_id' => $yerAcc->id,
                            'paid_currency_code' => 'YER',
                            'paid_amount' => DB::raw('amount_original'),
                            'account_amount' => DB::raw('amount_base'),
                        ]);

                    CustomerLedgerEntry::query()
                        ->where('customer_id', $seededCustomer->id)
                        ->whereNull('customer_account_id')
                        ->where('currency_code', 'YER')
                        ->update(['customer_account_id' => $yerAcc->id]);
                }

                StatementService::reconcileCustomerOpeningBalance($seededCustomer, $distributor->id);
            }
        });
    }
}
