<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VanStock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DistributorPhase4SyncApiTest extends TestCase
{
    use RefreshDatabase;

    private function fakeBase64InvoicePhoto(): string
    {
        $png = UploadedFile::fake()->image('offline-custody.png', 480, 640);

        return 'data:image/png;base64,'.base64_encode((string) file_get_contents($png->getRealPath()));
    }

    public function test_end_to_end_offline_chain_in_one_batch_resolves_uuids_deducts_custody_stock_logs_reprints_and_returns_bootstrap(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase4-e2e-sync')->plainTextToken;
        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();

        // Set Tiffany (carton = 4,000.00, small = 350.00, units_per_carton = 12) van stock to 0
        // so the offline invoice MUST rely on stock loaded by the offline custody in the same batch!
        $tiffany = Product::query()->where('sku', 'JWS-BSC-002')->firstOrFail();
        VanStock::query()
            ->where('distributor_id', $distributor->id)
            ->where('product_id', $tiffany->id)
            ->update(['quantity_base_units' => 0]);

        $batchUuid = (string) Str::uuid();
        $customerUuid = (string) Str::uuid();
        $custodyUuid = (string) Str::uuid();
        $invoiceUuid = (string) Str::uuid();
        $paymentUuid = (string) Str::uuid();

        $payload = [
            'batch_uuid' => $batchUuid,
            'include_bootstrap' => true,
            'customers' => [
                [
                    'client_uuid' => $customerUuid,
                    'name' => 'بقالة الوفاء الميدانية',
                    'phone' => '778998877',
                    'region_id' => $mukalla->id,
                    'address' => 'حي السلام، جوار جامع التقوى',
                    'device_created_at' => now()->subMinutes(25)->toIso8601String(),
                ],
            ],
            'custodies' => [
                [
                    'client_uuid' => $custodyUuid,
                    'paper_invoice_number' => 'SYNC-7001',
                    'paper_invoice_total' => 21400, // 5 * 4000 + 4 * 350 = 21,400.00 (64 base units)
                    'paper_photo_base64' => $this->fakeBase64InvoicePhoto(),
                    'device_created_at' => now()->subMinutes(20)->toIso8601String(),
                    'items' => [
                        [
                            'product_id' => $tiffany->id,
                            'cartons_qty' => 5,
                            'small_units_qty' => 4,
                        ],
                    ],
                ],
            ],
            'invoices' => [
                [
                    'client_uuid' => $invoiceUuid,
                    'customer_client_uuid' => $customerUuid,
                    'items' => [
                        [
                            // 3 * 4000 (12,000) + 2 * 350 (700) = 12,700.00 YER (38 base units)
                            'product_id' => $tiffany->id,
                            'cartons_qty' => 3,
                            'small_units_qty' => 2,
                            'apply_clearance' => false,
                        ],
                    ],
                    'paid_amount' => 0,
                    'currency_code' => 'YER',
                    'device_created_at' => now()->subMinutes(15)->toIso8601String(),
                ],
            ],
            'payments' => [
                [
                    'client_uuid' => $paymentUuid,
                    'customer_client_uuid' => $customerUuid,
                    'invoice_client_uuid' => $invoiceUuid,
                    'amount' => 10, // 10 SAR * 530.0000 = 5,300.00 YER
                    'currency_code' => 'SAR',
                    'note' => 'دفعة لاحقة بالريال السعودي أثناء عدم الاتصال',
                    'device_created_at' => now()->subMinutes(10)->toIso8601String(),
                ],
            ],
            'prints' => [
                [
                    'entity_type' => 'invoice',
                    'client_uuid' => $invoiceUuid,
                    'prints_count' => 2,
                ],
            ],
        ];

        $response = $this->withToken($token)->postJson('/api/v1/distributor/sync', $payload);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'تمت المزامنة بنجاح.')
            ->assertJsonPath('data.batch_uuid', $batchUuid)
            ->assertJsonPath('data.summary.total', 5)
            ->assertJsonPath('data.summary.synced', 5)
            ->assertJsonPath('data.summary.duplicate', 0)
            ->assertJsonPath('data.summary.failed', 0)
            ->assertJsonPath('data.results.customers.0.status', 'synced')
            ->assertJsonPath('data.results.customers.0.phone', '967778998877')
            ->assertJsonPath('data.results.customers.0.phone_local', '778998877')
            ->assertJsonPath('data.results.custodies.0.status', 'synced')
            ->assertJsonPath('data.results.custodies.0.paper_invoice_number', 'SYNC-7001')
            ->assertJsonPath('data.results.invoices.0.status', 'synced')
            ->assertJsonPath('data.results.invoices.0.grand_total_base', '12700.00')
            ->assertJsonPath('data.results.payments.0.status', 'synced')
            ->assertJsonPath('data.results.payments.0.amount_base', '5300.00')
            ->assertJsonPath('data.results.prints.0.status', 'synced')
            ->assertJsonPath('data.results.prints.0.print_count', 2)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'batch_uuid',
                    'summary' => ['total', 'synced', 'duplicate', 'failed'],
                    'results' => ['customers', 'custodies', 'invoices', 'payments', 'prints'],
                    'synced_at',
                    'bootstrap' => ['distributor', 'settlement_cycle', 'van_stocks', 'customers'],
                ],
            ]);

        // Verify final VanStock: 0 + 64 (custody) - 38 (invoice) = 26 base units
        $this->assertSame(
            26,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $tiffany->id)->value('quantity_base_units')
        );

        // Verify new customer balance: 12,700.00 - 5,300.00 = 7,400.00 YER
        $syncedCustomer = Customer::query()->where('client_uuid', $customerUuid)->firstOrFail();
        $this->assertSame('7400.00', $syncedCustomer->current_balance);

        // Verify linked invoice updated by the standalone SAR payment & printed twice
        $syncedInvoice = Invoice::query()->where('client_uuid', $invoiceUuid)->firstOrFail();
        $this->assertSame('partial', $syncedInvoice->payment_type);
        $this->assertSame('5300.00', $syncedInvoice->paid_amount_base);
        $this->assertSame('7400.00', $syncedInvoice->remaining_credit_base);
        $this->assertSame(2, (int) $syncedInvoice->print_count);
        $this->assertSame(1, (int) $syncedInvoice->reprint_count);

        // Verify invoice_reprint red-flag audit log created
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $distributor->id,
            'action' => 'invoice_reprint',
            'entity_type' => 'Invoice',
            'entity_id' => $syncedInvoice->id,
            'is_red_flag' => true,
        ]);

        // Verify sync_batches audit row recorded
        $this->assertDatabaseHas('sync_batches', [
            'batch_uuid' => $batchUuid,
            'distributor_id' => $distributor->id,
            'items_count' => 5,
            'status' => 'completed',
        ]);

        // Verify returned fresh bootstrap includes the new customer's exact balance and updated van_stock
        $bootstrapCustomers = collect($response->json('data.bootstrap.customers'));
        $bootstrapNewCustomer = $bootstrapCustomers->firstWhere('client_uuid', $customerUuid);
        $this->assertNotNull($bootstrapNewCustomer);
        $this->assertSame('7400.00', $bootstrapNewCustomer['current_balance']);

        $bootstrapVanStocks = collect($response->json('data.bootstrap.van_stocks'));
        $bootstrapTiffanyStock = $bootstrapVanStocks->firstWhere('product_id', $tiffany->id);
        $this->assertSame(26, $bootstrapTiffanyStock['quantity_base_units']);
    }

    public function test_partial_failure_isolation_commits_valid_items_and_reports_failed_item_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase4-partial-isolation')->plainTextToken;

        $amal = Customer::query()->where('name', 'بقالة الأمل')->firstOrFail(); // initial balance = 15,000.00
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();  // stock = 105, carton = 5,800.00
        $tiffany = Product::query()->where('sku', 'JWS-BSC-002')->firstOrFail(); // stock = 25 (max 2 cartons + 1 packet)

        $validInvoiceUuid = (string) Str::uuid();
        $invalidInvoiceUuid = (string) Str::uuid();
        $validPaymentUuid = (string) Str::uuid();

        $response = $this->withToken($token)->postJson('/api/v1/distributor/sync', [
            'include_bootstrap' => false,
            'invoices' => [
                [
                    'client_uuid' => $validInvoiceUuid,
                    'customer_id' => $amal->id,
                    'items' => [
                        ['product_id' => $ulker->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                    ],
                    'paid_amount' => 0,
                ],
                [
                    // Requests 10 cartons (120 base units) of Tiffany when only 25 exist -> fails in isolation!
                    'client_uuid' => $invalidInvoiceUuid,
                    'customer_id' => $amal->id,
                    'items' => [
                        ['product_id' => $tiffany->id, 'cartons_qty' => 10, 'small_units_qty' => 0],
                    ],
                    'paid_amount' => 0,
                ],
            ],
            'payments' => [
                [
                    'client_uuid' => $validPaymentUuid,
                    'customer_id' => $amal->id,
                    'amount' => 5000,
                    'currency_code' => 'YER',
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'تمت المزامنة مع وجود عمليات تتطلب المراجعة.')
            ->assertJsonPath('data.summary.total', 3)
            ->assertJsonPath('data.summary.synced', 2)
            ->assertJsonPath('data.summary.duplicate', 0)
            ->assertJsonPath('data.summary.failed', 1)
            ->assertJsonPath('data.results.invoices.0.client_uuid', $validInvoiceUuid)
            ->assertJsonPath('data.results.invoices.0.status', 'synced')
            ->assertJsonPath('data.results.invoices.1.client_uuid', $invalidInvoiceUuid)
            ->assertJsonPath('data.results.invoices.1.status', 'failed')
            ->assertJsonPath('data.results.payments.0.client_uuid', $validPaymentUuid)
            ->assertJsonPath('data.results.payments.0.status', 'synced')
            ->assertJsonMissingPath('data.bootstrap');

        $this->assertStringContainsString('ويفر تيفاني', (string) $response->json('data.results.invoices.1.message'));

        // Ulker deducted by 12 (105 -> 93); Tiffany untouched at 25
        $this->assertSame(
            93,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );
        $this->assertSame(
            25,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $tiffany->id)->value('quantity_base_units')
        );

        // Amal balance: 15,000 + 5,800 (valid invoice) - 5,000 (valid payment) = 15,800.00
        $this->assertSame('15800.00', $amal->fresh()->current_balance);
    }

    public function test_full_batch_idempotency_replay_returns_duplicate_for_all_records_with_zero_side_effects(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase4-replay')->plainTextToken;
        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();

        $custUuid = (string) Str::uuid();
        $custodyUuid = (string) Str::uuid();
        $invUuid = (string) Str::uuid();
        $payUuid = (string) Str::uuid();

        $batchPayload = [
            'batch_uuid' => (string) Str::uuid(),
            'include_bootstrap' => false,
            'customers' => [
                [
                    'client_uuid' => $custUuid,
                    'name' => 'بقالة التكرار الآمن',
                    'phone' => '771122334',
                    'region_id' => $mukalla->id,
                ],
            ],
            'custodies' => [
                [
                    'client_uuid' => $custodyUuid,
                    'paper_invoice_number' => 'REPLAY-901',
                    'paper_invoice_total' => 5800,
                    'paper_photo_base64' => $this->fakeBase64InvoicePhoto(),
                    'device_created_at' => now()->toIso8601String(),
                    'items' => [
                        ['product_id' => $ulker->id, 'cartons_qty' => 1],
                    ],
                ],
            ],
            'invoices' => [
                [
                    'client_uuid' => $invUuid,
                    'customer_client_uuid' => $custUuid,
                    'items' => [
                        ['product_id' => $ulker->id, 'cartons_qty' => 1, 'small_units_qty' => 2],
                    ],
                    'paid_amount' => 0,
                ],
            ],
            'payments' => [
                [
                    'client_uuid' => $payUuid,
                    'customer_client_uuid' => $custUuid,
                    'amount' => 2000,
                    'currency_code' => 'YER',
                ],
            ],
            'prints' => [
                [
                    'entity_type' => 'invoice',
                    'client_uuid' => $invUuid,
                    'prints_count' => 2,
                ],
            ],
        ];

        // 1. First execution -> 5 synced
        $first = $this->withToken($token)->postJson('/api/v1/distributor/sync', $batchPayload);
        $first->assertOk()
            ->assertJsonPath('data.summary.synced', 5)
            ->assertJsonPath('data.summary.duplicate', 0)
            ->assertJsonPath('data.summary.failed', 0);

        $stockAfterFirst = (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $ulker->id)->value('quantity_base_units');
        $movementsAfterFirst = StockMovement::query()->count();
        $ledgerAfterFirst = CustomerLedgerEntry::query()->count();
        $auditsAfterFirst = AuditLog::query()->count();
        $customerAfterFirst = Customer::query()->where('client_uuid', $custUuid)->firstOrFail();

        // 2. Exact same batch replayed -> 5 duplicate, zero extra side effects
        $replay = $this->withToken($token)->postJson('/api/v1/distributor/sync', $batchPayload);
        $replay->assertOk()
            ->assertJsonPath('data.summary.total', 5)
            ->assertJsonPath('data.summary.synced', 0)
            ->assertJsonPath('data.summary.duplicate', 5)
            ->assertJsonPath('data.summary.failed', 0)
            ->assertJsonPath('data.results.customers.0.status', 'duplicate')
            ->assertJsonPath('data.results.custodies.0.status', 'duplicate')
            ->assertJsonPath('data.results.invoices.0.status', 'duplicate')
            ->assertJsonPath('data.results.payments.0.status', 'duplicate')
            ->assertJsonPath('data.results.prints.0.status', 'duplicate');

        $this->assertSame(
            $stockAfterFirst,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );
        $this->assertSame($movementsAfterFirst, StockMovement::query()->count());
        $this->assertSame($ledgerAfterFirst, CustomerLedgerEntry::query()->count());
        $this->assertSame($auditsAfterFirst, AuditLog::query()->count());
        $this->assertSame($customerAfterFirst->current_balance, $customerAfterFirst->fresh()->current_balance);
    }

    public function test_closed_settlement_cycle_fails_custody_invoice_and_payment_while_allowing_customer_creation(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase4-closed-cycle')->plainTextToken;
        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();

        SettlementCycle::query()
            ->where('distributor_id', $distributor->id)
            ->update(['status' => 'closed', 'closed_at' => now()]);

        $newCustomerUuid = (string) Str::uuid();

        $response = $this->withToken($token)->postJson('/api/v1/distributor/sync', [
            'include_bootstrap' => false,
            'customers' => [
                [
                    'client_uuid' => $newCustomerUuid,
                    'name' => 'بقالة خارج أوقات الدوام',
                    'phone' => '775544332',
                    'region_id' => $mukalla->id,
                ],
            ],
            'custodies' => [
                [
                    'client_uuid' => (string) Str::uuid(),
                    'paper_invoice_number' => 'CLOSED-101',
                    'paper_invoice_total' => 5800,
                    'paper_photo_base64' => $this->fakeBase64InvoicePhoto(),
                    'device_created_at' => now()->toIso8601String(),
                    'items' => [
                        ['product_id' => $ulker->id, 'cartons_qty' => 1],
                    ],
                ],
            ],
            'invoices' => [
                [
                    'client_uuid' => (string) Str::uuid(),
                    'customer_client_uuid' => $newCustomerUuid,
                    'items' => [
                        ['product_id' => $ulker->id, 'cartons_qty' => 1],
                    ],
                ],
            ],
            'payments' => [
                [
                    'client_uuid' => (string) Str::uuid(),
                    'customer_client_uuid' => $newCustomerUuid,
                    'amount' => 1000,
                    'currency_code' => 'YER',
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.summary.total', 4)
            ->assertJsonPath('data.summary.synced', 1)
            ->assertJsonPath('data.summary.failed', 3)
            ->assertJsonPath('data.results.customers.0.status', 'synced')
            ->assertJsonPath('data.results.custodies.0.status', 'failed')
            ->assertJsonPath('data.results.custodies.0.message', 'لا توجد دورة تصفية مفتوحة للموزع حالياً.')
            ->assertJsonPath('data.results.invoices.0.status', 'failed')
            ->assertJsonPath('data.results.invoices.0.message', 'لا توجد دورة تصفية مفتوحة للموزع حالياً.')
            ->assertJsonPath('data.results.payments.0.status', 'failed')
            ->assertJsonPath('data.results.payments.0.message', 'لا توجد دورة تصفية مفتوحة للموزع حالياً.');

        $this->assertDatabaseHas('customers', ['client_uuid' => $newCustomerUuid]);
    }

    public function test_unresolved_customer_client_uuid_fails_in_isolation_without_crashing_batch(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase4-unresolved-uuid')->plainTextToken;

        $existingCustomer = Customer::query()->where('name', 'بقالة السعادة')->firstOrFail();
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();

        $orphanInvoiceUuid = (string) Str::uuid();
        $validInvoiceUuid = (string) Str::uuid();

        $response = $this->withToken($token)->postJson('/api/v1/distributor/sync', [
            'include_bootstrap' => false,
            'invoices' => [
                [
                    'client_uuid' => $orphanInvoiceUuid,
                    'customer_client_uuid' => (string) Str::uuid(), // Does not exist anywhere!
                    'items' => [
                        ['product_id' => $ulker->id, 'cartons_qty' => 1],
                    ],
                ],
                [
                    'client_uuid' => $validInvoiceUuid,
                    'customer_client_uuid' => $existingCustomer->client_uuid, // Resolves via DB fallback!
                    'items' => [
                        ['product_id' => $ulker->id, 'cartons_qty' => 1],
                    ],
                    'paid_amount' => 5800,
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('data.summary.total', 2)
            ->assertJsonPath('data.summary.synced', 1)
            ->assertJsonPath('data.summary.failed', 1)
            ->assertJsonPath('data.results.invoices.0.client_uuid', $orphanInvoiceUuid)
            ->assertJsonPath('data.results.invoices.0.status', 'failed')
            ->assertJsonPath('data.results.invoices.0.message', 'تعذر العثور على البقالة المرتبطة بهذه العملية.')
            ->assertJsonPath('data.results.invoices.1.client_uuid', $validInvoiceUuid)
            ->assertJsonPath('data.results.invoices.1.status', 'synced');
    }
}
