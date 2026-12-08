<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ClearanceDiscount;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\VanStock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class DistributorPhase3ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_mixed_unit_cash_invoice_calculates_server_totals_deducts_van_stock_and_posts_balanced_ledger(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase3-cash-invoice')->plainTextToken;

        // بقالة السعادة starts with current_balance = 0.00
        $customer = Customer::query()->where('name', 'بقالة السعادة')->firstOrFail();
        $this->assertSame('0.00', $customer->current_balance);

        // بسكويت أولكر: carton_price = 5800.00, small_unit_price = 500.00, units_per_carton = 12, initial van stock = 105
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();
        $cycle = SettlementCycle::query()->where('distributor_id', $distributor->id)->where('status', 'open')->firstOrFail();
        $initialExpectedCash = (float) $cycle->expected_cash;

        // 2 cartons (2 * 5800 = 11,600) + 3 small units (3 * 500 = 1,500) = 13,100.00 YER, 27 base units
        $clientUuid = (string) Str::uuid();

        $response = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => $clientUuid,
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $ulker->id,
                    'cartons_qty' => 2,
                    'small_units_qty' => 3,
                    'apply_clearance' => false,
                ],
            ],
            'paid_amount' => 13100,
            'currency_code' => 'YER',
            'device_created_at' => now()->toIso8601String(),
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.client_uuid', $clientUuid)
            ->assertJsonPath('data.payment_type', 'cash')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.subtotal_base', '13100.00')
            ->assertJsonPath('data.discount_total_base', '0.00')
            ->assertJsonPath('data.grand_total_base', '13100.00')
            ->assertJsonPath('data.paid_amount_base', '13100.00')
            ->assertJsonPath('data.remaining_credit_base', '0.00')
            ->assertJsonPath('data.remaining_amount', '0.00')
            ->assertJsonPath('data.items.0.unit_type', 'mixed')
            ->assertJsonPath('data.items.0.cartons_qty', 2)
            ->assertJsonPath('data.items.0.small_units_qty', 3)
            ->assertJsonPath('data.items.0.base_units_qty', 27)
            ->assertJsonPath('data.items.0.line_total', '13100.00')
            ->assertJsonCount(1, 'data.payments');

        $invoiceId = (int) $response->json('data.id');
        $paymentId = (int) $response->json('data.payments.0.id');

        // Van stock: 105 - 27 = 78 base units
        $this->assertSame(
            78,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );

        // Negative StockMovement linked to settlement_cycle_id and invoice
        $this->assertDatabaseHas('stock_movements', [
            'distributor_id' => $distributor->id,
            'product_id' => $ulker->id,
            'settlement_cycle_id' => $cycle->id,
            'movement_type' => 'sale_out',
            'reference_type' => 'invoice',
            'reference_id' => $invoiceId,
            'quantity_change' => -27,
            'balance_after' => 78,
        ]);

        // Customer Ledger: Debit 13,100.00 (balance_after 13,100.00) + Credit 13,100.00 (balance_after 0.00)
        $this->assertDatabaseHas('customer_ledger_entries', [
            'customer_id' => $customer->id,
            'entry_type' => 'invoice',
            'reference_id' => $invoiceId,
            'debit' => '13100.00',
            'credit' => '0.00',
            'balance_after' => '13100.00',
        ]);
        $this->assertDatabaseHas('customer_ledger_entries', [
            'customer_id' => $customer->id,
            'entry_type' => 'payment',
            'reference_id' => $paymentId,
            'debit' => '0.00',
            'credit' => '13100.00',
            'balance_after' => '0.00',
        ]);

        // Net customer balance remains 0.00; cycle expected_cash incremented by 13,100.00
        $this->assertSame('0.00', $customer->fresh()->current_balance);
        $this->assertSame(
            number_format($initialExpectedCash + 13100.00, 2, '.', ''),
            $cycle->fresh()->expected_cash
        );
    }

    public function test_partial_payment_and_full_credit_invoices_update_customer_balance_and_reject_overpayment(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase3-credit-partial')->plainTextToken;

        // بقالة الخير starts with 0.00 balance
        $customer = Customer::query()->where('name', 'بقالة الخير')->firstOrFail();
        // عصير راني: carton = 4200.00, small = 400.00, units_per_carton = 12, stock = 134
        $rani = Product::query()->where('sku', 'JWS-JUC-001')->firstOrFail();

        // 1. Partial invoice: 2 cartons (8,400) + 2 small (800) = 9,200.00; paid 3,200.00 -> remaining 6,000.00
        $partialResponse = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $rani->id, 'cartons_qty' => 2, 'small_units_qty' => 2],
            ],
            'paid_amount' => 3200,
            'currency_code' => 'YER',
        ]);

        $partialResponse->assertStatus(201)
            ->assertJsonPath('data.payment_type', 'partial')
            ->assertJsonPath('data.payment_status', 'partial')
            ->assertJsonPath('data.grand_total_base', '9200.00')
            ->assertJsonPath('data.paid_amount_base', '3200.00')
            ->assertJsonPath('data.remaining_credit_base', '6000.00')
            ->assertJsonPath('data.remaining_amount', '6000.00');

        $this->assertSame('6000.00', $customer->fresh()->current_balance);

        // 2. Full credit invoice: 1 carton = 4,200.00; paid 0 -> remaining 4,200.00, customer balance = 10,200.00
        $creditResponse = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $rani->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
            ],
            'paid_amount' => 0,
        ]);

        $creditResponse->assertStatus(201)
            ->assertJsonPath('data.payment_type', 'credit')
            ->assertJsonPath('data.payment_status', 'credit')
            ->assertJsonPath('data.grand_total_base', '4200.00')
            ->assertJsonPath('data.paid_amount_base', '0.00')
            ->assertJsonPath('data.remaining_credit_base', '4200.00')
            ->assertJsonCount(0, 'data.payments');

        $this->assertSame('10200.00', $customer->fresh()->current_balance);

        // 3. Overpayment at invoice creation is rejected with 422
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $rani->id, 'cartons_qty' => 1],
            ],
            'paid_amount' => 5000,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertSame('10200.00', $customer->fresh()->current_balance);
    }

    public function test_clearance_discount_applies_strictly_to_cartons_and_rejects_missing_or_small_only_clearance(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase3-clearance')->plainTextToken;
        $customer = Customer::query()->where('name', 'بقالة السعادة')->firstOrFail();

        // Ulker has active seeded clearance: clearance_carton_price = 3,500.00 (standard 5,800.00), small_unit_price = 500.00
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();
        $rani = Product::query()->where('sku', 'JWS-JUC-001')->firstOrFail(); // NO clearance discount

        // Increase clearance max_base_units to 36 (3 cartons) so we can test 2 cartons + 3 small units
        $discount = ClearanceDiscount::query()->where('product_id', $ulker->id)->firstOrFail();
        $discount->update(['max_base_units' => 36, 'used_base_units' => 0]);

        // 1. Valid mixed-unit clearance: 2 cartons @ 3,500 (7,000) + 3 small units @ 500 (1,500) = 8,500.00
        // Standard subtotal = (2 * 5,800) + (3 * 500) = 13,100.00; Discount = 2 * (5,800 - 3,500) = 4,600.00
        $res = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $ulker->id,
                    'cartons_qty' => 2,
                    'small_units_qty' => 3,
                    'apply_clearance' => true,
                ],
            ],
            'paid_amount' => 8500,
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.subtotal_base', '13100.00')
            ->assertJsonPath('data.discount_total_base', '4600.00')
            ->assertJsonPath('data.grand_total_base', '8500.00')
            ->assertJsonPath('data.items.0.carton_price_snapshot', '3500.00')
            ->assertJsonPath('data.items.0.small_unit_price_snapshot', '500.00')
            ->assertJsonPath('data.items.0.clearance_discount_applied', true)
            ->assertJsonPath('data.items.0.discount_amount', '4600.00')
            ->assertJsonPath('data.items.0.line_total', '8500.00');

        // Only carton base units (2 * 12 = 24) consume clearance quota, NOT small units
        $this->assertSame(24, (int) $discount->fresh()->used_base_units);

        // 2. Rejects apply_clearance: true when product has NO active clearance discount (422)
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $rani->id,
                    'cartons_qty' => 1,
                    'small_units_qty' => 0,
                    'apply_clearance' => true,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'لا يوجد عرض تصفية نشط لهذا الصنف.');

        // 3. Rejects apply_clearance: true when cartons_qty == 0 (small units only)
        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                [
                    'product_id' => $ulker->id,
                    'cartons_qty' => 0,
                    'small_units_qty' => 4,
                    'apply_clearance' => true,
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_insufficient_van_stock_rejects_with_422_and_rolls_back_all_writes(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase3-stock-rollback')->plainTextToken;
        $customer = Customer::query()->where('name', 'بقالة السعادة')->firstOrFail();

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();   // stock = 105
        $tiffany = Product::query()->where('sku', 'JWS-BSC-002')->firstOrFail(); // stock = 25 (2 cartons + 1 packet)

        $invoicesBefore = Invoice::query()->count();
        $movementsBefore = StockMovement::query()->count();
        $ledgerBefore = CustomerLedgerEntry::query()->count();

        // Line 1 (Ulker 1 carton = 12 <= 105) succeeds, Line 2 (Tiffany 3 cartons = 36 > 25) fails -> entire tx rolls back!
        $res = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 1, 'small_units_qty' => 0],
                ['product_id' => $tiffany->id, 'cartons_qty' => 3, 'small_units_qty' => 0],
            ],
        ]);

        $res->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertStringContainsString('ويفر تيفاني', (string) $res->json('message'));

        // Verify zero partial writes across all tables
        $this->assertSame($invoicesBefore, Invoice::query()->count());
        $this->assertSame($movementsBefore, StockMovement::query()->count());
        $this->assertSame($ledgerBefore, CustomerLedgerEntry::query()->count());
        $this->assertSame(
            105,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );
        $this->assertSame(
            25,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $tiffany->id)->value('quantity_base_units')
        );
        $this->assertSame('0.00', $customer->fresh()->current_balance);
    }

    public function test_invoice_idempotency_returns_200_without_double_deducting_stock_or_double_posting_ledger(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase3-idempotency')->plainTextToken;
        $customer = Customer::query()->where('name', 'بقالة السعادة')->firstOrFail();
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();

        $clientUuid = (string) Str::uuid();
        $payload = [
            'client_uuid' => $clientUuid,
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 1, 'small_units_qty' => 2],
            ],
            'paid_amount' => 2000,
        ];

        $first = $this->withToken($token)->postJson('/api/v1/distributor/invoices', $payload);
        $first->assertStatus(201);

        $invoiceId = (int) $first->json('data.id');
        $stockAfterFirst = (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $ulker->id)->value('quantity_base_units');
        $ledgerCountAfterFirst = CustomerLedgerEntry::query()->where('customer_id', $customer->id)->count();
        $paymentsCountAfterFirst = Payment::query()->where('customer_id', $customer->id)->count();
        $balanceAfterFirst = $customer->fresh()->current_balance;

        // Replay with same client_uuid -> HTTP 200 OK, zero extra side effects
        $replay = $this->withToken($token)->postJson('/api/v1/distributor/invoices', $payload);
        $replay->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $invoiceId)
            ->assertJsonPath('data.client_uuid', $clientUuid);

        $this->assertSame(
            $stockAfterFirst,
            (int) VanStock::query()->where('distributor_id', $distributor->id)->where('product_id', $ulker->id)->value('quantity_base_units')
        );
        $this->assertSame($ledgerCountAfterFirst, CustomerLedgerEntry::query()->where('customer_id', $customer->id)->count());
        $this->assertSame($paymentsCountAfterFirst, Payment::query()->where('customer_id', $customer->id)->count());
        $this->assertSame($balanceAfterFirst, $customer->fresh()->current_balance);

        // Verify GET /invoices and GET /invoices/{invoice}
        $this->withToken($token)
            ->getJson('/api/v1/distributor/invoices/'.$invoiceId)
            ->assertOk()
            ->assertJsonPath('data.id', $invoiceId);

        $this->withToken($token)
            ->getJson('/api/v1/distributor/invoices?customer_id='.$customer->id)
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_invoice_and_payment_reprint_auditing_logs_only_when_print_count_exceeds_one(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase3-reprint')->plainTextToken;

        $otherRegion = Region::query()->firstOrFail();
        $otherDistributor = User::factory()->create([
            'role' => 'distributor',
            'region_id' => $otherRegion->id,
            'is_active' => true,
        ]);
        $otherToken = $otherDistributor->createToken('other-dist')->plainTextToken;

        $invoice = Invoice::query()->where('distributor_id', $distributor->id)->firstOrFail();
        $payment = Payment::query()->where('distributor_id', $distributor->id)->firstOrFail();

        // 1. First invoice print -> print_count = 1, NO audit log
        $this->withToken($token)
            ->postJson("/api/v1/distributor/invoices/{$invoice->id}/print")
            ->assertOk()
            ->assertJsonPath('data.print_count', 1)
            ->assertJsonPath('data.reprint_count', 0);

        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'invoice_reprint',
            'entity_id' => $invoice->id,
        ]);

        // 2. Second invoice print -> print_count = 2, creates red-flag audit_logs entry
        $this->withToken($token)
            ->postJson("/api/v1/distributor/invoices/{$invoice->id}/print")
            ->assertOk()
            ->assertJsonPath('data.print_count', 2)
            ->assertJsonPath('data.reprint_count', 1);

        $invoiceAudit = AuditLog::query()
            ->where('action', 'invoice_reprint')
            ->where('entity_id', $invoice->id)
            ->first();

        $this->assertNotNull($invoiceAudit);
        $this->assertTrue($invoiceAudit->is_red_flag);
        $this->assertSame($invoice->invoice_number, $invoiceAudit->new_values['invoice_number']);
        $this->assertSame(2, $invoiceAudit->new_values['print_count']);
        $this->assertSame($distributor->id, $invoiceAudit->new_values['distributor_id']);

        // 3. First payment print -> print_count = 1, NO audit log
        $this->withToken($token)
            ->postJson("/api/v1/distributor/payments/{$payment->id}/print")
            ->assertOk()
            ->assertJsonPath('data.print_count', 1);

        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'payment_reprint',
            'entity_id' => $payment->id,
        ]);

        // 4. Second payment print -> print_count = 2, creates red-flag audit_logs entry
        $this->withToken($token)
            ->postJson("/api/v1/distributor/payments/{$payment->id}/print")
            ->assertOk()
            ->assertJsonPath('data.print_count', 2);

        $paymentAudit = AuditLog::query()
            ->where('action', 'payment_reprint')
            ->where('entity_id', $payment->id)
            ->first();

        $this->assertNotNull($paymentAudit);
        $this->assertTrue($paymentAudit->is_red_flag);
        $this->assertSame($payment->receipt_number, $paymentAudit->new_values['receipt_number']);
        $this->assertSame(2, $paymentAudit->new_values['print_count']);

        // 5. Cross-distributor ownership guard (403)
        Auth::forgetGuards();

        $this->withToken($otherToken)
            ->postJson("/api/v1/distributor/invoices/{$invoice->id}/print")
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->withToken($otherToken)
            ->getJson("/api/v1/distributor/invoices/{$invoice->id}")
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->withToken($otherToken)
            ->postJson("/api/v1/distributor/payments/{$payment->id}/print")
            ->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_multi_currency_standalone_payments_convert_with_server_rates_handle_idempotency_and_log_rate_mismatch(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase3-payments')->plainTextToken;

        // بقالة الريان starts with current_balance = 54,500.00 YER
        // Seeded rates: SAR = 530.0000 YER, USD = 2000.0000 YER
        $customer = Customer::query()->where('name', 'بقالة الريان')->firstOrFail();
        $this->assertSame('54500.00', $customer->current_balance);

        // 1. SAR Payment (50 SAR * 530.0000 = 26,500.00 YER) with outdated client_exchange_rate (520.0000)
        $sarPaymentUuid = (string) Str::uuid();
        $sarResponse = $this->withToken($token)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => $sarPaymentUuid,
            'customer_id' => $customer->id,
            'amount' => 50,
            'currency_code' => 'SAR',
            'client_exchange_rate' => 520,
            'note' => 'تحصيل بالريال السعودي',
        ]);

        $sarResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.currency_code', 'SAR')
            ->assertJsonPath('data.exchange_rate', '530.0000')
            ->assertJsonPath('data.amount_original', '50.00')
            ->assertJsonPath('data.amount_base', '26500.00')
            ->assertJsonPath('data.base_amount', '26500.00');

        $sarPaymentId = (int) $sarResponse->json('data.id');

        // Balance reduced from 54,500.00 by authoritative server 26,500.00 -> 28,000.00
        $this->assertSame('28000.00', $customer->fresh()->current_balance);

        // AuditLog recorded for exchange_rate_mismatch
        $rateAudit = AuditLog::query()
            ->where('action', 'exchange_rate_mismatch')
            ->where('entity_type', 'Payment')
            ->where('entity_id', $sarPaymentId)
            ->first();
        $this->assertNotNull($rateAudit);
        $this->assertTrue($rateAudit->is_red_flag);
        $this->assertSame('520.0000', $rateAudit->old_values['client_exchange_rate']);
        $this->assertSame('530.0000', $rateAudit->new_values['server_exchange_rate']);

        // 2. Idempotent replay of SAR payment returns 200 OK without double-deducting balance
        $this->withToken($token)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => $sarPaymentUuid,
            'customer_id' => $customer->id,
            'amount' => 50,
            'currency_code' => 'SAR',
        ])->assertOk()
            ->assertJsonPath('data.id', $sarPaymentId);

        $this->assertSame('28000.00', $customer->fresh()->current_balance);

        // 3. USD Payment (10 USD * 2000.0000 = 20,000.00 YER) -> balance 28,000.00 - 20,000.00 = 8,000.00
        $usdResponse = $this->withToken($token)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'amount' => 10,
            'currency_code' => 'USD',
            'notes' => 'تحصيل بالدولار',
        ]);

        $usdResponse->assertStatus(201)
            ->assertJsonPath('data.currency_code', 'USD')
            ->assertJsonPath('data.exchange_rate', '2000.0000')
            ->assertJsonPath('data.amount_base', '20000.00');

        $this->assertSame('8000.00', $customer->fresh()->current_balance);

        // 4. GET /payments lists customer payments
        $this->withToken($token)
            ->getJson('/api/v1/distributor/payments?customer_id='.$customer->id)
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_closed_settlement_cycle_blocks_invoices_and_payments_with_422(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase3-closed-cycle')->plainTextToken;
        $customer = Customer::query()->where('name', 'بقالة الأمل')->firstOrFail();
        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail();

        SettlementCycle::query()
            ->where('distributor_id', $distributor->id)
            ->update(['status' => 'closed', 'closed_at' => now()]);

        $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $ulker->id, 'cartons_qty' => 1],
            ],
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'لا توجد دورة تصفية مفتوحة للموزع حالياً.');

        $this->withToken($token)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'amount' => 5000,
            'currency_code' => 'YER',
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'لا توجد دورة تصفية مفتوحة للموزع حالياً.');
    }

    public function test_customer_statement_returns_chronological_debit_credit_and_exact_running_balances(): void
    {
        $this->seed(DatabaseSeeder::class);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $token = $distributor->createToken('phase3-statement')->plainTextToken;

        // Create a fresh customer with 0.00 balance so we trace every chronological entry from 0.00
        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();
        $customer = Customer::factory()->create([
            'client_uuid' => (string) Str::uuid(),
            'name' => 'بقالة الكشف الدقيق',
            'phone' => '967779123456',
            'region_id' => $mukalla->id,
            'address' => 'شارع الأربعين، بجانب البريد',
            'created_by' => $distributor->id,
            'current_balance' => '0.00',
            'is_active' => true,
        ]);

        $ulker = Product::query()->where('sku', 'JWS-BSC-001')->firstOrFail(); // carton = 5,800, small = 500
        $rani = Product::query()->where('sku', 'JWS-JUC-001')->firstOrFail();  // carton = 4,200, small = 400

        // Tx 1: Credit Invoice for 1 carton Ulker (5,800.00) -> Debit 5,800.00, Balance = 5,800.00
        $inv1 = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [['product_id' => $ulker->id, 'cartons_qty' => 1]],
            'paid_amount' => 0,
        ])->assertStatus(201);
        $inv1Number = $inv1->json('data.invoice_number');

        // Tx 2: Partial Invoice for 1 carton Rani (4,200.00) with 1,200.00 immediate cash
        // -> Entry 2 (Debit 4,200.00, Balance = 10,000.00)
        // -> Entry 3 (Credit 1,200.00, Balance = 8,800.00)
        $inv2 = $this->withToken($token)->postJson('/api/v1/distributor/invoices', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'items' => [['product_id' => $rani->id, 'cartons_qty' => 1]],
            'paid_amount' => 1200,
        ])->assertStatus(201);
        $inv2Number = $inv2->json('data.invoice_number');
        $inv2ReceiptNumber = $inv2->json('data.payments.0.receipt_number');

        // Tx 3: Standalone Payment of 3,800.00 YER -> Entry 4 (Credit 3,800.00, Balance = 5,000.00)
        $pay3 = $this->withToken($token)->postJson('/api/v1/distributor/payments', [
            'client_uuid' => (string) Str::uuid(),
            'customer_id' => $customer->id,
            'amount' => 3800,
            'currency_code' => 'YER',
        ])->assertStatus(201);
        $pay3ReceiptNumber = $pay3->json('data.receipt_number');

        $statementRes = $this->withToken($token)
            ->getJson("/api/v1/distributor/customers/{$customer->id}/statement");

        $statementRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.customer.id', $customer->id)
            ->assertJsonPath('data.customer.phone_local', '779123456')
            ->assertJsonPath('data.customer.address', 'شارع الأربعين، بجانب البريد')
            ->assertJsonPath('data.customer.region', 'المكلا')
            ->assertJsonPath('data.customer.current_balance', '5000.00')
            ->assertJsonPath('data.summary.total_debit', '10000.00')
            ->assertJsonPath('data.summary.total_credit', '5000.00')
            ->assertJsonPath('data.summary.current_balance', '5000.00')
            ->assertJsonCount(4, 'data.entries')
            // Entry 1
            ->assertJsonPath('data.entries.0.type_label', 'فاتورة بيع')
            ->assertJsonPath('data.entries.0.reference_number', $inv1Number)
            ->assertJsonPath('data.entries.0.debit', '5800.00')
            ->assertJsonPath('data.entries.0.credit', '0.00')
            ->assertJsonPath('data.entries.0.running_balance', '5800.00')
            // Entry 2
            ->assertJsonPath('data.entries.1.type_label', 'فاتورة بيع')
            ->assertJsonPath('data.entries.1.reference_number', $inv2Number)
            ->assertJsonPath('data.entries.1.debit', '4200.00')
            ->assertJsonPath('data.entries.1.credit', '0.00')
            ->assertJsonPath('data.entries.1.running_balance', '10000.00')
            // Entry 3
            ->assertJsonPath('data.entries.2.type_label', 'سند قبض')
            ->assertJsonPath('data.entries.2.reference_number', $inv2ReceiptNumber)
            ->assertJsonPath('data.entries.2.debit', '0.00')
            ->assertJsonPath('data.entries.2.credit', '1200.00')
            ->assertJsonPath('data.entries.2.running_balance', '8800.00')
            // Entry 4
            ->assertJsonPath('data.entries.3.type_label', 'سند قبض')
            ->assertJsonPath('data.entries.3.reference_number', $pay3ReceiptNumber)
            ->assertJsonPath('data.entries.3.debit', '0.00')
            ->assertJsonPath('data.entries.3.credit', '3800.00')
            ->assertJsonPath('data.entries.3.running_balance', '5000.00');

        // Type filter on statement (only payments)
        $this->withToken($token)
            ->getJson("/api/v1/distributor/customers/{$customer->id}/statement?type=payment")
            ->assertOk()
            ->assertJsonCount(2, 'data.entries')
            ->assertJsonPath('data.summary.total_credit', '5000.00');
    }
}
