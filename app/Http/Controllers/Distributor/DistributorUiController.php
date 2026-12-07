<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DistributorUiController extends Controller
{
    /**
     * Render Distributor Login Screen.
     */
    public function login(): View
    {
        return view('distributor.screens.login');
    }

    /**
     * Render Screen 1: Grocery Ledger & Summary (Home).
     */
    public function home(): View
    {
        return view('distributor.screens.home', [
            'distributor' => $this->distributorProfile(),
            'summary' => [
                'cash_in_hand' => 85000,
                'car_cartons' => 24,
                'market_credit' => 140000,
            ],
            'filters' => ['الكل', 'عليهم آجل', 'المكلا', 'فوه', 'الشحر'],
            'regions' => $this->regions(),
            'stores' => $this->stores(),
        ]);
    }

    /**
     * Render Screen 4: Customer Account Statement ("له / عليه").
     */
    public function statement(int|string $store = 1): View
    {
        $stores = $this->stores();
        $selectedStore = collect($stores)->firstWhere('id', (int) $store) ?? $stores[0];
        $statementData = $this->statementForStore((int) $selectedStore['id'], $selectedStore);

        return view('distributor.screens.statement', [
            'distributor' => $this->distributorProfile(),
            'regions' => $this->regions(),
            'store' => $selectedStore,
            'statement' => $statementData,
        ]);
    }

    /**
     * Render Screen 5: Quick POS Sale.
     */
    public function pos(Request $request): View
    {
        $stores = $this->stores();
        $requestedStoreId = (int) $request->query('store', 1);
        $activeStoreId = collect($stores)->contains('id', $requestedStoreId) ? $requestedStoreId : 1;

        return view('distributor.screens.pos', [
            'distributor' => $this->distributorProfile(),
            'regions' => $this->regions(),
            'stores' => $stores,
            'activeStoreId' => $activeStoreId,
            'categories' => ['الكل', 'بسكويت', 'شوكولاتة', 'عصائر'],
            'products' => [
                [
                    'id' => 1,
                    'sku' => 'ULK-001',
                    'name' => 'بسكويت أولكر',
                    'category' => 'بسكويت',
                    'stock_badge' => 'متوفر: 8 كرتون و 9 باكت',
                    'available_base_units' => 105,
                    'units_per_carton' => 12,
                    'large_unit_name' => 'كرتون',
                    'small_unit_name' => 'باكت',
                    'carton_price' => 5800,
                    'small_unit_price' => 500,
                    'has_clearance' => true,
                    'clearance_price' => 3500,
                    'clearance_label' => 'تطبيق سعر التصفية (3,500 ر.ي)',
                    'is_top_seller' => true,
                    'cartons_qty' => 0,
                    'small_units_qty' => 0,
                    'use_clearance' => false,
                ],
                [
                    'id' => 2,
                    'sku' => 'RAN-002',
                    'name' => 'عصير راني حبيبات',
                    'category' => 'عصائر',
                    'stock_badge' => 'متوفر: 11 كرتون و 2 باكت',
                    'available_base_units' => 266,
                    'units_per_carton' => 24,
                    'large_unit_name' => 'كرتون',
                    'small_unit_name' => 'حبة',
                    'carton_price' => 4200,
                    'small_unit_price' => 200,
                    'has_clearance' => false,
                    'clearance_price' => 0,
                    'clearance_label' => '',
                    'is_top_seller' => true,
                    'cartons_qty' => 0,
                    'small_units_qty' => 0,
                    'use_clearance' => false,
                ],
                [
                    'id' => 3,
                    'sku' => 'GLX-003',
                    'name' => 'شوكولاتة جالكسي ميني',
                    'category' => 'شوكولاتة',
                    'stock_badge' => 'متوفر: 5 كرتون و 4 باكت',
                    'available_base_units' => 64,
                    'units_per_carton' => 12,
                    'large_unit_name' => 'كرتون',
                    'small_unit_name' => 'باكت',
                    'carton_price' => 7200,
                    'small_unit_price' => 650,
                    'has_clearance' => false,
                    'clearance_price' => 0,
                    'clearance_label' => '',
                    'is_top_seller' => true,
                    'cartons_qty' => 0,
                    'small_units_qty' => 0,
                    'use_clearance' => false,
                ],
            ],
        ]);
    }

    /**
     * Render Screen 6: Receive Custody / Stock Loading.
     */
    public function custody(): View
    {
        return view('distributor.screens.custody', [
            'distributor' => $this->distributorProfile(),
            'regions' => $this->regions(),
            'paperInvoice' => [
                'number' => '4821',
                'total' => 58000,
            ],
            'items' => [
                [
                    'id' => 1,
                    'name' => 'بسكويت أولكر',
                    'carton_price' => 5800,
                    'qty' => 5,
                ],
                [
                    'id' => 2,
                    'name' => 'عصير راني حبيبات',
                    'carton_price' => 4200,
                    'qty' => 5,
                ],
                [
                    'id' => 3,
                    'name' => 'ويفر تيفاني',
                    'carton_price' => 4000,
                    'qty' => 2,
                ],
            ],
        ]);
    }

    /**
     * Render Screen 7: Car Inventory & Recent Invoices.
     */
    public function inventory(Request $request): View
    {
        $activeTab = $request->query('tab') === 'invoices' ? 'invoices' : 'stock';

        return view('distributor.screens.inventory', [
            'distributor' => $this->distributorProfile(),
            'regions' => $this->regions(),
            'activeTab' => $activeTab,
            'stockItems' => [
                [
                    'id' => 1,
                    'name' => 'بسكويت أولكر',
                    'human_qty' => '8 كرتون و 9 باكت',
                    'percentage' => 80,
                    'tone' => 'primary',
                ],
                [
                    'id' => 2,
                    'name' => 'عصير راني حبيبات',
                    'human_qty' => '11 كرتون و 2 باكت',
                    'percentage' => 92,
                    'tone' => 'success',
                ],
                [
                    'id' => 3,
                    'name' => 'شوكولاتة جالكسي ميني',
                    'human_qty' => '5 كرتون و 4 باكت',
                    'percentage' => 50,
                    'tone' => 'warning',
                ],
                [
                    'id' => 4,
                    'name' => 'ويفر تيفاني',
                    'human_qty' => '2 كرتون و 1 باكت',
                    'percentage' => 20,
                    'tone' => 'danger',
                ],
            ],
            'invoices' => [
                [
                    'id' => 104,
                    'title' => 'فاتورة #104 — بقالة الأمل',
                    'store_name' => 'بقالة الأمل',
                    'sync_status' => 'pending',
                    'sync_label' => '⏳ بانتظار النت',
                    'amount' => 15000,
                    'payment_type' => 'جزئي',
                    'time' => 'اليوم 10:15 ص',
                ],
                [
                    'id' => 103,
                    'title' => 'فاتورة #103 — بقالة السعادة',
                    'store_name' => 'بقالة السعادة',
                    'sync_status' => 'synced',
                    'sync_label' => '✓ تمت المزامنة',
                    'amount' => 11600,
                    'payment_type' => 'كاش',
                    'time' => 'أمس 03:40 م',
                ],
            ],
        ]);
    }

    /**
     * @return array{name: string, status_text: string, unsynced_count: int}
     */
    private function distributorProfile(): array
    {
        return [
            'name' => 'أحمد باوزير',
            'status_text' => 'متصل • آخر مزامنة 10:30 ص',
            'unsynced_count' => 3,
        ];
    }

    /**
     * @return list<string>
     */
    private function regions(): array
    {
        return ['المكلا', 'فوه', 'الشحر', 'الديس'];
    }

    /**
     * @return list<array{id: int, name: string, region: string, address: string, phone: string, phone_local: string, last_invoice: string, balance: int}>
     */
    private function stores(): array
    {
        return [
            [
                'id' => 1,
                'name' => 'بقالة الأمل',
                'region' => 'المكلا',
                'address' => 'شارع الستين، بجانب مسجد الشهداء',
                'phone' => '967771234567',
                'phone_local' => '771234567',
                'last_invoice' => 'آخر فاتورة اليوم',
                'balance' => 15000,
            ],
            [
                'id' => 2,
                'name' => 'سوبر ماركت النور',
                'region' => 'فوه',
                'address' => 'حي المساكن، مقابل مكتب البريد',
                'phone' => '967772345678',
                'phone_local' => '772345678',
                'last_invoice' => 'آخر فاتورة اليوم',
                'balance' => 42500,
            ],
            [
                'id' => 3,
                'name' => 'بقالة السعادة',
                'region' => 'الشحر',
                'address' => 'السوق العام، بجوار فرزة الشحر',
                'phone' => '967773456789',
                'phone_local' => '773456789',
                'last_invoice' => 'آخر فاتورة أمس',
                'balance' => 0,
            ],
            [
                'id' => 4,
                'name' => 'تموينات البركة',
                'region' => 'المكلا',
                'address' => 'الديس، خلف مدرسة الملاحي',
                'phone' => '967774567890',
                'phone_local' => '774567890',
                'last_invoice' => 'آخر فاتورة قبل يومين',
                'balance' => 28000,
            ],
            [
                'id' => 5,
                'name' => 'بقالة الخير',
                'region' => 'فوه',
                'address' => 'الشارع العام، بجانب صيدلية الشفاء',
                'phone' => '967775678901',
                'phone_local' => '775678901',
                'last_invoice' => 'آخر فاتورة قبل 3 أيام',
                'balance' => 0,
            ],
            [
                'id' => 6,
                'name' => 'بقالة الريان',
                'region' => 'المكلا',
                'address' => 'شرج باسالم، تقاطع باعبود',
                'phone' => '967776789012',
                'phone_local' => '776789012',
                'last_invoice' => 'آخر فاتورة قبل 4 أيام',
                'balance' => 54500,
            ],
        ];
    }

    /**
     * @param  array{id: int, name: string, region: string, phone: string, last_invoice: string, balance: int}  $store
     * @return array{balance: int, total_purchases: int, total_payments: int, entries: list<array{id: int, type: string, title: string, time: string, amount: int}>}
     */
    private function statementForStore(int $storeId, array $store): array
    {
        if ($storeId === 1) {
            return [
                'balance' => 15000,
                'total_purchases' => 40000,
                'total_payments' => 25000,
                'entries' => [
                    [
                        'id' => 1,
                        'type' => 'debit',
                        'title' => 'عليه — فاتورة #104 (آجل جزئي)',
                        'time' => 'اليوم 10:15 ص',
                        'amount' => 10000,
                    ],
                    [
                        'id' => 2,
                        'type' => 'credit',
                        'title' => 'له — دفعة نقدية (سند #52)',
                        'time' => 'اليوم 10:15 ص',
                        'amount' => 5000,
                    ],
                    [
                        'id' => 3,
                        'type' => 'credit',
                        'title' => 'له — تحصيل من الحساب',
                        'time' => 'أمس 04:20 م',
                        'amount' => 20000,
                    ],
                    [
                        'id' => 4,
                        'type' => 'debit',
                        'title' => 'عليه — فاتورة #89 (آجل)',
                        'time' => 'قبل 3 أيام',
                        'amount' => 30000,
                    ],
                ],
            ];
        }

        $balance = $store['balance'];
        $paid = 15000;
        $purchases = $balance + $paid;

        return [
            'balance' => $balance,
            'total_purchases' => $purchases,
            'total_payments' => $paid,
            'entries' => [
                [
                    'id' => 1,
                    'type' => 'debit',
                    'title' => 'عليه — فاتورة #102 (آجل)',
                    'time' => $store['last_invoice'],
                    'amount' => $purchases,
                ],
                [
                    'id' => 2,
                    'type' => 'credit',
                    'title' => 'له — دفعة نقدية (سند #49)',
                    'time' => 'قبل يومين',
                    'amount' => $paid,
                ],
            ],
        ];
    }
}
