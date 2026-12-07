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
        $distributorCssVersion = is_file($distributorCssPath) ? filemtime($distributorCssPath) : time();
        $jawasApiJsVersion = is_file($jawasApiJsPath) ? filemtime($jawasApiJsPath) : time();
    @endphp
    <link rel="stylesheet" href="{{ asset('assets/css/distributor.css') }}?v={{ $distributorCssVersion }}">
    <script src="{{ asset('js/jawas-api.js') }}?v={{ $jawasApiJsVersion }}"></script>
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

            function normalizeArabicSearch(text) {
                return String(text || '')
                    .trim()
                    .replace(/^(بقالة|سوبر\s*ماركت|تموينات|محلات|متجر)\s+/u, '')
                    .replace(/[أإآ]/g, 'ا')
                    .replace(/ة/g, 'ه')
                    .replace(/\s+/g, ' ')
                    .toLowerCase();
            }

            document.addEventListener('alpine:init', function () {
                var cachedSnap = window.JawasApi ? window.JawasApi.getBootstrap() : null;

                Alpine.store('ui', {
                    drawerOpen: false,
                    addStoreOpen: false,
                    paymentModalOpen: false,
                    isDark: document.documentElement.classList.contains('dark'),
                    hasApiSession: Boolean(window.JawasApi && window.JawasApi.getToken()),
                    bootstrapLoaded: Boolean(cachedSnap),
                    syncing: false,
                    loggingOut: false,
                    lastSyncTime: window.JawasApi ? window.JawasApi.getLastSyncLabel() : 'الآن',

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
                        phone: '',
                        region_id: '',
                        submitting: false,
                        errorMessage: ''
                    },

                    init: function () {
                        var self = this;

                        window.addEventListener('jawas:bootstrap-updated', function (e) {
                            self.applyBootstrap(e.detail);
                        });

                        if (this.regions.length > 0 && !this.newStore.region_id) {
                            this.newStore.region_id = String(
                                (this.distributor && this.distributor.region_id) || this.regions[0].id
                            );
                        }

                        if (window.JawasApi && window.JawasApi.getToken() && window.location.pathname !== window.JawasApi.LOGIN_PATH) {
                            this.refreshData(true);
                        }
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
                        }, 3400);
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
                        this.syncing = true;
                        return window.JawasApi.refreshBootstrap().then(function (res) {
                            self.syncing = false;
                            if (res.ok && res.data) {
                                self.applyBootstrap(res.data);
                                if (!silent) {
                                    self.drawerOpen = false;
                                    self.notify('تم تحديث البيانات من الخادم بنجاح ✓', 'success');
                                }
                            } else if (!silent && res.status !== 401) {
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

                    get duplicateCustomerWarning() {
                        var rawName = (this.newStore.name || '').trim();
                        var rawPhone = String(this.newStore.phone || '').replace(/[^0-9]/g, '');
                        var regionId = Number(this.newStore.region_id) || 0;

                        if (rawName.length < 3 && rawPhone.length < 7) {
                            return '';
                        }

                        var normTyped = normalizeArabicSearch(rawName);

                        var match = this.customers.find(function (c) {
                            var sameRegion = !regionId || Number(c.region_id) === regionId;
                            if (!sameRegion) {
                                return false;
                            }

                            var existingPhone = String(c.phone || '').replace(/[^0-9]/g, '');
                            if (rawPhone.length >= 7 && existingPhone && existingPhone.indexOf(rawPhone) !== -1) {
                                return true;
                            }

                            if (normTyped.length >= 3) {
                                var normExisting = normalizeArabicSearch(c.name);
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
                        if (!this.newStore.region_id) {
                            this.newStore.errorMessage = 'يرجى اختيار المنطقة / خط السير.';
                            return;
                        }
                        if (!this.newStore.client_uuid) {
                            this.newStore.client_uuid = window.JawasApi.generateUuid();
                        }

                        this.newStore.submitting = true;
                        this.newStore.errorMessage = '';

                        window.JawasApi.createCustomer({
                            client_uuid: this.newStore.client_uuid,
                            name: name,
                            phone: (this.newStore.phone || '').trim() || null,
                            region_id: Number(this.newStore.region_id),
                            device_created_at: window.JawasApi.nowTimestamp()
                        }).then(function (res) {
                            self.newStore.submitting = false;

                            if (!res.ok) {
                                self.newStore.errorMessage = res.message;
                                self.notify(res.message, 'danger');
                                return;
                            }

                            window.dispatchEvent(new CustomEvent('jawas:customer-saved', { detail: res.data }));

                            self.newStore.client_uuid = window.JawasApi.generateUuid();
                            self.newStore.name = '';
                            self.newStore.phone = '';
                            self.newStore.errorMessage = '';
                            self.addStoreOpen = false;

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
                                var idx = self.apiCustomers.findIndex(function (c) {
                                    return Number(c.id) === Number(e.detail.id) || c.client_uuid === e.detail.client_uuid;
                                });
                                if (idx >= 0) {
                                    self.apiCustomers.splice(idx, 1, e.detail);
                                } else {
                                    self.apiCustomers.unshift(e.detail);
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

                        get filteredApiCustomers() {
                            var self = this;
                            var q = String(this.searchQuery || '').trim();

                            return this.apiCustomers.filter(function (c) {
                                if (self.hasDebtOnly && (Number(c.current_balance) || 0) <= 0) {
                                    return false;
                                }
                                if (self.selectedRegionId && String(c.region_id) !== String(self.selectedRegionId)) {
                                    return false;
                                }
                                if (q !== '') {
                                    var rName = self.$store.ui.regionNameById(c.region_id);
                                    return (
                                        String(c.name || '').indexOf(q) !== -1 ||
                                        String(c.phone || '').indexOf(q) !== -1 ||
                                        rName.indexOf(q) !== -1
                                    );
                                }
                                return true;
                            });
                        },

                        storeUrl: function (id) {
                            return this.statementBaseUrl + '/' + id;
                        },

                        formatLastTx: function (isoString) {
                            if (!isoString) {
                                return 'بدون حركات سابقة';
                            }
                            try {
                                var d = new Date(isoString);
                                return 'آخر حركة ' + d.toLocaleDateString('ar-YE');
                            } catch (err) {
                                return 'محدّث';
                            }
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

                            if (window.JawasApi && window.JawasApi.getToken()) {
                                this.loadHistory();
                            }
                        },

                        loadHistory: function () {
                            var self = this;
                            if (!window.JawasApi || !window.JawasApi.getToken()) {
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

                        submitCustody: function () {
                            var self = this;
                            this.errorMessage = '';
                            this.lastSubmittedCustody = null;

                            if (!String(this.invoiceNumber || '').trim()) {
                                this.errorMessage = 'رقم الفاتورة الورقية مطلوب.';
                                this.$store.ui.notify(this.errorMessage, 'warning');
                                return;
                            }

                            if (!this.hasPaperTotal || this.paperTotalNumber < 0) {
                                this.errorMessage = 'يرجى إدخال إجمالي الفاتورة الورقية بشكل صحيح.';
                                this.$store.ui.notify(this.errorMessage, 'warning');
                                return;
                            }

                            if (this.selectedLines.length === 0) {
                                this.errorMessage = 'يجب إدخال كمية أكبر من صفر (كرتون أو وحدة صغرى) لصنف واحد على الأقل.';
                                this.$store.ui.notify(this.errorMessage, 'warning');
                                return;
                            }

                            if (!this.photoFile) {
                                this.errorMessage = 'تصوير الفاتورة الورقية إجباري قبل اعتماد العهدة.';
                                this.$store.ui.notify(this.errorMessage, 'warning');
                                return;
                            }

                            if (!this.clientUuid) {
                                this.clientUuid = window.JawasApi.generateUuid();
                            }

                            var itemsPayload = this.selectedLines.map(function (line) {
                                return {
                                    product_id: Number(line.product_id),
                                    cartons_qty: Math.max(0, parseInt(line.cartons_qty, 10) || 0),
                                    small_units_qty: Math.max(0, parseInt(line.small_units_qty, 10) || 0)
                                };
                            });

                            var formData = new FormData();
                            formData.append('client_uuid', this.clientUuid);
                            formData.append('paper_invoice_number', String(this.invoiceNumber).trim());
                            formData.append('paper_invoice_total', String(this.paperTotalNumber));
                            formData.append('device_created_at', window.JawasApi.nowTimestamp());
                            formData.append('items', JSON.stringify(itemsPayload));
                            formData.append('paper_photo', this.photoFile);

                            this.submitting = true;

                            window.JawasApi.createCustody(formData).then(function (res) {
                                self.submitting = false;

                                if (!res.ok) {
                                    self.errorMessage = res.message;
                                    self.$store.ui.notify(res.message, 'danger');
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

                                // Rotate UUID for next custody and reset form
                                self.clientUuid = window.JawasApi.generateUuid();
                                self.invoiceNumber = '';
                                self.paperTotal = '';
                                self.lines.forEach(function (l) {
                                    l.cartons_qty = 0;
                                    l.small_units_qty = 0;
                                });
                                if (self.photoPreview) {
                                    try {
                                        URL.revokeObjectURL(self.photoPreview);
                                    } catch (err) {}
                                }
                                self.photoFile = null;
                                self.photoPreview = null;
                                self.photoName = '';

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
                                var d = new Date(isoStr);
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
                            var id = Number(this.fallbackStore.id);
                            return this.$store.ui.customers.find(function (c) {
                                return Number(c.id) === id;
                            }) || null;
                        },

                        get customerName() {
                            return this.liveCustomer ? this.liveCustomer.name : this.fallbackStore.name;
                        },

                        get customerPhone() {
                            return this.liveCustomer ? (this.liveCustomer.phone || '—') : this.fallbackStore.phone;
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
                            var phone = String(this.customerPhone || '').replace(/[^0-9]/g, '');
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
                    function buildPosProducts(apiProducts, apiVanStocks, apiCategories, fallbackProducts) {
                        if (!Array.isArray(apiProducts) || apiProducts.length === 0) {
                            return fallbackProducts || [];
                        }

                        return apiProducts.map(function (p, index) {
                            var cat = (apiCategories || []).find(function (c) {
                                return Number(c.id) === Number(p.category_id);
                            });
                            var stock = (apiVanStocks || []).find(function (s) {
                                return Number(s.product_id) === Number(p.id);
                            });
                            var discount = Array.isArray(p.clearance_discounts) && p.clearance_discounts.length > 0
                                ? p.clearance_discounts[0]
                                : null;

                            return {
                                id: p.id,
                                name: p.name,
                                category: cat ? cat.name : 'الكل',
                                stock_badge: stock ? ('باقي ' + stock.formatted) : ('0 ' + (p.large_unit_name || 'كرتون')),
                                large_unit_name: p.large_unit_name || 'كرتون',
                                small_unit_name: p.small_unit_name || 'باكت',
                                carton_price: Number(p.carton_price) || 0,
                                packet_price: Number(p.small_unit_price) || 0,
                                has_clearance: Boolean(discount),
                                clearance_price: discount ? (Number(discount.clearance_carton_price) || 0) : 0,
                                clearance_label: discount
                                    ? ('تطبيق سعر التصفية (' + formatMoney(discount.clearance_carton_price) + ' ر.ي)')
                                    : '',
                                unit: 'carton',
                                use_clearance: false,
                                qty: index === 0 ? 1 : 0
                            };
                        });
                    }

                    var snap = window.JawasApi ? window.JawasApi.getBootstrap() : null;

                    return {
                        stores: snap && Array.isArray(snap.customers) && snap.customers.length > 0
                            ? snap.customers
                            : (config.stores || []),
                        selectedStoreId: config.activeStoreId || 1,
                        activeCategory: 'الكل',
                        searchQuery: '',
                        products: buildPosProducts(
                            snap ? snap.products : [],
                            snap ? snap.van_stocks : [],
                            snap ? snap.categories : [],
                            config.products
                        ),
                        paymentMode: 'cash',
                        paidAmount: 0,
                        phase3Message: PHASE3_MSG,

                        init: function () {
                            var self = this;
                            this.paidAmount = this.cartTotal;

                            window.addEventListener('jawas:bootstrap-updated', function (e) {
                                if (!e.detail) {
                                    return;
                                }
                                if (Array.isArray(e.detail.customers) && e.detail.customers.length > 0) {
                                    self.stores = e.detail.customers;
                                }
                                if (Array.isArray(e.detail.products) && e.detail.products.length > 0) {
                                    self.products = buildPosProducts(
                                        e.detail.products,
                                        e.detail.van_stocks,
                                        e.detail.categories,
                                        config.products
                                    );
                                    self.syncPaidWithMode();
                                }
                            });

                            window.addEventListener('jawas:customer-saved', function (e) {
                                if (e.detail) {
                                    self.stores.unshift(e.detail);
                                    self.selectedStoreId = e.detail.id;
                                }
                            });
                        },

                        get filteredProducts() {
                            var self = this;
                            var q = (this.searchQuery || '').trim();
                            return this.products.filter(function (product) {
                                if (self.activeCategory !== 'الكل' && product.category !== self.activeCategory) {
                                    return false;
                                }
                                if (q !== '' && product.name.indexOf(q) === -1) {
                                    return false;
                                }
                                return true;
                            });
                        },

                        unitPrice: function (product) {
                            if (product.unit === 'packet') {
                                return Number(product.packet_price) || 0;
                            }
                            if (product.has_clearance && product.use_clearance) {
                                return Number(product.clearance_price) || 0;
                            }
                            return Number(product.carton_price) || 0;
                        },

                        setUnit: function (product, unit) {
                            product.unit = unit;
                            if (unit === 'packet') {
                                product.use_clearance = false;
                            }
                            this.syncPaidWithMode();
                        },

                        toggleClearance: function (product) {
                            product.use_clearance = !product.use_clearance;
                            if (product.use_clearance) {
                                product.unit = 'carton';
                            }
                            this.syncPaidWithMode();
                        },

                        increment: function (product) {
                            product.qty = (Number(product.qty) || 0) + 1;
                            this.syncPaidWithMode();
                        },

                        decrement: function (product) {
                            product.qty = Math.max(0, (Number(product.qty) || 0) - 1);
                            this.syncPaidWithMode();
                        },

                        get cartTotal() {
                            var self = this;
                            return this.products.reduce(function (sum, product) {
                                return sum + (Number(product.qty) || 0) * self.unitPrice(product);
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
                            return Math.max(0, this.cartTotal - paid);
                        },

                        submitInvoice: function () {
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
