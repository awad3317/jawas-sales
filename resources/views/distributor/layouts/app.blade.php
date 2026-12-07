<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#064E3B">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">

    <title>@yield('title', 'شركة جواس — نظام الموزعين')</title>

    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('jawas_theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
                if (window.matchMedia) {
                    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function (e) {
                        if (!localStorage.getItem('jawas_theme')) {
                            document.documentElement.classList.toggle('dark', e.matches);
                        }
                    });
                }
            } catch (err) {}
        })();
    </script>

    <link rel="manifest" href="{{ asset('manifest.json') }}">
    @php
        $distributorCssPath = public_path('assets/css/distributor.css');
        $jawasApiJsPath = public_path('js/jawas-api.js');
        $jawasOfflineJsPath = public_path('js/jawas-offline.js');
        $distributorCssVersion = is_file($distributorCssPath) ? filemtime($distributorCssPath) : time();
        $jawasApiJsVersion = is_file($jawasApiJsPath) ? filemtime($jawasApiJsPath) : time();
        $jawasOfflineJsVersion = is_file($jawasOfflineJsPath) ? filemtime($jawasOfflineJsPath) : time();
    @endphp
    <link rel="stylesheet" href="{{ asset('assets/css/distributor.css') }}?v={{ $distributorCssVersion }}">
    <script src="{{ asset('js/jawas-api.js') }}?v={{ $jawasApiJsVersion }}"></script>
    <script src="{{ asset('js/jawas-offline.js') }}?v={{ $jawasOfflineJsVersion }}"></script>
    @unless (View::hasSection('is_guest'))
        <script>
            if (window.JawasApi) {
                window.JawasApi.requireAuth();
            }
        </script>
    @endunless
    <script defer src="{{ asset('assets/js/alpine.min.js') }}"></script>
