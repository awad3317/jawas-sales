<?php

namespace Tests\Feature;

use App\Models\AdminSyncLog;
use App\Models\AuditLog;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Region;
use App\Models\SettlementCycle;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminPhase3ApiAndPwaTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $this->seed(DatabaseSeeder::class);

        /** @var User $admin */
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        Sanctum::actingAs($admin);

        return $admin;
    }

    public function test_admin_bootstrap_returns_customers_recent_payments_audit_logs_and_blocks_distributor(): void
    {
        $this->seed(DatabaseSeeder::class);

        /** @var User $distributor */
        $distributor = User::query()->where('role', 'distributor')->firstOrFail();
        Sanctum::actingAs($distributor);

        /** @var Customer $customer */
        $customer = Customer::query()->firstOrFail();

        $this->getJson('/api/v1/admin/customers')
            ->assertStatus(403)
            ->assertJsonPath('success', false);
        $this->postJson("/api/v1/admin/customers/{$customer->id}/office-payment", ['amount' => 100, 'currency_code' => 'YER'])
            ->assertStatus(403)
            ->assertJsonPath('success', false);
        $this->getJson('/api/v1/admin/invoices')
            ->assertStatus(403)
            ->assertJsonPath('success', false);
        $this->getJson('/api/v1/admin/payments')
            ->assertStatus(403)
            ->assertJsonPath('success', false);
        $this->getJson('/api/v1/admin/audit-logs')
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        /** @var User $admin */
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        Sanctum::actingAs($admin);

        $res = $this->getJson('/api/v1/admin/bootstrap')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'customers' => [
                        '*' => [
                            'id',
                            'client_uuid',
                            'name',
                            'phone_local',
                            'region_id',
                            'region_name',
                            'current_balance',
                            'balance_status',
                            'is_active',
                            'invoices_count',
                            'payments_count',
                        ],
                    ],
                    'recent_invoices',
                    'recent_payments',
                    'audit_logs',
                    'recent_activity',
                ],
            ]);

        $this->assertNotEmpty($res->json('data.customers'));
    }

    public function test_admin_customer_crud_opening_balance_reconciliation_toggle_and_statement(): void
    {
        $this->actingAsAdmin();

        /** @var Region $region */
        $region = Region::query()->firstOrFail();
        /** @var Region $otherRegion */
        $otherRegion = Region::query()->whereKeyNot($region->id)->firstOrFail();

        $clientUuid = (string) Str::uuid();
        $payload = [
            'client_uuid' => $clientUuid,
            'name' => 'سوبرماركت الندى التجريبي',
            'phone' => '771112233',
            'region_id' => $region->id,
            'address' => 'شارع السلام',
            'opening_balance' => 15000,
            'is_active' => true,
        ];

        $createRes = $this->postJson('/api/v1/admin/customers', $payload)
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'سوبرماركت الندى التجريبي')
            ->assertJsonPath('data.phone', '967771112233')
            ->assertJsonPath('data.phone_local', '771112233')
            ->assertJsonPath('data.current_balance', '15000.00')
            ->assertJsonPath('data.balance_status', 'debt');

        $customerId = (int) $createRes->json('data.id');

        // Idempotent replay with same client_uuid returns 200 without duplicating
        $this->postJson('/api/v1/admin/customers', $payload)
            ->assertOk()
            ->assertJsonPath('data.id', $customerId);

        $this->assertDatabaseHas('customer_ledger_entries', [
            'customer_id' => $customerId,
            'entry_type' => 'opening_balance',
            'debit' => '15000.00',
            'balance_after' => '15000.00',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'customer_created',
            'entity_type' => 'Customer',
            'entity_id' => $customerId,
        ]);

        // Statement returns exact totals and opening entry
        $this->getJson("/api/v1/admin/customers/{$customerId}/statement")
            ->assertOk()
            ->assertJsonPath('data.summary.total_debit', '15000.00')
            ->assertJsonPath('data.summary.total_credit', '0.00')
            ->assertJsonPath('data.summary.current_balance', '15000.00')
            ->assertJsonPath('data.entries.0.entry_type', 'opening_balance');

        // Update customer profile & region
        $this->putJson("/api/v1/admin/customers/{$customerId}", [
            'name' => 'سوبرماركت الندى المحدّث',
            'phone' => '779998877',
            'region_id' => $otherRegion->id,
            'address' => 'الحي التجاري',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'سوبرماركت الندى المحدّث')
            ->assertJsonPath('data.region_id', $otherRegion->id)
            ->assertJsonPath('data.phone_local', '779998877');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'customer_updated',
            'entity_id' => $customerId,
        ]);

        // Toggle disables store, yet Admin can still view its statement
        $this->patchJson("/api/v1/admin/customers/{$customerId}/toggle")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->getJson("/api/v1/admin/customers/{$customerId}/statement")
            ->assertOk()
            ->assertJsonPath('data.summary.current_balance', '15000.00');

        // Filter endpoint respects region_id + balance_status + search
        $this->getJson("/api/v1/admin/customers?region_id={$otherRegion->id}&balance_status=debt&search=الندى")
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $customerId);
    }

    public function test_admin_direct_office_payment_updates_ledger_without_affecting_distributor_cycles(): void
    {
        $this->actingAsAdmin();

        /** @var SettlementCycle $openCycle */
        $openCycle = SettlementCycle::query()->where('status', 'open')->firstOrFail();
        $initialCycleExpectedCash = round((float) $openCycle->expected_cash, 2);

        /** @var Region $region */
        $region = Region::query()->firstOrFail();
        $custRes = $this->postJson('/api/v1/admin/customers', [
            'name' => 'بقالة الأمانة للتسديد المباشر',
            'region_id' => $region->id,
            'opening_balance' => 100000,
        ])->assertStatus(201);
        $customerId = (int) $custRes->json('data.id');

        /** @var Currency $sar */
        $sar = Currency::query()->where('code', 'SAR')->firstOrFail();
        $sarRate = (float) $sar->exchange_rate;
        $expectedSarBase = round(100 * $sarRate, 2);
        $expectedAfterFirst = round(100000 - $expectedSarBase, 2);

        // Pay 100 SAR directly at admin office
        $payRes = $this->postJson("/api/v1/admin/customers/{$customerId}/office-payment", [
            'amount' => 100,
            'currency_code' => 'SAR',
            'notes' => 'سداد نقدي في المقر الرئيسي',
        ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.payment.is_office_payment', true)
            ->assertJsonPath('data.payment.distributor_id', null)
            ->assertJsonPath('data.payment.settlement_cycle_id', null)
            ->assertJsonPath('data.payment.distributor_name', 'الإدارة (مباشر)')
            ->assertJsonPath('data.payment.currency_code', 'SAR')
            ->assertJsonPath('data.customer.current_balance', number_format($expectedAfterFirst, 2, '.', ''))
            ->assertJsonPath('data.customer.balance_status', 'debt');

        $receiptNumber = (string) $payRes->json('data.payment.receipt_number');
        $this->assertStringStartsWith('OFF-', $receiptNumber);

        /** @var Payment $savedPayment */
        $savedPayment = Payment::query()->where('receipt_number', $receiptNumber)->firstOrFail();
        $this->assertNull($savedPayment->distributor_id);
        $this->assertNull($savedPayment->settlement_cycle_id);
        $this->assertStringContainsString('تسديد مباشر في الإدارة', (string) $savedPayment->note);

        // Ledger entry & audit log verification
        $this->assertDatabaseHas('customer_ledger_entries', [
            'customer_id' => $customerId,
            'distributor_id' => null,
            'settlement_cycle_id' => null,
            'entry_type' => 'payment',
            'reference_id' => $savedPayment->id,
            'credit' => number_format($expectedSarBase, 2, '.', ''),
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'office_payment_recorded',
            'entity_type' => 'Payment',
            'entity_id' => $savedPayment->id,
        ]);

        // Distributor cycle expected cash & cycle detail remain untouched
        $openCycle->refresh();
        $this->assertEqualsWithDelta($initialCycleExpectedCash, (float) $openCycle->expected_cash, 0.01);

        $cycleDetail = $this->getJson("/api/v1/admin/cycles/{$openCycle->id}")
            ->assertOk()
            ->json('data');
        $cyclePaymentIds = array_column($cycleDetail['payments'] ?? [], 'id');
        $this->assertNotContains($savedPayment->id, $cyclePaymentIds);

        // Second office payment exceeding remaining debt shifts balance to 'credit' (له) without negative UI state
        $overpayAmount = $expectedAfterFirst + 4000;
        $this->postJson("/api/v1/admin/customers/{$customerId}/office-payment", [
            'amount' => $overpayAmount,
            'currency_code' => 'YER',
            'notes' => 'دفعة مقدمة على الحساب',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.customer.current_balance', '-4000.00')
            ->assertJsonPath('data.customer.balance_status', 'credit');

        $creditRes = $this->getJson('/api/v1/admin/customers?balance_status=credit')
            ->assertOk();
        $creditItems = $creditRes->json('data.items');
        $this->assertNotEmpty($creditItems);
        $this->assertContains($customerId, array_column($creditItems, 'id'));
        foreach ($creditItems as $item) {
            $this->assertSame('credit', $item['balance_status']);
        }

        $this->getJson('/api/v1/admin/customers?balance_status=credit&search=الأمانة')
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $customerId)
            ->assertJsonPath('data.items.0.balance_status', 'credit');
    }

    public function test_admin_invoices_and_payments_archive_filters_and_detail_endpoints(): void
    {
        $this->actingAsAdmin();

        /** @var Customer $customer */
        $customer = Customer::query()->firstOrFail();

        // Create an office payment for filter differentiation
        $officeRes = $this->postJson("/api/v1/admin/customers/{$customer->id}/office-payment", [
            'amount' => 5000,
            'currency_code' => 'YER',
            'notes' => 'دفعة اختبار الأرشيف',
        ])->assertStatus(201);
        $officePaymentId = (int) $officeRes->json('data.payment.id');

        /** @var Invoice $invoice */
        $invoice = Invoice::query()->firstOrFail();
        $invoice->update(['print_count' => 3]);

        // Filter reprinted invoices only
        $invListRes = $this->getJson('/api/v1/admin/invoices?reprinted_only=1')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'items',
                    'summary' => ['count', 'total_sales_yer', 'total_paid_yer', 'total_credit_yer'],
                    'pagination' => ['current_page', 'per_page', 'total', 'last_page'],
                ],
            ]);
        $invIds = array_column($invListRes->json('data.items'), 'id');
        $this->assertContains($invoice->id, $invIds);

        // Invoice detail endpoint includes line items
        $this->getJson("/api/v1/admin/invoices/{$invoice->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $invoice->id)
            ->assertJsonPath('data.print_count', 3);

        // Payments archive with distributor_id=office returns only office payments
        $payListRes = $this->getJson('/api/v1/admin/payments?distributor_id=office')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'items',
                    'summary' => ['count', 'total_amount_yer', 'by_currency'],
                    'pagination',
                ],
            ]);
        $officeItems = $payListRes->json('data.items');
        $this->assertNotEmpty($officeItems);
        foreach ($officeItems as $row) {
            $this->assertTrue((bool) $row['is_office_payment']);
        }

        // Payment detail endpoint
        $this->getJson("/api/v1/admin/payments/{$officePaymentId}")
            ->assertOk()
            ->assertJsonPath('data.id', $officePaymentId)
            ->assertJsonPath('data.is_office_payment', true)
            ->assertJsonPath('data.distributor_name', 'الإدارة (مباشر)');
    }

    public function test_admin_audit_logs_center_filters_severity_action_and_search(): void
    {
        $admin = $this->actingAsAdmin();
        $now = now('Asia/Aden');

        AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'custody_mismatch',
            'entity_type' => 'Custody',
            'entity_id' => 901,
            'new_values' => ['summary' => 'عجز خطير في جرد العهدة رقم 901'],
            'is_red_flag' => true,
            'created_at' => $now,
        ]);

        AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'invoice_reprint',
            'entity_type' => 'Invoice',
            'entity_id' => 902,
            'new_values' => ['summary' => 'إعادة طباعة متكررة للفاتورة TEST-902'],
            'is_red_flag' => false,
            'created_at' => $now,
        ]);

        AuditLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'customer_created',
            'entity_type' => 'Customer',
            'entity_id' => 903,
            'new_values' => ['summary' => 'إضافة بقالة روتينية نظامية'],
            'is_red_flag' => false,
            'created_at' => $now,
        ]);

        $this->getJson('/api/v1/admin/audit-logs?severity=danger&search=901')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.action', 'custody_mismatch')
            ->assertJsonPath('data.items.0.severity', 'danger')
            ->assertJsonPath('data.items.0.severity_label', 'حرج');

        $this->getJson('/api/v1/admin/audit-logs?severity=warning&action=invoice_reprint')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.severity', 'warning')
            ->assertJsonPath('data.items.0.severity_label', 'تحذير');

        $normalRes = $this->getJson('/api/v1/admin/audit-logs?severity=normal&search=روتينية')
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.severity', 'normal');

        $this->assertNotEmpty($normalRes->json('data.action_types'));
    }

    public function test_admin_sync_batch3_customer_offline_mutations_and_rejects_office_payment(): void
    {
        $this->actingAsAdmin();

        $regionUuid = (string) Str::uuid();
        $customerUuid = (string) Str::uuid();
        $updateUuid = (string) Str::uuid();
        $toggleUuid = (string) Str::uuid();

        $batchPayload = [
            'include_bootstrap' => true,
            'operations' => [
                [
                    'client_uuid' => $regionUuid,
                    'action_type' => 'region.create',
                    'payload' => ['name' => 'منطقة أوفلاين جديدة', 'is_active' => true],
                ],
                [
                    'client_uuid' => $customerUuid,
                    'action_type' => 'customer.create',
                    'payload' => [
                        'name' => 'بقالة أوفلاين مترابطة',
                        'phone' => '772223344',
                        'region_client_uuid' => $regionUuid,
                        'address' => 'الحي الجنوبي',
                        'opening_balance' => 7500,
                        'is_active' => true,
                    ],
                ],
                [
                    'client_uuid' => $updateUuid,
                    'action_type' => 'customer.update',
                    'payload' => [
                        'customer_client_uuid' => $customerUuid,
                        'name' => 'بقالة أوفلاين معدلة',
                        'phone' => '773334455',
                    ],
                ],
                [
                    'client_uuid' => $toggleUuid,
                    'action_type' => 'customer.toggle',
                    'payload' => [
                        'customer_client_uuid' => $customerUuid,
                    ],
                ],
            ],
        ];

        $this->postJson('/api/v1/admin/sync', $batchPayload)
            ->assertOk()
            ->assertJsonPath('data.summary.synced', 4)
            ->assertJsonPath('data.summary.failed', 0);

        /** @var Region $createdRegion */
        $createdRegion = Region::query()->where('name', 'منطقة أوفلاين جديدة')->firstOrFail();
        /** @var Customer $createdCustomer */
        $createdCustomer = Customer::query()->where('client_uuid', $customerUuid)->firstOrFail();

        $this->assertSame($createdRegion->id, $createdCustomer->region_id);
        $this->assertSame('بقالة أوفلاين معدلة', $createdCustomer->name);
        $this->assertSame('967773334455', $createdCustomer->phone);
        $this->assertFalse((bool) $createdCustomer->is_active);
        $this->assertSame('7500.00', (string) $createdCustomer->current_balance);
        $this->assertTrue(
            CustomerLedgerEntry::query()
                ->where('customer_id', $createdCustomer->id)
                ->where('entry_type', 'opening_balance')
                ->where('debit', '7500.00')
                ->exists()
        );

        // Idempotent replay -> 4 duplicates
        $this->postJson('/api/v1/admin/sync', $batchPayload)
            ->assertOk()
            ->assertJsonPath('data.summary.synced', 0)
            ->assertJsonPath('data.summary.duplicate', 4)
            ->assertJsonPath('data.summary.failed', 0);

        // Direct office payment MUST be blocked inside offline /sync
        $this->postJson('/api/v1/admin/sync', [
            'include_bootstrap' => false,
            'operations' => [
                [
                    'client_uuid' => (string) Str::uuid(),
                    'action_type' => 'customer.office_payment',
                    'payload' => [
                        'customer_id' => $createdCustomer->id,
                        'amount' => 1000,
                        'currency_code' => 'YER',
                    ],
                ],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.summary.failed', 1)
            ->assertJsonPath('data.results.0.status', 'failed');

        $this->assertGreaterThanOrEqual(4, AdminSyncLog::query()->count());
    }

    public function test_admin_batch3_pwa_shell_removes_coming_soon_renders_all_modules_and_sw_v7(): void
    {
        $this->get('/admin')
            ->assertOk()
            ->assertSee('assets/css/admin-overrides.css?v=25', false)
            ->assertSee('js/jawas-admin-app.js?v=25', false)
            ->assertDontSee('قريباً', false)
            ->assertDontSee('الدفعة القادمة', false)
            ->assertSee('فواتير المبيعات وسندات القبض', false)
            ->assertSee('البقالات والمديونيات', false)
            ->assertSee('سجل التدقيق والتنبيهات', false)
            ->assertSee('تسديد مباشر في الإدارة', false)
            ->assertSee('كشف الحساب الكامل (منذ التسجيل)', false)
            ->assertSee('طباعة كشف الحساب', false)
            ->assertSee('تصدير Excel CSV', false)
            ->assertSee('المعاد طباعتها فقط', false)
            ->assertSee('jawas-admin-print-root', false)
            ->assertSee('selectTab', false)
            ->assertSee('switchCycleFilter', false)
            ->assertSee('customerCurrencyBadges', false)
            ->assertSee('openCustomerAccountModal', false)
            ->assertSee('statementVisibleAccountTabs', false)
            ->assertSee('officePaymentCanFullSettleInYer', false)
            ->assertSee('fillAllCloseCycleCashBoxes', false);

        $adminAppJs = (string) file_get_contents(public_path('js/jawas-admin-app.js'));
        $this->assertStringContainsString('refreshOnNavigation', $adminAppJs);
        $this->assertStringContainsString('visibilitychange', $adminAppJs);
        $this->assertStringContainsString('delivered_cash_boxes', $adminAppJs);

        $swRes = $this->get('/admin/sw.js')->assertOk();
        $this->assertStringContainsString('jawas-admin-pwa-v25', (string) $swRes->getContent());

        $offlineJs = (string) file_get_contents(public_path('js/jawas-admin-offline.js'));
        $this->assertStringContainsString('customers', $offlineJs);
        $this->assertStringContainsString('recent_payments', $offlineJs);
        $this->assertStringContainsString('audit_logs', $offlineJs);

        $apiJs = (string) file_get_contents(public_path('js/jawas-admin-api.js'));
        $this->assertStringContainsString('exportCsv', $apiJs);
        $this->assertStringContainsString('\uFEFF', $apiJs);
    }
}
