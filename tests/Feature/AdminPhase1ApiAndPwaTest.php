<?php

namespace Tests\Feature;

use App\Models\AdminSyncLog;
use App\Models\AuditLog;
use App\Models\Region;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPhase1ApiAndPwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_auth_and_role_middleware_enforce_strict_isolation_with_api_response_class(): void
    {
        $this->seed(DatabaseSeeder::class);

        // 1. Admin login by email works & issues Bearer token
        $emailRes = $this->postJson('/api/v1/admin/auth/login', [
            'email' => 'admin@jawas-sales.local',
            'password' => 'password',
            'device_name' => 'laptop-chrome',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.admin.role', 'admin');

        $adminToken = (string) $emailRes->json('data.token');
        $this->assertNotSame('', $adminToken);

        // 2. Admin login by 9-digit Yemeni phone also succeeds concurrently (no device lock on admins)
        $this->postJson('/api/v1/admin/auth/login', [
            'phone' => '770000001',
            'password' => 'password',
            'device_name' => 'mobile-pwa',
        ])->assertOk()
            ->assertJsonPath('success', true);

        // 3. Authenticated /auth/me returns profile, and /auth/logout revokes only that token
        $this->withToken($adminToken)
            ->getJson('/api/v1/admin/auth/me')
            ->assertOk()
            ->assertJsonPath('data.admin.email', 'admin@jawas-sales.local');

        $this->withToken($adminToken)
            ->postJson('/api/v1/admin/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        Auth::forgetGuards();
        $this->withToken($adminToken)
            ->getJson('/api/v1/admin/bootstrap')
            ->assertStatus(401)
            ->assertJsonPath('success', false);

        // 4. Distributor trying to login into Admin API or hit Admin endpoints receives 403
        $this->postJson('/api/v1/admin/auth/login', [
            'phone' => '967770000002',
            'password' => 'password',
        ])->assertStatus(403)
            ->assertJsonPath('success', false);

        $distributor = User::query()->where('phone', '967770000002')->firstOrFail();
        $distToken = $distributor->createToken('dist-attempt')->plainTextToken;

        Auth::forgetGuards();
        $this->withToken($distToken)
            ->getJson('/api/v1/admin/bootstrap')
            ->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_admin_bootstrap_returns_kpis_regions_distributors_and_recent_activity(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $token = $admin->createToken('admin-bootstrap')->plainTextToken;

        $response = $this->withToken($token)
            ->getJson('/api/v1/admin/bootstrap')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'admin' => ['id', 'name', 'phone', 'email', 'role'],
                    'synced_at',
                    'kpis' => [
                        'today_sales_yer',
                        'today_collections_yer',
                        'total_customer_debt_yer',
                        'open_cycles_count',
                        'active_distributors_count',
                        'total_distributors_count',
                        'active_regions_count',
                        'total_regions_count',
                        'total_customers_count',
                        'active_products_count',
                        'unreviewed_alerts_count',
                        'recent_audit_logs_count',
                    ],
                    'regions' => [
                        '*' => ['id', 'name', 'is_active', 'customers_count', 'distributors_count'],
                    ],
                    'distributors' => [
                        '*' => [
                            'id',
                            'name',
                            'phone',
                            'phone_local',
                            'is_active',
                            'has_device_lock',
                            'assigned_region_ids',
                            'assigned_regions',
                            'customers_count',
                            'active_cycle',
                        ],
                    ],
                    'recent_activity',
                ],
            ]);

        $distributors = collect($response->json('data.distributors'));
        $ahmed = $distributors->firstWhere('phone', '967770000002');
        $this->assertNotNull($ahmed);
        $this->assertTrue($ahmed['has_device_lock']);
        $this->assertNotEmpty($ahmed['assigned_regions']);
    }

    public function test_admin_regions_crud_toggle_and_client_uuid_idempotency(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $token = $admin->createToken('admin-regions')->plainTextToken;

        $clientUuid = (string) Str::uuid();

        $createRes = $this->withToken($token)->postJson('/api/v1/admin/regions', [
            'client_uuid' => $clientUuid,
            'name' => 'غيل باوزير',
            'is_active' => true,
        ])->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'غيل باوزير');

        $regionId = (int) $createRes->json('data.id');

        // Idempotency replay returns 200 with exact same region id
        $this->withToken($token)->postJson('/api/v1/admin/regions', [
            'client_uuid' => $clientUuid,
            'name' => 'غيل باوزير',
        ])->assertOk()
            ->assertJsonPath('data.id', $regionId);

        $this->assertSame(1, Region::query()->where('name', 'غيل باوزير')->count());

        // Update region name
        $this->withToken($token)->putJson("/api/v1/admin/regions/{$regionId}", [
            'name' => 'غيل باوزير المركز',
            'is_active' => true,
        ])->assertOk()
            ->assertJsonPath('data.name', 'غيل باوزير المركز');

        // Toggle region active flag
        $this->withToken($token)->patchJson("/api/v1/admin/regions/{$regionId}/toggle")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('regions', [
            'id' => $regionId,
            'name' => 'غيل باوزير المركز',
            'is_active' => 0,
        ]);

        $this->assertTrue(AuditLog::query()->where('action', 'region_created')->where('entity_id', $regionId)->exists());
    }

    public function test_admin_distributors_crud_route_assignment_toggle_and_device_reset(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $adminToken = $admin->createToken('admin-dist')->plainTextToken;

        $mukalla = Region::query()->where('name', 'المكلا')->firstOrFail();
        $fuwah = Region::query()->where('name', 'فوه')->firstOrFail();
        $shihr = Region::query()->where('name', 'الشحر')->firstOrFail();

        // 1. Create distributor with 9-digit local phone + assigned regions
        $createRes = $this->withToken($adminToken)->postJson('/api/v1/admin/distributors', [
            'client_uuid' => (string) Str::uuid(),
            'name' => 'سالمين باعشن',
            'phone' => '778889900',
            'password' => 'secret123',
            'region_ids' => [$shihr->id],
        ])->assertStatus(201)
            ->assertJsonPath('data.phone', '967778889900')
            ->assertJsonPath('data.phone_local', '778889900');

        $newDistId = (int) $createRes->json('data.id');

        // 2. Sync routes via PUT /distributors/{id}/regions and verify Distributor Bootstrap updates immediately
        $this->withToken($adminToken)->putJson("/api/v1/admin/distributors/{$newDistId}/regions", [
            'region_ids' => [$mukalla->id, $fuwah->id],
        ])->assertOk();

        $newDist = User::query()->findOrFail($newDistId);
        $distToken = $newDist->createToken('JAWAS-NEW-PHONE', ['distributor'])->plainTextToken;
        $newDist->update(['device_id' => 'JAWAS-NEW-PHONE']);

        Auth::forgetGuards();
        $bootRes = $this->withToken($distToken)
            ->getJson('/api/v1/distributor/bootstrap')
            ->assertOk();

        $assignedIds = collect($bootRes->json('data.regions'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$mukalla->id, $fuwah->id], $assignedIds);

        // 3. Reset device clears device_id, revokes all Sanctum tokens, and logs AuditLog
        Auth::forgetGuards();
        $this->withToken($adminToken)
            ->postJson("/api/v1/admin/distributors/{$newDistId}/reset-device")
            ->assertOk()
            ->assertJsonPath('data.has_device_lock', false);

        $newDist->refresh();
        $this->assertNull($newDist->device_id);
        $this->assertSame(0, $newDist->tokens()->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'distributor_device_reset',
            'entity_type' => 'User',
            'entity_id' => $newDistId,
        ]);

        // 4. Toggle distributor inactive revokes active tokens immediately
        $freshDistToken = $newDist->createToken('relogin-phone', ['distributor'])->plainTextToken;
        Auth::forgetGuards();
        $this->withToken($adminToken)
            ->patchJson("/api/v1/admin/distributors/{$newDistId}/toggle")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertSame(0, $newDist->tokens()->count());

        Auth::forgetGuards();
        $this->withToken($freshDistToken)
            ->getJson('/api/v1/distributor/bootstrap')
            ->assertStatus(401);
    }

    public function test_admin_offline_batch_sync_creates_chained_region_and_distributor_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $token = $admin->createToken('admin-sync')->plainTextToken;

        $ahmed = User::query()->where('phone', '967770000002')->firstOrFail();

        $regionUuid = (string) Str::uuid();
        $distUuid = (string) Str::uuid();
        $resetUuid = (string) Str::uuid();

        $batchPayload = [
            'include_bootstrap' => true,
            'operations' => [
                [
                    'client_uuid' => $regionUuid,
                    'action_type' => 'region.create',
                    'payload' => [
                        'name' => 'بروم ميفع',
                        'is_active' => true,
                    ],
                ],
                [
                    'client_uuid' => $distUuid,
                    'action_type' => 'distributor.create',
                    'payload' => [
                        'name' => 'موزع بروم الأوفلاين',
                        'phone' => '775551122',
                        'password' => 'pass1234',
                        'region_ids' => [],
                        'region_client_uuid' => $regionUuid,
                    ],
                ],
                [
                    'client_uuid' => $resetUuid,
                    'action_type' => 'distributor.reset_device',
                    'payload' => [
                        'distributor_id' => $ahmed->id,
                    ],
                ],
            ],
        ];

        $syncRes = $this->withToken($token)
            ->postJson('/api/v1/admin/sync', $batchPayload)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.synced', 3)
            ->assertJsonPath('data.summary.duplicate', 0)
            ->assertJsonPath('data.summary.failed', 0)
            ->assertJsonStructure(['data' => ['summary', 'results', 'synced_at', 'bootstrap']]);

        $newRegion = Region::query()->where('name', 'بروم ميفع')->first();
        $newDist = User::query()->where('phone', '967775551122')->first();
        $this->assertNotNull($newRegion);
        $this->assertNotNull($newDist);
        $this->assertEquals([$newRegion->id], $newDist->assignedRegionIds());
        $this->assertNull($ahmed->fresh()->device_id);
        $this->assertSame(3, AdminSyncLog::query()->count());

        // Exact replay must mark all 3 as duplicate with zero double execution
        $this->withToken($token)
            ->postJson('/api/v1/admin/sync', $batchPayload)
            ->assertOk()
            ->assertJsonPath('data.summary.synced', 0)
            ->assertJsonPath('data.summary.duplicate', 3)
            ->assertJsonPath('data.summary.failed', 0);

        $this->assertSame(1, Region::query()->where('name', 'بروم ميفع')->count());
        $this->assertSame(1, User::query()->where('phone', '967775551122')->count());
        $this->assertNotNull($syncRes->json('data.bootstrap'));
    }

    public function test_admin_pwa_shell_manifest_sw_icons_and_cache_isolation(): void
    {
        $this->assertDirectoryDoesNotExist(public_path('admin'));
        $this->assertFileExists(public_path('assets/css/distributor.css'));
        $this->assertFileExists(public_path('assets/css/admin.css'));
        $this->assertFileExists(public_path('assets/css/admin-overrides.css'));
        $this->assertFileExists(public_path('js/jawas-admin-api.js'));
        $this->assertFileExists(public_path('js/jawas-admin-offline.js'));

        // 1. /admin HTML shell (TailAdmin executive layout + sticky top header controls)
        $this->get('/admin')
            ->assertOk()
            ->assertSee('/admin/manifest.json', false)
            ->assertSee('/admin/sw.js', false)
            ->assertSee('jawas-admin-offline.js', false)
            ->assertSee('jawas-admin-api.js', false)
            ->assertSee('assets/css/admin.css', false)
            ->assertSee('assets/css/admin-overrides.css?v=2', false)
            ->assertSee('assets/js/alpine.min.js', false)
            ->assertSee('ta-top-loader', false)
            ->assertSee('ta-sidebar', false)
            ->assertSee('notificationsOpen', false)
            ->assertSee('bellAlertCount', false)
            ->assertSee('التنبيهات وسجل التدقيق', false)
            ->assertSee('toggleDarkMode()', false)
            ->assertSee('تبديل المظهر', false)
            ->assertSee('profileMenuOpen', false)
            ->assertSee('مدير النظام', false)
            ->assertSee('submitLogout()', false)
            ->assertSee('تسجيل الخروج', false)
            ->assertDontSee('@vite', false);

        $overrideCss = (string) file_get_contents(public_path('assets/css/admin-overrides.css'));
        $this->assertStringContainsString('--ta-body-bg: #F1F5F9', $overrideCss);
        $this->assertStringContainsString('--ta-surface: #FFFFFF', $overrideCss);
        $this->assertStringContainsString('--ta-body-bg: #1A222C', $overrideCss);
        $this->assertStringContainsString('--ta-surface: #24303F', $overrideCss);
        $this->assertStringContainsString('.ta-sidebar', $overrideCss);
        $this->assertStringContainsString('.ta-nav-active', $overrideCss);
        $this->assertStringContainsString('tabular-nums', $overrideCss);

        // 2. /admin/manifest.json + valid icon PNGs on disk
        $manifestRes = $this->get('/admin/manifest.json')->assertOk();
        $manifest = $manifestRes->json();
        $this->assertSame('/admin', $manifest['id'] ?? null);
        $this->assertSame('جواس الإدارة', $manifest['name'] ?? null);
        $this->assertSame('/admin', $manifest['start_url'] ?? null);
        $this->assertSame('/admin/', $manifest['scope'] ?? null);
        $this->assertSame('rtl', $manifest['dir'] ?? null);

        foreach ($manifest['icons'] ?? [] as $icon) {
            $relPath = ltrim((string) ($icon['src'] ?? ''), '/');
            $fullPath = public_path($relPath);
            $this->assertFileExists($fullPath);
            $dim = @getimagesize($fullPath);
            $this->assertIsArray($dim);
        }

        // 3. /admin/sw.js headers & isolated cache scope
        $swRes = $this->get('/admin/sw.js')->assertOk();
        $this->assertStringContainsString('javascript', (string) $swRes->headers->get('Content-Type'));
        $this->assertSame('/admin/', $swRes->headers->get('Service-Worker-Allowed'));
        $this->assertStringContainsString('no-cache', (string) $swRes->headers->get('Cache-Control'));

        $swBody = (string) $swRes->getContent();
        $this->assertStringContainsString('jawas-admin-pwa-v2', $swBody);
        $this->assertStringContainsString("key.startsWith('jawas-admin-pwa-')", $swBody);
        $this->assertStringNotContainsString('jawas-distributor-pwa-', $swBody);

        // 4. Separate IndexedDB database for Admin vs Distributor
        $adminOfflineJs = (string) file_get_contents(public_path('js/jawas-admin-offline.js'));
        $this->assertStringContainsString('jawas_admin_db_v1', $adminOfflineJs);
    }
}