</head>
<body class="bg-slate-200 dark:bg-slate-950 text-light-on-surface dark:text-dark-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
    <div x-data class="min-h-screen w-full max-w-[430px] mx-auto bg-light-surface dark:bg-dark-surface flex flex-col relative overflow-x-hidden shadow-2xl">
        @yield('content')

        @unless (View::hasSection('is_guest'))
            @include('distributor.partials.drawer', [
                'distributor' => $distributor ?? [
                    'name' => 'أحمد باوزير',
                    'status_text' => 'متصل • آخر مزامنة 10:30 ص',
                    'unsynced_count' => 0,
                ],
            ])

            @include('distributor.partials.add-store-modal', [
                'regions' => $regions ?? ['المكلا', 'فوه', 'الشحر', 'الديس'],
            ])

            {{-- Offline Outbox Inspector & Sync Bottom Sheet Modal --}}
            <div
                x-cloak
                x-show="$store.ui.outboxModalOpen"
                class="fixed inset-0 z-50 flex items-end justify-center"
                aria-modal="true"
                role="dialog"
            >
                <div
                    x-show="$store.ui.outboxModalOpen"
                    x-transition:enter="transition-opacity ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition-opacity ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click="$store.ui.outboxModalOpen = false"
                    class="fixed inset-0 bg-black/50"
                ></div>

                <div
                    x-show="$store.ui.outboxModalOpen"
                    x-transition:enter="transition ease-out duration-250 transform"
                    x-transition:enter-start="translate-y-full"
                    x-transition:enter-end="translate-y-0"
                    x-transition:leave="transition ease-in duration-200 transform"
                    x-transition:leave-start="translate-y-0"
                    x-transition:leave-end="translate-y-full"
                    class="relative z-10 w-full max-w-[430px] max-h-[82vh] flex flex-col bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-container dark:text-dark-on-surface-container rounded-t-2xl shadow-2xl border-t border-light-outline-variant dark:border-dark-outline px-5 pt-3 pb-6"
                >
                    <div class="w-11 h-1.5 rounded-full bg-light-outline dark:bg-dark-outline mx-auto mb-3.5 shrink-0"></div>

                    <div class="flex items-start justify-between gap-3 mb-3 shrink-0">
                        <div>
                            <h3 class="text-base font-extrabold text-light-on-surface dark:text-dark-on-surface">
                                صندوق المزامنة المحلي
                            </h3>
                            <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">
                                العمليات المحفوظة على الجهاز بانتظار الإرسال للخادم
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="$store.ui.outboxModalOpen = false"
                            class="w-8 h-8 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant flex items-center justify-center hover:opacity-80 transition"
                            aria-label="إغلاق"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="flex-1 overflow-y-auto space-y-2.5 pr-0.5 mb-4">
                        <div
                            x-show="$store.ui.outboxItems.length === 0"
                            class="rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline p-5 text-center text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
                        >
                            ✓ لا توجد عمليات معلقة — جميع البيانات متزامنة مع الخادم.
                        </div>

                        <template x-for="item in $store.ui.outboxItems" :key="item.client_uuid">
                            <div class="rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline p-3 space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant" x-text="$store.ui.outboxEntityLabel(item.entity_type)"></div>
                                        <div class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface truncate" x-text="$store.ui.outboxItemTitle(item)"></div>
                                    </div>

                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold shrink-0"
                                        :class="item.status === 'failed'
                                            ? 'bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text'
                                            : 'bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text'"
                                        x-text="item.status === 'failed' ? 'فشل التحقق (422)' : 'بانتظار المزامنة'"
                                    ></span>
                                </div>

                                <div
                                    x-show="item.error_message"
                                    class="rounded-lg bg-light-danger-bg dark:bg-dark-danger-bg border border-danger/50 px-2.5 py-1.5 text-[11px] font-bold text-light-danger-text dark:text-dark-danger-text"
                                    x-text="item.error_message"
                                ></div>

                                <div class="flex items-center justify-end gap-2 pt-1">
                                    <button
                                        type="button"
                                        x-show="item.status === 'failed'"
                                        @click="$store.ui.retryOutboxItem(item.client_uuid)"
                                        :disabled="$store.ui.syncingOutbox || !$store.ui.isOnline"
                                        class="px-3 py-1 rounded-lg bg-primary text-on-primary text-xs font-bold disabled:opacity-50"
                                    >
                                        إعادة المحاولة
                                    </button>
                                    <button
                                        type="button"
                                        @click="$store.ui.discardOutboxItem(item.client_uuid)"
                                        :disabled="$store.ui.syncingOutbox"
                                        class="px-3 py-1 rounded-lg bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text text-xs font-bold hover:opacity-90 transition disabled:opacity-50"
                                    >
                                        حذف / تجاهل
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        <button
                            type="button"
                            @click="$store.ui.syncOutboxNow()"
                            :disabled="$store.ui.syncingOutbox || $store.ui.outboxPendingCount === 0 || !$store.ui.isOnline"
                            class="w-[70%] h-11 rounded-xl bg-primary text-on-primary text-sm font-extrabold shadow-sm hover:opacity-95 transition disabled:opacity-50"
                        >
                            <span x-show="!$store.ui.syncingOutbox">مزامنة العمليات المعلقة الآن</span>
                            <span x-cloak x-show="$store.ui.syncingOutbox">جاري المزامنة...</span>
                        </button>
                        <button
                            type="button"
                            @click="$store.ui.outboxModalOpen = false"
                            class="w-[30%] h-11 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high text-sm font-bold"
                        >
                            إغلاق
                        </button>
                    </div>
                </div>
            </div>
        @endunless

        @stack('modals')

        {{-- Global Toast Feedback Banner --}}
        <div
            x-cloak
            x-show="$store.ui.toast.show"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-3"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-3"
            class="fixed top-14 inset-x-0 z-50 mx-auto max-w-[400px] px-4 pointer-events-none"
        >
            <div
                class="rounded-xl px-4 py-3 shadow-lg border flex items-center gap-2.5 text-sm font-semibold pointer-events-auto"
                :class="{
                    'bg-light-success-bg dark:bg-dark-success-bg border-success text-light-success-text dark:text-dark-success-text': $store.ui.toast.tone === 'success',
                    'bg-light-warning-bg dark:bg-dark-warning-bg border-warning text-light-warning-text dark:text-dark-warning-text': $store.ui.toast.tone === 'warning',
                    'bg-light-danger-bg dark:bg-dark-danger-bg border-danger text-light-danger-text dark:text-dark-danger-text': $store.ui.toast.tone === 'danger'
                }"
            >
                <span x-text="$store.ui.toast.message" class="flex-1 leading-snug"></span>
            </div>
        </div>
    </div>

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () {});
            });
        }

        (function () {
            var PHASE3_MSG = 'قيد التجهيز — سيتم ربط الفواتير والسندات في المرحلة القادمة';

            function formatMoney(value) {
                var num = Number(value) || 0;
                return num.toLocaleString('en-US', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 2
                });
            }

            function toWesternDigits(text) {
                if (window.JawasApi && typeof window.JawasApi.toWesternDigits === 'function') {
                    return window.JawasApi.toWesternDigits(text);
                }
                return String(text == null ? '' : text);
            }

            /**
             * Normalize Arabic text & numerals for instant client-side search (name, sku, address, phone).
             */
            function normalizeArabicText(text) {
                return toWesternDigits(text)
                    .trim()
                    .replace(/[\u064B-\u065F\u0670]/g, '')
                    .replace(/[أإآ]/g, 'ا')
                    .replace(/ة/g, 'ه')
                    .replace(/ى/g, 'ي')
                    .replace(/\s+/g, ' ')
                    .toLowerCase();
            }

            function normalizeCustomerDuplicateKey(text) {
                return normalizeArabicText(text)
                    .replace(/^(بقاله|سوبر\s*ماركت|تموينات|محلات|متجر)\s+/u, '');
            }

            function formatStockArabic(totalBaseUnits, unitsPerCarton, largeName, smallName) {
                var base = Math.max(0, parseInt(totalBaseUnits, 10) || 0);
                var upc = Math.max(1, parseInt(unitsPerCarton, 10) || 1);
                var lName = largeName || 'كرتون';
                var sName = smallName || 'باكت';

                if (base === 0) {
                    return '0 ' + lName;
                }

                var cartons = Math.floor(base / upc);
                var packets = base % upc;

                if (cartons > 0 && packets > 0) {
                    return cartons + ' ' + lName + ' و ' + packets + ' ' + sName;
                }
                if (cartons > 0) {
                    return cartons + ' ' + lName;
                }
                return packets + ' ' + sName;
            }

            document.addEventListener('alpine:init', function () {
                var cachedSnap = window.JawasApi ? window.JawasApi.getBootstrap() : null;

                Alpine.store('ui', {
                    drawerOpen: false,
                    addStoreOpen: false,
                    paymentModalOpen: false,
                    outboxModalOpen: false,
                    isDark: document.documentElement.classList.contains('dark'),
                    isOnline: typeof navigator !== 'undefined' ? navigator.onLine !== false : true,
                    hasApiSession: Boolean(window.JawasApi && window.JawasApi.getToken()),
                    bootstrapLoaded: Boolean(cachedSnap),
                    syncing: false,
                    syncingOutbox: false,
                    loggingOut: false,
                    lastSyncTime: window.JawasApi ? window.JawasApi.getLastSyncLabel() : 'الآن',

                    outboxItems: [],

                    distributor: cachedSnap ? cachedSnap.distributor : null,
                    settlementCycle: cachedSnap ? cachedSnap.settlement_cycle : null,
                    currencies: cachedSnap && Array.isArray(cachedSnap.currencies) ? cachedSnap.currencies : [],
                    regions: cachedSnap && Array.isArray(cachedSnap.regions) ? cachedSnap.regions : [],
                    categories: cachedSnap && Array.isArray(cachedSnap.categories) ? cachedSnap.categories : [],
                    products: cachedSnap && Array.isArray(cachedSnap.products) ? cachedSnap.products : [],
                    vanStocks: cachedSnap && Array.isArray(cachedSnap.van_stocks) ? cachedSnap.van_stocks : [],
                    customers: cachedSnap && Array.isArray(cachedSnap.customers) ? cachedSnap.customers : [],

                    toast: {
                        show: false,
                        message: '',
                        tone: 'success',
                        timer: null
                    },

                    newStore: {
                        client_uuid: window.JawasApi ? window.JawasApi.generateUuid() : '',
                        name: '',
                        phone_local: '',
                        region_id: '',
                        address: '',
                        submitting: false,
                        errorMessage: ''
                    },

                    init: function () {
                        var self = this;

                        window.addEventListener('online', function () {
                            self.isOnline = true;
                        });

                        window.addEventListener('offline', function () {
                            self.isOnline = false;
                        });

                        window.addEventListener('jawas:bootstrap-updated', function (e) {
                            self.applyBootstrap(e.detail);
                        });

                        window.addEventListener('jawas:outbox-changed', function () {
                            self.reloadOutbox();
                        });

                        window.addEventListener('jawas:outbox-sync-start', function () {
                            self.syncingOutbox = true;
                        });

                        window.addEventListener('jawas:outbox-synced', function (e) {
                            self.syncingOutbox = false;
                            self.reloadOutbox();
                            var detail = (e && e.detail) || {};
                            if (detail.synced > 0 && detail.failed > 0) {
                                self.notify('تمت مزامنة ' + detail.synced + ' عملية، وتعذرت ' + detail.failed + ' عملية (يرجى مراجعتها).', 'warning');
                            } else if (detail.synced > 0) {
                                self.notify('تمت مزامنة ' + detail.synced + ' عملية معلقة مع الخادم بنجاح ✓', 'success');
                            } else if (detail.failed > 0) {
                                self.notify('توجد ' + detail.failed + ' عملية مرفوضة في صندوق المزامنة تحتاج للمراجعة.', 'danger');
                            }
                        });

                        this.reloadOutbox();

                        if (this.regions.length > 0 && !this.newStore.region_id) {
                            this.newStore.region_id = String(
                                (this.distributor && this.distributor.region_id) || this.regions[0].id
                            );
                        }

                        if (window.JawasApi && window.JawasApi.getToken() && window.location.pathname !== window.JawasApi.LOGIN_PATH) {
                            this.refreshData(true);
                        }
                    },

                    reloadOutbox: function () {
                        var self = this;
                        if (!window.JawasOffline) {
                            return Promise.resolve([]);
                        }
                        return window.JawasOffline.getAll().then(function (items) {
                            self.outboxItems = Array.isArray(items) ? items : [];
                            return self.outboxItems;
                        });
                    },

                    get outboxTotalCount() {
                        return this.outboxItems.length;
                    },

                    get outboxPendingCount() {
                        return this.outboxItems.filter(function (i) {
                            return i.status === 'pending';
                        }).length;
                    },

                    get outboxFailedCount() {
                        return this.outboxItems.filter(function (i) {
                            return i.status === 'failed';
                        }).length;
                    },

                    get offlineCustomers() {
                        var existingUuids = {};
                        this.customers.forEach(function (c) {
                            if (c && c.client_uuid && !c.pending_sync && !c.sync_failed) {
                                existingUuids[c.client_uuid] = true;
                            }
                        });

                        return this.outboxItems
                            .filter(function (item) {
                                return item.entity_type === 'customer' && !existingUuids[item.client_uuid];
                            })
                            .map(function (item) {
                                var p = item.payload || {};
                                var localPh = (item.meta && item.meta.phone_local) ||
                                    (window.JawasApi ? window.JawasApi.formatLocalPhone(p.phone) : '');
                                return {
                                    id: 'offline_' + item.client_uuid,
                                    client_uuid: item.client_uuid,
                                    name: p.name || 'بقالة جديدة',
                                    phone: p.phone || null,
                                    phone_local: localPh || null,
                                    region_id: p.region_id,
                                    address: p.address || null,
                                    current_balance: '0.00',
                                    credit_limit: '0.00',
                                    last_transaction_at: null,
                                    pending_sync: item.status === 'pending',
                                    sync_failed: item.status === 'failed',
                                    sync_error: item.error_message || null
                                };
                            });
                    },

                    get mergedCustomers() {
                        var serverOnly = this.customers.filter(function (c) {
                            return !c.pending_sync && !c.sync_failed;
                        });
                        return this.offlineCustomers.concat(serverOnly);
                    },

                    outboxEntityLabel: function (entityType) {
                        var labels = {
                            customer: 'إضافة بقالة جديدة',
                            custody: 'استلام عهدة بضاعة',
                            invoice: 'فاتورة بيع',
                            payment: 'سند تحصيل دفعة'
                        };
                        return labels[entityType] || entityType;
                    },

                    outboxItemTitle: function (item) {
                        if (item.meta && item.meta.title) {
                            return item.meta.title;
                        }
                        if (item.payload && item.payload.name) {
                            return item.payload.name;
                        }
                        if (item.payload && item.payload.paper_invoice_number) {
                            return 'فاتورة ورقية #' + item.payload.paper_invoice_number;
                        }
                        return item.client_uuid;
                    },

                    handleOutboxBadgeTap: function () {
                        if (this.outboxFailedCount > 0 || !this.isOnline) {
                            this.outboxModalOpen = true;
                            return;
                        }
                        this.outboxModalOpen = true;
                        if (this.outboxPendingCount > 0 && this.isOnline) {
                            this.syncOutboxNow();
                        }
                    },

                    syncOutboxNow: function () {
                        var self = this;
                        if (!window.JawasOffline) {
                            return Promise.resolve();
                        }
                        if (!this.isOnline) {
                            this.notify('الجهاز غير متصل بالإنترنت حالياً.', 'warning');
                            return Promise.resolve();
                        }
                        this.syncingOutbox = true;
                        return window.JawasOffline.syncOutbox().then(function (summary) {
                            self.syncingOutbox = false;
                            return self.reloadOutbox().then(function () {
                                if (self.outboxItems.length === 0) {
                                    self.outboxModalOpen = false;
                                }
                                return summary;
                            });
                        });
                    },

                    retryOutboxItem: function (clientUuid) {
                        var self = this;
                        if (!window.JawasOffline) {
                            return;
                        }
                        this.syncingOutbox = true;
                        window.JawasOffline.retryItem(clientUuid).then(function () {
                            self.syncingOutbox = false;
                            self.reloadOutbox();
                        });
                    },

                    discardOutboxItem: function (clientUuid) {
                        var self = this;
                        if (!window.JawasOffline) {
                            return;
                        }
                        window.JawasOffline.remove(clientUuid).then(function () {
                            self.reloadOutbox().then(function () {
                                self.notify('تم حذف العملية من صندوق المزامنة المحلي.', 'warning');
                                if (self.outboxItems.length === 0) {
                                    self.outboxModalOpen = false;
                                }
                            });
                        });
                    },

                    applyBootstrap: function (data) {
                        if (!data) {
                            return;
                        }
                        this.bootstrapLoaded = true;
                        this.hasApiSession = true;
                        this.distributor = data.distributor || null;
                        this.settlementCycle = data.settlement_cycle || null;
                        this.currencies = Array.isArray(data.currencies) ? data.currencies : [];
                        this.regions = Array.isArray(data.regions) ? data.regions : [];
                        this.categories = Array.isArray(data.categories) ? data.categories : [];
                        this.products = Array.isArray(data.products) ? data.products : [];
                        this.vanStocks = Array.isArray(data.van_stocks) ? data.van_stocks : [];
                        this.customers = Array.isArray(data.customers) ? data.customers : [];
                        this.lastSyncTime = window.JawasApi ? window.JawasApi.getLastSyncLabel() : 'الآن';

                        if (this.regions.length > 0 && !this.newStore.region_id) {
                            this.newStore.region_id = String(
                                (this.distributor && this.distributor.region_id) || this.regions[0].id
                            );
                        }
                    },

                    applyOptimisticCustodyStock: function (displayItems) {
                        var self = this;
                        var updatedStocks = this.vanStocks.map(function (s) {
                            return Object.assign({}, s);
                        });

                        (displayItems || []).forEach(function (item) {
                            var prod = self.productById(item.product_id);
                            var upc = Math.max(1, Number((prod && prod.units_per_carton) || item.units_per_carton_snapshot || 1));
                            var lName = (prod && prod.large_unit_name) || 'كرتون';
                            var sName = (prod && prod.small_unit_name) || 'باكت';
                            var addedBase = Math.max(0, Number(item.total_base_units) || 0);

                            var existing = updatedStocks.find(function (st) {
                                return Number(st.product_id) === Number(item.product_id);
                            });

                            if (existing) {
                                var nextBase = (Number(existing.quantity_base_units) || 0) + addedBase;
                                existing.quantity_base_units = nextBase;
                                existing.cartons = Math.floor(nextBase / upc);
                                existing.packets = nextBase % upc;
                                existing.formatted = formatStockArabic(nextBase, upc, lName, sName);
                            } else {
                                updatedStocks.push({
                                    id: 'offline_stock_' + item.product_id,
                                    product_id: Number(item.product_id),
                                    product_name: (prod && prod.name) || item.product_name || ('صنف #' + item.product_id),
                                    quantity_base_units: addedBase,
                                    cartons: Math.floor(addedBase / upc),
                                    packets: addedBase % upc,
                                    formatted: formatStockArabic(addedBase, upc, lName, sName),
                                    updated_at: new Date().toISOString()
                                });
                            }
                        });

                        this.vanStocks = updatedStocks;

                        if (window.JawasApi) {
                            var snap = window.JawasApi.getBootstrap();
                            if (snap) {
                                snap.van_stocks = updatedStocks;
                                window.JawasApi.setBootstrap(snap);
                            }
                        }
                    },

                    get distributorName() {
                        return (this.distributor && this.distributor.name) ? this.distributor.name : 'أحمد باوزير';
                    },

                    get distributorRegionName() {
                        return (this.distributor && this.distributor.region_name) ? this.distributor.region_name : '';
                    },

                    get hasOpenCycle() {
                        return Boolean(this.settlementCycle && this.settlementCycle.status === 'open');
                    },

                    get totalVanCartons() {
                        return this.vanStocks.reduce(function (sum, stock) {
                            return sum + (Number(stock.cartons) || 0);
                        }, 0);
                    },

                    get totalVanPackets() {
                        return this.vanStocks.reduce(function (sum, stock) {
                            return sum + (Number(stock.packets) || 0);
                        }, 0);
                    },

                    get totalVanProductsCount() {
                        return this.vanStocks.filter(function (stock) {
                            return (Number(stock.quantity_base_units) || 0) > 0;
                        }).length;
                    },

                    get totalMarketCredit() {
                        return this.customers.reduce(function (sum, customer) {
                            return sum + (Number(customer.current_balance) || 0);
                        }, 0);
                    },

                    get expectedCash() {
                        return this.settlementCycle ? (Number(this.settlementCycle.expected_cash) || 0) : 0;
                    },

                    regionNameById: function (regionId) {
                        var match = this.regions.find(function (r) {
                            return Number(r.id) === Number(regionId);
                        });
                        return match ? match.name : 'غير محدد';
                    },

                    productById: function (productId) {
                        return this.products.find(function (p) {
                            return Number(p.id) === Number(productId);
                        }) || null;
                    },

                    localPhone: function (customerOrPhone) {
                        if (!customerOrPhone) {
                            return '';
                        }
                        if (typeof customerOrPhone === 'object') {
                            if (customerOrPhone.phone_local) {
                                return String(customerOrPhone.phone_local);
                            }
                            if (customerOrPhone.phone) {
                                return window.JawasApi
                                    ? window.JawasApi.formatLocalPhone(customerOrPhone.phone)
                                    : String(customerOrPhone.phone);
                            }
                            return '';
                        }
                        return window.JawasApi
                            ? window.JawasApi.formatLocalPhone(customerOrPhone)
                            : String(customerOrPhone);
                    },

                    notify: function (message, tone) {
                        var self = this;
                        if (this.toast.timer) {
                            clearTimeout(this.toast.timer);
                        }
                        this.toast.message = message;
                        this.toast.tone = tone || 'success';
                        this.toast.show = true;
                        this.toast.timer = setTimeout(function () {
                            self.toast.show = false;
                        }, 3600);
                    },

                    showPhase3Notice: function () {
                        this.paymentModalOpen = false;
                        this.notify(PHASE3_MSG, 'warning');
                    },

                    toggleTheme: function () {
                        this.isDark = !this.isDark;
                        document.documentElement.classList.toggle('dark', this.isDark);
                        try {
                            localStorage.setItem('jawas_theme', this.isDark ? 'dark' : 'light');
                        } catch (err) {}
                    },

                    refreshData: function (silent) {
                        var self = this;
                        if (!window.JawasApi || !window.JawasApi.getToken()) {
                            return Promise.resolve();
                        }

                        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                            if (!silent) {
                                this.notify('أنت في وضع عدم الاتصال — يتم عرض البيانات المحفوظة على الجهاز.', 'warning');
                            }
                            return Promise.resolve();
                        }

                        this.syncing = true;

                        var preSync = window.JawasOffline
                            ? window.JawasOffline.syncOutbox()
                            : Promise.resolve();

                        return preSync.then(function () {
                            return window.JawasApi.refreshBootstrap();
                        }).then(function (res) {
                            self.syncing = false;
                            self.reloadOutbox();
                            if (res && res.ok && res.data) {
                                self.applyBootstrap(res.data);
                                if (!silent) {
                                    self.drawerOpen = false;
                                    self.notify('تمت المزامنة وتحديث البيانات من الخادم بنجاح ✓', 'success');
                                }
                            } else if (!silent && res && res.status !== 401) {
                                self.notify(res.message || 'تعذر تحديث البيانات حالياً.', 'warning');
                            }
                            return res;
                        });
                    },

                    logout: function () {
                        if (!window.JawasApi) {
                            return;
                        }
                        this.loggingOut = true;
                        window.JawasApi.logout();
                    },

                    openAddStore: function () {
                        if (!this.newStore.client_uuid && window.JawasApi) {
                            this.newStore.client_uuid = window.JawasApi.generateUuid();
                        }
                        if (!this.newStore.region_id && this.regions.length > 0) {
                            this.newStore.region_id = String(
                                (this.distributor && this.distributor.region_id) || this.regions[0].id
                            );
                        }
                        this.newStore.errorMessage = '';
                        this.addStoreOpen = true;
                    },

                    onNewStorePhoneInput: function (event) {
                        var rawVal = event && event.target ? event.target.value : this.newStore.phone_local;
                        var sanitized = window.JawasApi
                            ? window.JawasApi.sanitizeLocalPhoneInput(rawVal)
                            : String(rawVal || '').replace(/[^0-9]/g, '').slice(0, 9);
                        this.newStore.phone_local = sanitized;
                        if (event && event.target && event.target.value !== sanitized) {
                            event.target.value = sanitized;
                        }
                    },

                    get duplicateCustomerWarning() {
                        var rawName = (this.newStore.name || '').trim();
                        var rawPhone = String(this.newStore.phone_local || '').replace(/[^0-9]/g, '');
                        var regionId = Number(this.newStore.region_id) || 0;

                        if (rawName.length < 3 && rawPhone.length < 7) {
                            return '';
                        }

                        var normTyped = normalizeCustomerDuplicateKey(rawName);

                        var match = this.mergedCustomers.find(function (c) {
                            var sameRegion = !regionId || Number(c.region_id) === regionId;
                            if (!sameRegion) {
                                return false;
                            }

                            var existingLocal = window.JawasApi
                                ? window.JawasApi.formatLocalPhone(c.phone_local || c.phone || '')
                                : String(c.phone || '').replace(/[^0-9]/g, '');
                            if (rawPhone.length >= 7 && existingLocal && existingLocal.indexOf(rawPhone) !== -1) {
                                return true;
                            }

                            if (normTyped.length >= 3) {
                                var normExisting = normalizeCustomerDuplicateKey(c.name);
                                if (
                                    normExisting &&
                                    (normExisting.indexOf(normTyped) !== -1 || normTyped.indexOf(normExisting) !== -1)
                                ) {
                                    return true;
                                }
                            }

                            return false;
                        });

                        if (!match) {
                            return '';
                        }

                        return 'تنبيه: توجد بقالة مشابهة في نفس المنطقة (' + match.name + ') — يمكنك المتابعة إذا كانت بقالة مختلفة.';
                    },

                    submitNewStore: function () {
                        var self = this;
                        var name = (this.newStore.name || '').trim();
                        if (!name) {
                            this.newStore.errorMessage = 'اسم البقالة / العميل مطلوب.';
                            return;
                        }

                        var cleanLocalPhone = window.JawasApi
                            ? window.JawasApi.sanitizeLocalPhoneInput(this.newStore.phone_local)
                            : String(this.newStore.phone_local || '').replace(/[^0-9]/g, '');
                        this.newStore.phone_local = cleanLocalPhone;

                        if (cleanLocalPhone !== '' && cleanLocalPhone.length !== 9) {
                            this.newStore.errorMessage = 'رقم الهاتف يجب أن يتكون من 9 أرقام صحيحة.';
                            return;
                        }

                        if (!this.newStore.region_id) {
                            this.newStore.errorMessage = 'يرجى اختيار المنطقة / خط السير.';
                            return;
                        }

                        if (!this.newStore.client_uuid) {
                            this.newStore.client_uuid = window.JawasApi.generateUuid();
                        }

                        var cleanAddress = String(this.newStore.address || '').trim() || null;
                        var normalizedPhone = cleanLocalPhone !== '' ? ('967' + cleanLocalPhone) : null;

                        var payload = {
                            client_uuid: this.newStore.client_uuid,
                            name: name,
                            phone: normalizedPhone,
                            region_id: Number(this.newStore.region_id),
                            address: cleanAddress,
                            device_created_at: window.JawasApi.nowTimestamp()
                        };

                        function resetAndCloseModal() {
                            self.newStore.client_uuid = window.JawasApi.generateUuid();
                            self.newStore.name = '';
                            self.newStore.phone_local = '';
                            self.newStore.address = '';
                            self.newStore.errorMessage = '';
                            self.newStore.submitting = false;
                            self.addStoreOpen = false;
                        }

                        function queueCustomerOffline() {
                            var offlinePromise = window.JawasOffline
                                ? window.JawasOffline.enqueue('customer', payload.client_uuid, payload, {
                                    title: payload.name,
                                    phone_local: cleanLocalPhone
                                })
                                : Promise.resolve();

                            return offlinePromise.then(function () {
                                var optimisticCustomer = {
                                    id: 'offline_' + payload.client_uuid,
                                    client_uuid: payload.client_uuid,
                                    name: payload.name,
                                    phone: payload.phone,
                                    phone_local: cleanLocalPhone || null,
                                    region_id: payload.region_id,
                                    address: payload.address,
                                    current_balance: '0.00',
                                    credit_limit: '0.00',
                                    last_transaction_at: null,
                                    pending_sync: true
                                };

                                self.reloadOutbox();
                                window.dispatchEvent(new CustomEvent('jawas:customer-saved', { detail: optimisticCustomer }));
                                resetAndCloseModal();
                                self.notify('تم حفظ البقالة محلياً — ستتم المزامنة تلقائياً عند عودة الإنترنت', 'warning');
                            });
                        }

                        this.newStore.submitting = true;
                        this.newStore.errorMessage = '';

                        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                            queueCustomerOffline();
                            return;
                        }

                        window.JawasApi.createCustomer(payload).then(function (res) {
                            if (!res.ok && res.isNetworkError) {
                                queueCustomerOffline();
                                return;
                            }

                            self.newStore.submitting = false;

                            if (!res.ok) {
                                // Show strictly inside the modal's inline error banner (no duplicate top toast)
                                self.newStore.errorMessage = res.message;
                                return;
                            }

                            window.dispatchEvent(new CustomEvent('jawas:customer-saved', { detail: res.data }));
                            resetAndCloseModal();
                            self.notify(res.message || ('تمت إضافة "' + res.data.name + '" بنجاح ✓'), 'success');
                        });
                    },

                    formatMoney: formatMoney
                });

                Alpine.data('loginScreen', function (config) {
                    return {
                        homeUrl: (config && config.homeUrl) || '/app',
                        phone: '',
                        password: '',
                        showPassword: false,
                        loading: false,
                        errorMessage: '',
                        deviceId: window.JawasApi ? window.JawasApi.getDeviceId() : 'PWA-LOCAL',

                        init: function () {
                            if (window.JawasApi && window.JawasApi.getToken()) {
                                window.location.replace(this.homeUrl);
                            }
                        },

                        submitLogin: function () {
                            var self = this;
                            this.errorMessage = '';

                            if (!String(this.phone || '').trim()) {
                                this.errorMessage = 'رقم الهاتف مطلوب.';
                                return;
                            }
                            if (!String(this.password || '')) {
                                this.errorMessage = 'كلمة المرور مطلوبة.';
                                return;
                            }

                            this.loading = true;
                            window.JawasApi.login(this.phone, this.password).then(function (res) {
                                self.loading = false;
                                if (!res.ok) {
                                    self.errorMessage = res.message;
                                    return;
                                }
                                window.location.replace(self.homeUrl);
                            });
                        }
                    };
                });

                Alpine.data('homeScreen', function (config) {
                    var snap = window.JawasApi ? window.JawasApi.getBootstrap() : null;

                    return {
                        statementBaseUrl: (config && config.statementBaseUrl) || '/app/statement',
                        apiCustomers: snap && Array.isArray(snap.customers) ? snap.customers : [],
                        apiReady: Boolean(snap && Array.isArray(snap.customers)),
                        loadingCustomers: false,
                        selectedRegionId: '',
                        hasDebtOnly: false,
                        searchOpen: false,
                        searchQuery: '',
                        searchTimer: null,

                        init: function () {
                            var self = this;

                            window.addEventListener('jawas:bootstrap-updated', function (e) {
                                if (e.detail && Array.isArray(e.detail.customers) && !self.selectedRegionId && !self.hasDebtOnly && !self.searchQuery) {
                                    self.apiCustomers = e.detail.customers;
                                    self.apiReady = true;
                                }
                            });

                            window.addEventListener('jawas:customer-saved', function (e) {
                                if (!e.detail) {
                                    return;
                                }
                                self.apiReady = true;
                                if (!e.detail.pending_sync) {
                                    var idx = self.apiCustomers.findIndex(function (c) {
                                        return Number(c.id) === Number(e.detail.id) || c.client_uuid === e.detail.client_uuid;
                                    });
                                    if (idx >= 0) {
                                        self.apiCustomers.splice(idx, 1, e.detail);
                                    } else {
                                        self.apiCustomers.unshift(e.detail);
                                    }
                                }
                            });

                            if (window.JawasApi && window.JawasApi.getToken()) {
                                this.fetchCustomers();
                            }
                        },

                        selectAllFilter: function () {
                            this.selectedRegionId = '';
                            this.hasDebtOnly = false;
                            this.fetchCustomers();
                        },

                        toggleDebtFilter: function () {
                            this.hasDebtOnly = !this.hasDebtOnly;
                            this.fetchCustomers();
                        },

                        selectRegionFilter: function (regionId) {
                            var idStr = String(regionId);
                            this.selectedRegionId = this.selectedRegionId === idStr ? '' : idStr;
                            this.fetchCustomers();
                        },

                        onSearchInput: function () {
                            var self = this;
                            if (this.searchTimer) {
                                clearTimeout(this.searchTimer);
                            }
                            this.searchTimer = setTimeout(function () {
                                self.fetchCustomers();
                            }, 280);
                        },

                        fetchCustomers: function () {
                            var self = this;
                            if (!window.JawasApi || !window.JawasApi.getToken()) {
                                return;
                            }
                            if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                                this.apiReady = true;
                                return;
                            }

                            this.loadingCustomers = true;
                            window.JawasApi.getCustomers({
                                region_id: this.selectedRegionId,
                                search: this.searchQuery,
                                has_debt: this.hasDebtOnly
                            }).then(function (res) {
                                self.loadingCustomers = false;
                                if (res.ok && Array.isArray(res.data)) {
                                    self.apiCustomers = res.data;
                                    self.apiReady = true;
                                }
                            });
                        },

                        get combinedCustomers() {
                            var offlineList = this.$store.ui.offlineCustomers || [];
                            var syncedUuids = {};
                            this.apiCustomers.forEach(function (c) {
                                if (c && c.client_uuid && !c.pending_sync) {
                                    syncedUuids[c.client_uuid] = true;
                                }
                            });
                            var pendingOnly = offlineList.filter(function (oc) {
                                return !syncedUuids[oc.client_uuid];
                            });
                            return pendingOnly.concat(
                                this.apiCustomers.filter(function (c) {
                                    return !c.pending_sync;
                                })
                            );
                        },

                        get filteredApiCustomers() {
                            var self = this;
                            var normQ = normalizeArabicText(this.searchQuery || '');

                            return this.combinedCustomers.filter(function (c) {
                                if (self.hasDebtOnly && (Number(c.current_balance) || 0) <= 0) {
                                    return false;
                                }
                                if (self.selectedRegionId && String(c.region_id) !== String(self.selectedRegionId)) {
                                    return false;
                                }
                                if (normQ !== '') {
                                    var rName = normalizeArabicText(self.$store.ui.regionNameById(c.region_id));
                                    var cName = normalizeArabicText(c.name || '');
                                    var cAddr = normalizeArabicText(c.address || '');
                                    var cPhone = toWesternDigits(c.phone || '');
                                    var cLocal = toWesternDigits(self.$store.ui.localPhone(c));
                                    return (
                                        cName.indexOf(normQ) !== -1 ||
                                        cAddr.indexOf(normQ) !== -1 ||
                                        cPhone.indexOf(normQ) !== -1 ||
                                        cLocal.indexOf(normQ) !== -1 ||
                                        rName.indexOf(normQ) !== -1
                                    );
                                }
                                return true;
                            });
                        },

                        storeUrl: function (customer) {
                            var id = typeof customer === 'object' ? customer.id : customer;
                            return this.statementBaseUrl + '/' + id;
                        },

                        formatMoney: formatMoney
                    };
                });

                Alpine.data('custodyScreen', function (config) {
                    function mapProductsToLines(productsList, fallbackItems) {
                        if (Array.isArray(productsList) && productsList.length > 0) {
                            return productsList.map(function (p) {
                                return {
                                    product_id: p.id,
                                    name: p.name,
                                    sku: p.sku || '',
                                    large_unit_name: p.large_unit_name || 'كرتون',
                                    small_unit_name: p.small_unit_name || 'باكت',
                                    units_per_carton: Number(p.units_per_carton) || 12,
                                    carton_price: Number(p.carton_price) || 0,
                                    small_unit_price: Number(p.small_unit_price) || 0,
                                    cartons_qty: 0,
                                    small_units_qty: 0
                                };
                            });
                        }

                        return (fallbackItems || []).map(function (item) {
                            return {
                                product_id: item.id,
                                name: item.name,
                                sku: '',
                                large_unit_name: 'كرتون',
                                small_unit_name: 'باكت',
                                units_per_carton: 12,
                                carton_price: Number(item.carton_price) || 0,
                                small_unit_price: Number(item.small_unit_price) || 500,
                                cartons_qty: 0,
                                small_units_qty: 0
                            };
                        });
                    }

                    var snap = window.JawasApi ? window.JawasApi.getBootstrap() : null;

                    return {
                        activeTab: 'receive',
                        clientUuid: window.JawasApi ? window.JawasApi.generateUuid() : '',
                        invoiceNumber: '',
                        paperTotal: '',
                        lines: mapProductsToLines(snap ? snap.products : [], config ? config.items : []),
                        photoFile: null,
                        photoPreview: null,
                        photoName: '',
                        submitting: false,
                        errorMessage: '',
                        lastSubmittedCustody: null,
                        custodiesHistory: [],
                        loadingHistory: false,

                        init: function () {
                            var self = this;

                            window.addEventListener('jawas:bootstrap-updated', function (e) {
                                if (e.detail && Array.isArray(e.detail.products)) {
                                    var hasTypedQty = self.lines.some(function (l) {
                                        return (Number(l.cartons_qty) || 0) > 0 || (Number(l.small_units_qty) || 0) > 0;
                                    });
                                    if (!hasTypedQty) {
                                        self.lines = mapProductsToLines(e.detail.products, []);
                                    }
                                }
                            });

                            window.addEventListener('jawas:outbox-synced', function () {
                                self.loadHistory();
                            });

                            if (window.JawasApi && window.JawasApi.getToken()) {
                                this.loadHistory();
                            }
                        },

                        get offlineCustodies() {
                            var syncedUuids = {};
                            this.custodiesHistory.forEach(function (c) {
                                if (c && c.client_uuid) {
                                    syncedUuids[c.client_uuid] = true;
                                }
                            });

                            return (this.$store.ui.outboxItems || [])
                                .filter(function (item) {
                                    return item.entity_type === 'custody' && !syncedUuids[item.client_uuid];
                                })
                                .map(function (item) {
                                    var meta = item.meta || {};
                                    var p = item.payload || {};
                                    return {
                                        id: 'offline_' + item.client_uuid,
                                        client_uuid: item.client_uuid,
                                        paper_invoice_number: meta.paper_invoice_number || p.paper_invoice_number || '—',
                                        paper_invoice_total: meta.paper_invoice_total != null ? meta.paper_invoice_total : (p.paper_invoice_total || 0),
                                        calculated_total: meta.calculated_total != null ? meta.calculated_total : (p.paper_invoice_total || 0),
                                        difference_amount: meta.difference_amount || 0,
                                        is_matched: Boolean(meta.is_matched),
                                        device_created_at: meta.device_created_at || p.device_created_at || item.created_at,
                                        items: Array.isArray(meta.items) ? meta.items : [],
                                        pending_sync: item.status === 'pending',
                                        sync_failed: item.status === 'failed',
                                        sync_error: item.error_message || null
                                    };
                                });
                        },

                        get combinedCustodiesHistory() {
                            return this.offlineCustodies.concat(this.custodiesHistory);
                        },

                        loadHistory: function () {
                            var self = this;
                            if (!window.JawasApi || !window.JawasApi.getToken()) {
                                return Promise.resolve();
                            }
                            if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                                return Promise.resolve();
                            }
                            this.loadingHistory = true;
                            return window.JawasApi.getCustodies().then(function (res) {
                                self.loadingHistory = false;
                                if (res.ok && Array.isArray(res.data)) {
                                    self.custodiesHistory = res.data;
                                }
                            });
                        },

                        handlePhotoUpload: function (event) {
                            var file = event.target.files && event.target.files[0];
                            if (!file) {
                                return;
                            }
                            if (this.photoPreview) {
                                try {
                                    URL.revokeObjectURL(this.photoPreview);
                                } catch (err) {}
                            }
                            this.photoFile = file;
                            this.photoPreview = URL.createObjectURL(file);
                            this.photoName = file.name || 'صورة الفاتورة الورقية';
                            this.errorMessage = '';
                            this.$store.ui.notify('تم إرفاق صورة الفاتورة الورقية بنجاح ✓', 'success');
                        },

                        lineTotal: function (line) {
                            var cartons = Math.max(0, parseInt(line.cartons_qty, 10) || 0);
                            var smallUnits = Math.max(0, parseInt(line.small_units_qty, 10) || 0);
                            return Math.round(((cartons * line.carton_price) + (smallUnits * line.small_unit_price)) * 100) / 100;
                        },

                        get selectedLines() {
                            return this.lines.filter(function (line) {
                                var cartons = Math.max(0, parseInt(line.cartons_qty, 10) || 0);
                                var smallUnits = Math.max(0, parseInt(line.small_units_qty, 10) || 0);
                                return (cartons + smallUnits) >= 1;
                            });
                        },

                        get itemsTotal() {
                            var self = this;
                            return this.lines.reduce(function (sum, line) {
                                return Math.round((sum + self.lineTotal(line)) * 100) / 100;
                            }, 0);
                        },

                        get paperTotalNumber() {
                            return Number(this.paperTotal) || 0;
                        },

                        get hasPaperTotal() {
                            return String(this.paperTotal).trim() !== '' && !isNaN(Number(this.paperTotal));
                        },

                        get difference() {
                            return Math.round((this.itemsTotal - this.paperTotalNumber) * 100) / 100;
                        },

                        get absDifference() {
                            return Math.abs(this.difference);
                        },

                        get isMatched() {
                            return this.hasPaperTotal && this.selectedLines.length > 0 && this.absDifference < 0.01;
                        },

                        resetCustodyForm: function () {
                            this.clientUuid = window.JawasApi.generateUuid();
                            this.invoiceNumber = '';
                            this.paperTotal = '';
                            this.lines.forEach(function (l) {
                                l.cartons_qty = 0;
                                l.small_units_qty = 0;
                            });
                            if (this.photoPreview) {
                                try {
                                    URL.revokeObjectURL(this.photoPreview);
                                } catch (err) {}
                            }
                            this.photoFile = null;
                            this.photoPreview = null;
                            this.photoName = '';
                        },

                        submitCustody: function () {
                            var self = this;
                            this.errorMessage = '';
                            this.lastSubmittedCustody = null;

                            if (!String(this.invoiceNumber || '').trim()) {
                                this.errorMessage = 'رقم الفاتورة الورقية مطلوب.';
                                window.scrollTo({ top: 0, behavior: 'smooth' });
                                return;
                            }

                            if (!this.hasPaperTotal || this.paperTotalNumber < 0) {
                                this.errorMessage = 'يرجى إدخال إجمالي الفاتورة الورقية بشكل صحيح.';
                                window.scrollTo({ top: 0, behavior: 'smooth' });
                                return;
                            }

                            if (this.selectedLines.length === 0) {
                                this.errorMessage = 'يجب إدخال كمية أكبر من صفر (كرتون أو وحدة صغرى) لصنف واحد على الأقل.';
                                window.scrollTo({ top: 0, behavior: 'smooth' });
                                return;
                            }

                            if (!this.photoFile) {
                                this.errorMessage = 'تصوير الفاتورة الورقية إجباري قبل اعتماد العهدة.';
                                window.scrollTo({ top: 0, behavior: 'smooth' });
                                return;
                            }

                            if (!this.clientUuid) {
                                this.clientUuid = window.JawasApi.generateUuid();
                            }

                            var normalizedPaperNumber = toWesternDigits(String(this.invoiceNumber).trim());
                            var deviceCreatedAt = window.JawasApi.nowTimestamp();

                            var itemsPayload = this.selectedLines.map(function (line) {
                                return {
                                    product_id: Number(line.product_id),
                                    cartons_qty: Math.max(0, parseInt(line.cartons_qty, 10) || 0),
                                    small_units_qty: Math.max(0, parseInt(line.small_units_qty, 10) || 0)
                                };
                            });

                            var displayItems = this.selectedLines.map(function (line, idx) {
                                var cartons = Math.max(0, parseInt(line.cartons_qty, 10) || 0);
                                var smallUnits = Math.max(0, parseInt(line.small_units_qty, 10) || 0);
                                var upc = Math.max(1, Number(line.units_per_carton) || 1);
                                return {
                                    id: 'offline_citem_' + idx + '_' + line.product_id,
                                    product_id: Number(line.product_id),
                                    product_name: line.name,
                                    cartons_qty: cartons,
                                    small_units_qty: smallUnits,
                                    units_per_carton_snapshot: upc,
                                    total_base_units: (cartons * upc) + smallUnits,
                                    line_total: self.lineTotal(line)
                                };
                            });

                            var metaSnapshot = {
                                title: 'عهدة فاتورة #' + normalizedPaperNumber,
                                paper_invoice_number: normalizedPaperNumber,
                                paper_invoice_total: this.paperTotalNumber,
                                calculated_total: this.itemsTotal,
                                difference_amount: this.difference,
                                is_matched: this.isMatched,
                                device_created_at: deviceCreatedAt,
                                items: displayItems
                            };

                            function queueCustodyOffline() {
                                if (!window.JawasOffline) {
                                    self.submitting = false;
                                    self.errorMessage = 'تعذر حفظ العهدة محلياً.';
                                    return;
                                }

                                window.JawasOffline.fileToCompressedBase64(self.photoFile, 1280, 0.78)
                                    .then(function (compressedBase64) {
                                        var jsonPayload = {
                                            client_uuid: self.clientUuid,
                                            paper_invoice_number: normalizedPaperNumber,
                                            paper_invoice_total: self.paperTotalNumber,
                                            device_created_at: deviceCreatedAt,
                                            paper_photo_base64: compressedBase64,
                                            items: itemsPayload
                                        };

                                        return window.JawasOffline.enqueue('custody', self.clientUuid, jsonPayload, metaSnapshot);
                                    })
                                    .then(function () {
                                        self.submitting = false;
                                        self.$store.ui.applyOptimisticCustodyStock(displayItems);
                                        self.$store.ui.reloadOutbox();
                                        self.lastSubmittedCustody = Object.assign(
                                            { id: 'offline_' + self.clientUuid, pending_sync: true },
                                            metaSnapshot
                                        );
                                        self.resetCustodyForm();
                                        self.$store.ui.notify(
                                            'تم حفظ العهدة #' + normalizedPaperNumber + ' محلياً وتحديث جرد السيارة — ستتم المزامنة تلقائياً عند عودة الإنترنت',
                                            'warning'
                                        );
                                    })
                                    .catch(function () {
                                        self.submitting = false;
                                        self.errorMessage = 'تعذر ضغط وحفظ صورة الفاتورة محلياً.';
                                    });
                            }

                            this.submitting = true;

                            if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                                queueCustodyOffline();
                                return;
                            }

                            var formData = new FormData();
                            formData.append('client_uuid', this.clientUuid);
                            formData.append('paper_invoice_number', normalizedPaperNumber);
                            formData.append('paper_invoice_total', String(this.paperTotalNumber));
                            formData.append('device_created_at', deviceCreatedAt);
                            formData.append('items', JSON.stringify(itemsPayload));
                            formData.append('paper_photo', this.photoFile);

                            window.JawasApi.createCustody(formData).then(function (res) {
                                if (!res.ok && res.isNetworkError) {
                                    queueCustodyOffline();
                                    return;
                                }

                                self.submitting = false;

                                if (!res.ok) {
                                    self.errorMessage = res.message;
                                    window.scrollTo({ top: 0, behavior: 'smooth' });
                                    return;
                                }

                                self.lastSubmittedCustody = res.data;

                                if (res.data && res.data.is_matched) {
                                    self.$store.ui.notify(
                                        'تم اعتماد وقفل العهدة #' + res.data.paper_invoice_number + ' (مطابقة للفاتورة الورقية) ✓',
                                        'success'
                                    );
                                } else {
                                    self.$store.ui.notify(
                                        'تم اعتماد العهدة #' + (res.data ? res.data.paper_invoice_number : '') + ' مع تسجيل فارق للمراجعة.',
                                        'warning'
                                    );
                                }

                                self.resetCustodyForm();
                                self.$store.ui.refreshData(true);
                                self.loadHistory();
                            });
                        },

                        formatCustodyItemUnits: function (item) {
                            var prod = this.$store.ui.productById(item.product_id);
                            var largeName = (prod && prod.large_unit_name) || 'كرتون';
                            var smallName = (prod && prod.small_unit_name) || 'باكت';
                            var parts = [];
                            if (Number(item.cartons_qty) > 0) {
                                parts.push(item.cartons_qty + ' ' + largeName);
                            }
                            if (Number(item.small_units_qty) > 0) {
                                parts.push(item.small_units_qty + ' ' + smallName);
                            }
                            return parts.length > 0 ? parts.join(' و ') : ('0 ' + largeName);
                        },

                        formatDateLabel: function (isoStr) {
                            if (!isoStr) {
                                return '';
                            }
                            try {
                                var d = new Date(String(isoStr).replace(' ', 'T'));
                                return d.toLocaleString('ar-YE', {
                                    month: 'short',
                                    day: 'numeric',
                                    hour: '2-digit',
                                    minute: '2-digit'
                                });
                            } catch (err) {
                                return isoStr;
                            }
                        },

                        formatMoney: formatMoney
                    };
                });

                Alpine.data('inventoryScreen', function (config) {
                    return {
                        activeTab: (config && config.activeTab) || 'stock',
                        phase3Message: PHASE3_MSG,

                        reprintInvoice: function () {
                            this.$store.ui.showPhase3Notice();
                        },

                        unitBreakdownLabel: function (stock) {
                            var prod = this.$store.ui.productById(stock.product_id);
                            var largeName = (prod && prod.large_unit_name) || 'كرتون';
                            var smallName = (prod && prod.small_unit_name) || 'باكت';
                            return (Number(stock.cartons) || 0) + ' ' + largeName + ' • ' + (Number(stock.packets) || 0) + ' ' + smallName;
                        },

                        formatMoney: formatMoney
                    };
                });

                Alpine.data('statementScreen', function (config) {
                    return {
                        fallbackStore: config.store,
                        statement: config.statement,
                        phase3Message: PHASE3_MSG,

                        get liveCustomer() {
                            var rawPathSegments = window.location.pathname.split('/');
                            var lastSeg = decodeURIComponent(rawPathSegments[rawPathSegments.length - 1] || '');
                            var fallbackId = this.fallbackStore.id;

                            return this.$store.ui.mergedCustomers.find(function (c) {
                                if (lastSeg && String(c.id) === lastSeg) {
                                    return true;
                                }
                                return Number(c.id) === Number(fallbackId);
                            }) || null;
                        },

                        get customerName() {
                            return this.liveCustomer ? this.liveCustomer.name : this.fallbackStore.name;
                        },

                        get customerPhoneLocal() {
                            var target = this.liveCustomer || this.fallbackStore;
                            var local = this.$store.ui.localPhone(target);
                            return local || '—';
                        },

                        get customerWhatsappPhone() {
                            var raw = this.liveCustomer ? this.liveCustomer.phone : this.fallbackStore.phone;
                            if (!raw) {
                                return '';
                            }
                            return (window.JawasApi ? window.JawasApi.normalizeYemeniPhone(raw) : raw) || '';
                        },

                        get customerRegionLabel() {
                            if (this.liveCustomer) {
                                return this.$store.ui.regionNameById(this.liveCustomer.region_id);
                            }
                            return this.fallbackStore.region || '';
                        },

                        get customerAddress() {
                            if (this.liveCustomer) {
                                return this.liveCustomer.address || '';
                            }
                            return this.fallbackStore.address || '';
                        },

                        get balance() {
                            return this.liveCustomer
                                ? (Number(this.liveCustomer.current_balance) || 0)
                                : (Number(this.statement.balance) || 0);
                        },

                        get totalPurchases() {
                            return Number(this.statement.total_purchases) || 0;
                        },

                        get totalPayments() {
                            return Number(this.statement.total_payments) || 0;
                        },

                        shareWhatsApp: function () {
                            var phone = String(this.customerWhatsappPhone || '').replace(/[^0-9]/g, '');
                            var msg =
                                'كشف حساب — شركة جواس\n' +
                                'العميل: ' + this.customerName + '\n' +
                                'الرصيد المتبقي عليه: ' + formatMoney(this.balance) + ' ر.ي';
                            window.open('https://wa.me/' + phone + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
                        },

                        printStatement: function () {
                            this.$store.ui.showPhase3Notice();
                        },

                        formatMoney: formatMoney
                    };
                });

                Alpine.data('paymentModal', function () {
                    return {
                        amount: '',
                        note: '',

                        submitPayment: function () {
                            this.$store.ui.showPhase3Notice();
                        }
                    };
                });

                Alpine.data('posScreen', function (config) {
                    function buildPosCategories(apiCategories, fallbackCategories) {
                        if (Array.isArray(apiCategories) && apiCategories.length > 0) {
                            return apiCategories.map(function (c) {
                                return {
                                    id: String(c.id),
                                    name: c.name
                                };
                            });
                        }

                        return (fallbackCategories || [])
                            .filter(function (name) {
                                return name !== 'الكل';
                            })
                            .map(function (name) {
                                return {
                                    id: String(name),
                                    name: String(name)
                                };
                            });
                    }

                    function buildPosProducts(apiProducts, apiVanStocks, apiCategories, fallbackProducts, previousSelectionMap) {
                        var prevMap = previousSelectionMap || {};

                        if (!Array.isArray(apiProducts) || apiProducts.length === 0) {
                            return (fallbackProducts || []).map(function (fp, index) {
                                var prev = prevMap[fp.id] || null;
                                var availBase = fp.available_base_units != null ? Number(fp.available_base_units) : 48;
                                return {
                                    id: fp.id,
                                    sku: fp.sku || ('SKU-' + fp.id),
                                    name: fp.name,
                                    norm_search: normalizeArabicText((fp.name || '') + ' ' + (fp.sku || '')),
                                    category_id: String(fp.category || 'الكل'),
                                    category_name: fp.category || 'الكل',
                                    available_base_units: availBase,
                                    units_per_carton: Math.max(1, Number(fp.units_per_carton) || 12),
                                    stock_badge: fp.stock_badge || 'متوفر',
                                    large_unit_name: fp.large_unit_name || 'كرتون',
                                    small_unit_name: fp.small_unit_name || 'باكت',
                                    carton_price: Number(fp.carton_price) || 0,
                                    small_unit_price: Number(fp.small_unit_price != null ? fp.small_unit_price : fp.packet_price) || 0,
                                    has_clearance: Boolean(fp.has_clearance),
                                    clearance_price: Number(fp.clearance_price) || 0,
                                    clearance_label: fp.clearance_label || '',
                                    is_top_seller: fp.is_top_seller !== undefined ? Boolean(fp.is_top_seller) : index < 12,
                                    cartons_qty: prev ? prev.cartons_qty : (Number(fp.cartons_qty) || 0),
                                    small_units_qty: prev ? prev.small_units_qty : (Number(fp.small_units_qty) || 0),
                                    use_clearance: prev ? prev.use_clearance : Boolean(fp.use_clearance)
                                };
                            });
                        }

                        var stockByProduct = {};
                        (apiVanStocks || []).forEach(function (s) {
                            stockByProduct[Number(s.product_id)] = s;
                        });

                        var catById = {};
                        (apiCategories || []).forEach(function (c) {
                            catById[Number(c.id)] = c;
                        });

                        // Identify top frequent / stocked products (up to 15 items)
                        var rankedIds = apiProducts
                            .slice()
                            .sort(function (a, b) {
                                var sa = stockByProduct[Number(a.id)] ? (Number(stockByProduct[Number(a.id)].quantity_base_units) || 0) : 0;
                                var sb = stockByProduct[Number(b.id)] ? (Number(stockByProduct[Number(b.id)].quantity_base_units) || 0) : 0;
                                if (sb !== sa) {
                                    return sb - sa;
                                }
                                return Number(a.id) - Number(b.id);
                            })
                            .slice(0, 15)
                            .map(function (p) {
                                return Number(p.id);
                            });

                        var topSet = {};
                        rankedIds.forEach(function (id) {
                            topSet[id] = true;
                        });

                        return apiProducts.map(function (p) {
                            var cat = catById[Number(p.category_id)] || null;
                            var stock = stockByProduct[Number(p.id)] || null;
                            var upc = Math.max(1, Number(p.units_per_carton) || 1);
                            var availBase = stock ? Math.max(0, Number(stock.quantity_base_units) || 0) : 0;
                            var largeName = p.large_unit_name || 'كرتون';
                            var smallName = p.small_unit_name || 'باكت';

                            var activeDiscounts = Array.isArray(p.clearance_discounts)
                                ? p.clearance_discounts.filter(function (d) {
                                    return d && (d.remaining_base_units === undefined || Number(d.remaining_base_units) > 0);
                                })
                                : [];
                            var discount = activeDiscounts.length > 0 ? activeDiscounts[0] : null;
                            var prev = prevMap[p.id] || null;
                            var prevCartons = prev ? prev.cartons_qty : 0;

                            return {
                                id: p.id,
                                sku: p.sku || '',
                                name: p.name,
                                norm_search: normalizeArabicText((p.name || '') + ' ' + (p.sku || '')),
                                category_id: String(p.category_id || ''),
                                category_name: cat ? cat.name : 'أصناف عامة',
                                available_base_units: availBase,
                                units_per_carton: upc,
                                stock_badge: availBase > 0
                                    ? (stock && stock.formatted ? stock.formatted : formatStockArabic(availBase, upc, largeName, smallName))
                                    : 'نفد (0)',
                                large_unit_name: largeName,
                                small_unit_name: smallName,
                                carton_price: Number(p.carton_price) || 0,
                                small_unit_price: Number(p.small_unit_price) || 0,
                                has_clearance: Boolean(discount),
                                clearance_price: discount ? (Number(discount.clearance_carton_price) || 0) : 0,
                                clearance_remaining_base_units: discount ? (Number(discount.remaining_base_units) || 0) : 0,
                                clearance_label: discount
                                    ? ('تطبيق سعر التصفية (' + formatMoney(discount.clearance_carton_price) + ' ر.ي / ' + largeName + ')')
                                    : '',
                                is_top_seller: Boolean(topSet[Number(p.id)]),
                                cartons_qty: prevCartons,
                                small_units_qty: prev ? prev.small_units_qty : 0,
                                use_clearance: Boolean(discount && prev && prev.use_clearance && prevCartons > 0)
                            };
                        });
                    }

                    var snap = window.JawasApi ? window.JawasApi.getBootstrap() : null;

                    return {
                        fallbackStores: config.stores || [],
                        selectedStoreId: String(config.activeStoreId || 1),
                        inVanOnly: true,
                        quickTab: 'all',
                        activeCategoryId: 'all',
                        searchQuery: '',
                        expandedProductId: null,
                        categoryPills: buildPosCategories(snap ? snap.categories : [], config.categories),
                        products: buildPosProducts(
                            snap ? snap.products : [],
                            snap ? snap.van_stocks : [],
                            snap ? snap.categories : [],
                            config.products,
                            null
                        ),
                        paymentMode: 'cash',
                        paidAmount: 0,
                        phase3Message: PHASE3_MSG,

                        init: function () {
                            var self = this;

                            // Ensure selectedStoreId points to an existing customer when live customers exist
                            this.ensureValidSelectedStore();
                            this.paidAmount = this.cartTotal;

                            window.addEventListener('jawas:bootstrap-updated', function (e) {
                                if (!e.detail) {
                                    return;
                                }
                                var prevMap = {};
                                self.products.forEach(function (p) {
                                    prevMap[p.id] = {
                                        cartons_qty: self.cartonsQty(p),
                                        small_units_qty: self.smallUnitsQty(p),
                                        use_clearance: Boolean(p.use_clearance)
                                    };
                                });

                                self.categoryPills = buildPosCategories(e.detail.categories, config.categories);
                                if (Array.isArray(e.detail.products) && e.detail.products.length > 0) {
                                    self.products = buildPosProducts(
                                        e.detail.products,
                                        e.detail.van_stocks,
                                        e.detail.categories,
                                        config.products,
                                        prevMap
                                    );
                                    self.syncPaidWithMode();
                                }
                                self.ensureValidSelectedStore();
                            });

                            window.addEventListener('jawas:customer-saved', function (e) {
                                if (e.detail && e.detail.id !== undefined) {
                                    self.selectedStoreId = String(e.detail.id);
                                }
                            });
                        },

                        get stores() {
                            var live = this.$store.ui.mergedCustomers;
                            return Array.isArray(live) && live.length > 0 ? live : this.fallbackStores;
                        },

                        ensureValidSelectedStore: function () {
                            var list = this.stores;
                            if (!Array.isArray(list) || list.length === 0) {
                                return;
                            }
                            var target = String(this.selectedStoreId);
                            var exists = list.some(function (s) {
                                return String(s.id) === target;
                            });
                            if (!exists) {
                                this.selectedStoreId = String(list[0].id);
                            }
                        },

                        get selectedStore() {
                            var target = String(this.selectedStoreId);
                            return this.stores.find(function (s) {
                                return String(s.id) === target;
                            }) || this.stores[0] || null;
                        },

                        get selectedStoreMetaLabel() {
                            var st = this.selectedStore;
                            if (!st) {
                                return '';
                            }
                            var region = st.region || this.$store.ui.regionNameById(st.region_id);
                            var parts = [];
                            if (region && region !== 'غير محدد') {
                                parts.push(region);
                            }
                            if (st.address) {
                                parts.push(st.address);
                            }
                            return parts.join(' • ');
                        },

                        get selectedStorePhoneLocal() {
                            return this.$store.ui.localPhone(this.selectedStore);
                        },

                        storeOptionLabel: function (store) {
                            var localPh = this.$store.ui.localPhone(store);
                            var suffix = localPh ? (' (' + localPh + ')') : '';
                            var syncTag = store.pending_sync ? ' [بانتظار المزامنة]' : '';
                            return store.name + suffix + syncTag;
                        },

                        clearSearch: function () {
                            this.searchQuery = '';
                        },

                        selectQuickTab: function (tab) {
                            this.quickTab = tab;
                            if (tab !== 'all') {
                                this.activeCategoryId = 'all';
                            }
                        },

                        selectCategory: function (catId) {
                            this.quickTab = 'all';
                            this.activeCategoryId = String(catId);
                        },

                        toggleAccordion: function (productId) {
                            this.expandedProductId = this.expandedProductId === productId ? null : productId;
                        },

                        cartonsQty: function (product) {
                            return Math.max(0, parseInt(product.cartons_qty, 10) || 0);
                        },

                        smallUnitsQty: function (product) {
                            return Math.max(0, parseInt(product.small_units_qty, 10) || 0);
                        },

                        isProductSelected: function (product) {
                            return (this.cartonsQty(product) + this.smallUnitsQty(product)) > 0;
                        },

                        requestedBaseUnits: function (product) {
                            return (this.cartonsQty(product) * (Number(product.units_per_carton) || 1)) + this.smallUnitsQty(product);
                        },

                        exceedsVanStock: function (product) {
                            return this.requestedBaseUnits(product) > (Number(product.available_base_units) || 0);
                        },

                        canIncrementCarton: function (product) {
                            var upc = Math.max(1, Number(product.units_per_carton) || 1);
                            return (this.requestedBaseUnits(product) + upc) <= (Number(product.available_base_units) || 0);
                        },

                        canIncrementSmall: function (product) {
                            return (this.requestedBaseUnits(product) + 1) <= (Number(product.available_base_units) || 0);
                        },

                        selectionSummaryBadge: function (product) {
                            var c = this.cartonsQty(product);
                            var s = this.smallUnitsQty(product);
                            var parts = [];
                            if (c > 0) {
                                parts.push(c + ' ' + product.large_unit_name);
                            }
                            if (s > 0) {
                                parts.push(s + ' ' + product.small_unit_name);
                            }
                            return parts.join(' + ');
                        },

                        effectiveCartonPrice: function (product) {
                            if (product.has_clearance && product.use_clearance && this.cartonsQty(product) > 0) {
                                return Number(product.clearance_price) || 0;
                            }
                            return Number(product.carton_price) || 0;
                        },

                        lineTotal: function (product) {
                            var cTotal = this.cartonsQty(product) * this.effectiveCartonPrice(product);
                            var sTotal = this.smallUnitsQty(product) * (Number(product.small_unit_price) || 0);
                            return Math.round((cTotal + sTotal) * 100) / 100;
                        },

                        incrementCarton: function (product) {
                            if (!this.canIncrementCarton(product)) {
                                this.$store.ui.notify('الكمية المطلوبة تتجاوز مخزون السيارة المتاح (' + product.stock_badge + ')', 'warning');
                                return;
                            }
                            product.cartons_qty = this.cartonsQty(product) + 1;
                            this.syncPaidWithMode();
                        },

                        decrementCarton: function (product) {
                            var next = Math.max(0, this.cartonsQty(product) - 1);
                            product.cartons_qty = next;
                            if (next === 0) {
                                product.use_clearance = false;
                            }
                            this.syncPaidWithMode();
                        },

                        onCartonInput: function (product) {
                            var parsed = Math.max(0, parseInt(toWesternDigits(product.cartons_qty), 10) || 0);
                            product.cartons_qty = parsed;
                            if (parsed === 0) {
                                product.use_clearance = false;
                            }
                            this.syncPaidWithMode();
                        },

                        incrementSmall: function (product) {
                            if (!this.canIncrementSmall(product)) {
                                this.$store.ui.notify('الكمية المطلوبة تتجاوز مخزون السيارة المتاح (' + product.stock_badge + ')', 'warning');
                                return;
                            }
                            product.small_units_qty = this.smallUnitsQty(product) + 1;
                            this.syncPaidWithMode();
                        },

                        decrementSmall: function (product) {
                            product.small_units_qty = Math.max(0, this.smallUnitsQty(product) - 1);
                            this.syncPaidWithMode();
                        },

                        onSmallInput: function (product) {
                            product.small_units_qty = Math.max(0, parseInt(toWesternDigits(product.small_units_qty), 10) || 0);
                            this.syncPaidWithMode();
                        },

                        clearProductSelection: function (product) {
                            product.cartons_qty = 0;
                            product.small_units_qty = 0;
                            product.use_clearance = false;
                            this.syncPaidWithMode();
                        },

                        toggleClearance: function (product) {
                            if (!product.has_clearance) {
                                return;
                            }
                            if (this.cartonsQty(product) <= 0) {
                                product.use_clearance = false;
                                this.$store.ui.notify('سعر التصفية يطبق على الكراتين فقط — أضف كرتوناً واحداً على الأقل أولاً.', 'warning');
                                return;
                            }
                            product.use_clearance = !product.use_clearance;
                            this.syncPaidWithMode();
                        },

                        get selectedItemsCount() {
                            var self = this;
                            return this.products.filter(function (p) {
                                return self.isProductSelected(p);
                            }).length;
                        },

                        get hasAnyStockOverflow() {
                            var self = this;
                            return this.products.some(function (p) {
                                return self.exceedsVanStock(p);
                            });
                        },

                        get filteredProducts() {
                            var self = this;
                            var normQ = normalizeArabicText(this.searchQuery || '');

                            return this.products.filter(function (product) {
                                if (self.quickTab === 'cart') {
                                    if (!self.isProductSelected(product)) {
                                        return false;
                                    }
                                    if (normQ !== '' && product.norm_search.indexOf(normQ) === -1) {
                                        return false;
                                    }
                                    return true;
                                }

                                if (self.inVanOnly && (Number(product.available_base_units) || 0) <= 0 && !self.isProductSelected(product)) {
                                    return false;
                                }

                                if (self.quickTab === 'top' && !product.is_top_seller) {
                                    return false;
                                }

                                if (self.activeCategoryId !== 'all' && String(product.category_id) !== String(self.activeCategoryId)) {
                                    return false;
                                }

                                if (normQ !== '' && product.norm_search.indexOf(normQ) === -1) {
                                    return false;
                                }

                                return true;
                            });
                        },

                        get cartTotal() {
                            var self = this;
                            return this.products.reduce(function (sum, product) {
                                return Math.round((sum + self.lineTotal(product)) * 100) / 100;
                            }, 0);
                        },

                        syncPaidWithMode: function () {
                            if (this.paymentMode === 'cash') {
                                this.paidAmount = this.cartTotal;
                            } else if (this.paymentMode === 'credit') {
                                this.paidAmount = 0;
                            }
                        },

                        setPaymentMode: function (mode) {
                            this.paymentMode = mode;
                            if (mode === 'cash') {
                                this.paidAmount = this.cartTotal;
                            } else {
                                this.paidAmount = 0;
                            }
                        },

                        onPaidInput: function () {
                            var paid = Number(this.paidAmount) || 0;
                            if (paid <= 0 && this.cartTotal > 0) {
                                this.paymentMode = 'credit';
                            } else if (paid >= this.cartTotal && this.cartTotal > 0) {
                                this.paymentMode = 'cash';
                            } else {
                                this.paymentMode = 'partial';
                            }
                        },

                        get remainingCredit() {
                            var paid = Math.max(0, Number(this.paidAmount) || 0);
                            return Math.max(0, Math.round((this.cartTotal - paid) * 100) / 100);
                        },

                        submitInvoice: function () {
                            if (this.hasAnyStockOverflow) {
                                this.$store.ui.notify('توجد أصناف تتجاوز الكمية المتوفرة في السيارة — يرجى تعديلها أولاً.', 'danger');
                                return;
                            }
                            this.$store.ui.showPhase3Notice();
                        },

                        formatMoney: formatMoney
                    };
                });
            });
        })();
    </script>
</body>
</html>
