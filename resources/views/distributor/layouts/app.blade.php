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
    <link rel="stylesheet" href="{{ asset('assets/css/distributor.css') }}">
    <script defer src="{{ asset('assets/js/alpine.min.js') }}"></script>
</head>
<body class="bg-slate-200 dark:bg-slate-950 text-light-on-surface dark:text-dark-on-surface font-body antialiased selection:bg-primary selection:text-on-primary">
    <div x-data class="min-h-screen w-full max-w-[430px] mx-auto bg-light-surface dark:bg-dark-surface flex flex-col relative overflow-x-hidden shadow-2xl">
        @yield('content')

        @include('distributor.partials.drawer', [
            'distributor' => $distributor ?? [
                'name' => 'أحمد باوزير',
                'status_text' => 'متصل • آخر مزامنة 10:30 ص',
                'unsynced_count' => 3,
            ],
        ])

        @include('distributor.partials.add-store-modal', [
            'regions' => $regions ?? ['المكلا', 'فوه', 'الشحر', 'الديس'],
        ])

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
                <span x-text="$store.ui.toast.message" class="flex-1"></span>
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
            var DB_NAME = 'jawas_distributor_db';
            var DB_VERSION = 1;

            function openOfflineDb() {
                return new Promise(function (resolve) {
                    if (!('indexedDB' in window)) {
                        resolve(null);
                        return;
                    }
                    var req = indexedDB.open(DB_NAME, DB_VERSION);
                    req.onupgradeneeded = function (e) {
                        var db = e.target.result;
                        if (!db.objectStoreNames.contains('outbox')) {
                            db.createObjectStore('outbox', { keyPath: 'uid' });
                        }
                    };
                    req.onsuccess = function (e) {
                        resolve(e.target.result);
                    };
                    req.onerror = function () {
                        resolve(null);
                    };
                });
            }

            function queueOfflineRecord(type, payload) {
                openOfflineDb().then(function (db) {
                    if (!db) {
                        return;
                    }
                    try {
                        var tx = db.transaction('outbox', 'readwrite');
                        tx.objectStore('outbox').put({
                            uid: type + '_' + Date.now(),
                            type: type,
                            payload: payload,
                            created_at: new Date().toISOString()
                        });
                    } catch (err) {}
                });
            }

            function readJson(key, fallback) {
                try {
                    var raw = localStorage.getItem(key);
                    return raw ? JSON.parse(raw) : fallback;
                } catch (err) {
                    return fallback;
                }
            }

            function writeJson(key, value) {
                try {
                    localStorage.setItem(key, JSON.stringify(value));
                } catch (err) {}
            }

            function formatMoney(value) {
                var num = Number(value) || 0;
                return num.toLocaleString('en-US');
            }

            document.addEventListener('alpine:init', function () {
                var initialSynced = localStorage.getItem('jawas_is_synced') === '1';
                var savedUnsynced = localStorage.getItem('jawas_unsynced_count');
                var startUnsynced = savedUnsynced !== null ? Number(savedUnsynced) : 3;

                Alpine.store('ui', {
                    drawerOpen: false,
                    addStoreOpen: false,
                    paymentModalOpen: false,
                    isDark: document.documentElement.classList.contains('dark'),
                    isSynced: initialSynced && startUnsynced === 0,
                    unsyncedCount: startUnsynced,
                    lastSyncTime: '10:30 ص',
                    toast: {
                        show: false,
                        message: '',
                        tone: 'success',
                        timer: null
                    },
                    newStore: {
                        name: '',
                        phone: '',
                        region: 'المكلا'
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
                        }, 2800);
                    },

                    toggleTheme: function () {
                        this.isDark = !this.isDark;
                        document.documentElement.classList.toggle('dark', this.isDark);
                        try {
                            localStorage.setItem('jawas_theme', this.isDark ? 'dark' : 'light');
                        } catch (err) {}
                    },

                    syncNow: function () {
                        this.isSynced = true;
                        this.unsyncedCount = 0;
                        var now = new Date();
                        var hours = now.getHours();
                        var mins = String(now.getMinutes()).padStart(2, '0');
                        var suffix = hours >= 12 ? 'م' : 'ص';
                        var h12 = hours % 12 || 12;
                        this.lastSyncTime = h12 + ':' + mins + ' ' + suffix;
                        try {
                            localStorage.setItem('jawas_is_synced', '1');
                            localStorage.setItem('jawas_unsynced_count', '0');
                        } catch (err) {}
                        this.drawerOpen = false;
                        this.notify('تمت مزامنة البيانات مع الخادم بنجاح ✓', 'success');
                    },

                    incrementUnsynced: function () {
                        this.unsyncedCount = (Number(this.unsyncedCount) || 0) + 1;
                        this.isSynced = false;
                        try {
                            localStorage.setItem('jawas_is_synced', '0');
                            localStorage.setItem('jawas_unsynced_count', String(this.unsyncedCount));
                        } catch (err) {}
                    },

                    submitNewStore: function () {
                        var name = (this.newStore.name || '').trim();
                        if (!name) {
                            this.notify('يرجى إدخال اسم البقالة / العميل', 'warning');
                            return;
                        }

                        var created = {
                            id: Date.now(),
                            name: name,
                            phone: (this.newStore.phone || '').trim() || '967770000000',
                            region: this.newStore.region || 'المكلا',
                            last_invoice: 'مضاف حديثاً (بدون فواتير)',
                            balance: 0
                        };

                        var savedStores = readJson('jawas_custom_stores', []);
                        savedStores.unshift(created);
                        writeJson('jawas_custom_stores', savedStores);
                        queueOfflineRecord('store', created);
                        this.incrementUnsynced();

                        window.dispatchEvent(new CustomEvent('jawas:store-added', { detail: created }));

                        this.newStore.name = '';
                        this.newStore.phone = '';
                        this.newStore.region = 'المكلا';
                        this.addStoreOpen = false;
                        this.notify('تمت إضافة "' + created.name + '" وحفظها محلياً ✓', 'success');
                    }
                });

                Alpine.data('homeScreen', function (config) {
                    return {
                        customStores: [],
                        filters: config.filters || [],
                        summary: config.summary || { cash_in_hand: 85000, car_cartons: 24, market_credit: 140000 },
                        statementBaseUrl: config.statementBaseUrl || '/app/statement',
                        activeFilter: 'الكل',
                        searchOpen: false,
                        searchQuery: '',
                        todayOnly: false,

                        init: function () {
                            var self = this;
                            this.customStores = readJson('jawas_custom_stores', []);
                            window.addEventListener('jawas:store-added', function (e) {
                                if (e.detail) {
                                    self.customStores.unshift(e.detail);
                                }
                            });
                        },

                        matchesStore: function (name, region, balance, lastInvoice, phone) {
                            var q = (this.searchQuery || '').trim();
                            var bal = Number(balance) || 0;

                            if (this.activeFilter === 'عليهم آجل' && bal <= 0) {
                                return false;
                            }
                            if (
                                this.activeFilter !== 'الكل' &&
                                this.activeFilter !== 'عليهم آجل' &&
                                region !== this.activeFilter
                            ) {
                                return false;
                            }
                            if (this.todayOnly && String(lastInvoice || '').indexOf('اليوم') === -1) {
                                return false;
                            }
                            if (q !== '') {
                                return (
                                    String(name || '').indexOf(q) !== -1 ||
                                    String(region || '').indexOf(q) !== -1 ||
                                    String(phone || '').indexOf(q) !== -1
                                );
                            }
                            return true;
                        },

                        get filteredCustomStores() {
                            var self = this;
                            return this.customStores.filter(function (store) {
                                return self.matchesStore(
                                    store.name,
                                    store.region,
                                    store.balance,
                                    store.last_invoice,
                                    store.phone
                                );
                            });
                        },

                        cycleFilter: function () {
                            if (!this.filters.length) {
                                return;
                            }
                            var idx = this.filters.indexOf(this.activeFilter);
                            this.activeFilter = this.filters[(idx + 1) % this.filters.length];
                        },

                        toggleSyncBanner: function () {
                            if (this.$store.ui.isSynced) {
                                this.$store.ui.isSynced = false;
                                if (this.$store.ui.unsyncedCount === 0) {
                                    this.$store.ui.unsyncedCount = 3;
                                }
                            } else {
                                this.$store.ui.syncNow();
                            }
                        },

                        storeUrl: function (id) {
                            return this.statementBaseUrl + '/' + id;
                        },

                        formatMoney: formatMoney
                    };
                });

                Alpine.data('statementScreen', function (config) {
                    return {
                        store: config.store,
                        balance: Number(config.statement.balance) || 0,
                        totalPurchases: Number(config.statement.total_purchases) || 0,
                        totalPayments: Number(config.statement.total_payments) || 0,
                        localEntries: [],

                        init: function () {
                            var self = this;
                            var key = 'jawas_payments_store_' + this.store.id;
                            var saved = readJson(key, []);
                            if (saved.length > 0) {
                                saved.forEach(function (entry) {
                                    self.localEntries.unshift(entry);
                                    self.totalPayments += Number(entry.amount) || 0;
                                    self.balance = Math.max(0, self.balance - (Number(entry.amount) || 0));
                                });
                            }

                            window.addEventListener('jawas:payment-recorded', function (e) {
                                var entry = e.detail;
                                if (!entry) {
                                    return;
                                }
                                self.localEntries.unshift(entry);
                                self.totalPayments += Number(entry.amount) || 0;
                                self.balance = Math.max(0, self.balance - (Number(entry.amount) || 0));
                            });
                        },

                        shareWhatsApp: function () {
                            var phone = String(this.store.phone || '').replace(/[^0-9]/g, '');
                            var msg =
                                'كشف حساب — شركة جواس\n' +
                                'العميل: ' + this.store.name + '\n' +
                                'إجمالي المشتريات: ' + formatMoney(this.totalPurchases) + ' ر.ي\n' +
                                'إجمالي المدفوعات: ' + formatMoney(this.totalPayments) + ' ر.ي\n' +
                                'المتبقي عليه: ' + formatMoney(this.balance) + ' ر.ي';
                            window.open('https://wa.me/' + phone + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
                        },

                        printStatement: function () {
                            this.$store.ui.notify('جاري إرسال كشف الحساب إلى طابعة البلوتوث (RawBT)...', 'success');
                        },

                        formatMoney: formatMoney
                    };
                });

                Alpine.data('paymentModal', function (config) {
                    return {
                        storeId: config.storeId || 1,
                        amount: '',
                        note: '',

                        submitPayment: function () {
                            var val = Number(this.amount);
                            if (!val || val <= 0) {
                                this.$store.ui.notify('يرجى إدخال مبلغ مستلم صحيح أكبر من صفر', 'warning');
                                return;
                            }

                            var receiptNo = Math.floor(53 + (Date.now() % 40));
                            var title = 'له — دفعة نقدية (سند #' + receiptNo + ')';
                            if ((this.note || '').trim() !== '') {
                                title += ' • ' + this.note.trim();
                            }

                            var entry = {
                                id: Date.now(),
                                type: 'credit',
                                title: title,
                                time: 'الآن',
                                amount: val
                            };

                            var key = 'jawas_payments_store_' + this.storeId;
                            var list = readJson(key, []);
                            list.push(entry);
                            writeJson(key, list);
                            queueOfflineRecord('payment', { store_id: this.storeId, entry: entry });
                            this.$store.ui.incrementUnsynced();

                            window.dispatchEvent(new CustomEvent('jawas:payment-recorded', { detail: entry }));

                            this.amount = '';
                            this.note = '';
                            this.$store.ui.paymentModalOpen = false;
                            this.$store.ui.notify('تم حفظ السند وطباعة سند قبض بمبلغ ' + formatMoney(val) + ' ر.ي ✓', 'success');
                        }
                    };
                });

                Alpine.data('posScreen', function (config) {
                    return {
                        stores: config.stores || [],
                        selectedStoreId: config.activeStoreId || 1,
                        categories: config.categories || [],
                        activeCategory: 'الكل',
                        searchQuery: '',
                        products: config.products || [],
                        paymentMode: 'cash',
                        paidAmount: 0,

                        init: function () {
                            var self = this;
                            var customStores = readJson('jawas_custom_stores', []);
                            if (customStores.length > 0) {
                                this.stores = customStores.concat(this.stores);
                            }
                            this.paidAmount = this.cartTotal;

                            window.addEventListener('jawas:store-added', function (e) {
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
                            if (this.cartTotal <= 0) {
                                this.$store.ui.notify('يرجى اختيار صنف واحد على الأقل لإصدار الفاتورة', 'warning');
                                return;
                            }

                            var storeObj = this.stores.find(
                                function (s) { return String(s.id) === String(this.selectedStoreId); }.bind(this)
                            ) || this.stores[0];

                            var invNo = 105 + readJson('jawas_local_invoices', []).length;
                            var paid = Number(this.paidAmount) || 0;
                            var payLabel = paid >= this.cartTotal ? 'كاش' : (paid <= 0 ? 'آجل' : 'جزئي');

                            var newInv = {
                                id: invNo,
                                title: 'فاتورة #' + invNo + ' — ' + (storeObj ? storeObj.name : 'عميل'),
                                store_name: storeObj ? storeObj.name : 'عميل',
                                sync_status: 'pending',
                                sync_label: '⏳ بانتظار النت',
                                amount: this.cartTotal,
                                payment_type: payLabel,
                                time: 'الآن'
                            };

                            var saved = readJson('jawas_local_invoices', []);
                            saved.unshift(newInv);
                            writeJson('jawas_local_invoices', saved);
                            queueOfflineRecord('invoice', newInv);
                            this.$store.ui.incrementUnsynced();

                            this.$store.ui.notify('تم حفظ فاتورة #' + invNo + ' وإرسالها للطباعة ✓', 'success');
                        },

                        formatMoney: formatMoney
                    };
                });

                Alpine.data('custodyScreen', function (config) {
                    return {
                        invoiceNumber: config.paperInvoice.number || '4821',
                        paperTotal: config.paperInvoice.total || 58000,
                        items: config.items || [],
                        photoPreview: null,
                        photoName: '',
                        isLocked: false,

                        handlePhotoUpload: function (event) {
                            var file = event.target.files && event.target.files[0];
                            if (!file) {
                                return;
                            }
                            if (this.photoPreview) {
                                try { URL.revokeObjectURL(this.photoPreview); } catch (err) {}
                            }
                            this.photoPreview = URL.createObjectURL(file);
                            this.photoName = file.name || 'صورة الفاتورة الورقية';
                            this.$store.ui.notify('تم إرفاق صورة الفاتورة الورقية بنجاح ✓', 'success');
                        },

                        get itemsTotal() {
                            return this.items.reduce(function (sum, item) {
                                return sum + (Math.max(0, Number(item.qty) || 0) * (Number(item.carton_price) || 0));
                            }, 0);
                        },

                        get difference() {
                            return this.itemsTotal - (Number(this.paperTotal) || 0);
                        },

                        get isMatched() {
                            return this.difference === 0 && this.itemsTotal > 0;
                        },

                        lockCustody: function () {
                            if (!this.isMatched) {
                                this.$store.ui.notify('لا يمكن اعتماد العهدة: يوجد فرق بين مجموع الأصناف والفاتورة الورقية', 'danger');
                                return;
                            }
                            if (!this.photoPreview) {
                                this.$store.ui.notify('يرجى تصوير الفاتورة الورقية أولاً (إجباري قبل الاعتماد)', 'warning');
                                return;
                            }

                            this.isLocked = true;
                            queueOfflineRecord('custody', {
                                invoice_number: this.invoiceNumber,
                                paper_total: this.paperTotal,
                                items_total: this.itemsTotal,
                                items: this.items
                            });
                            this.$store.ui.incrementUnsynced();
                            this.$store.ui.notify('تم اعتماد وقفل العهدة #' + this.invoiceNumber + ' بنجاح ✓', 'success');
                        },

                        formatMoney: formatMoney
                    };
                });

                Alpine.data('inventoryScreen', function (config) {
                    return {
                        activeTab: config.activeTab || 'stock',
                        localInvoices: [],

                        init: function () {
                            this.localInvoices = readJson('jawas_local_invoices', []);
                        },

                        reprintInvoice: function (title) {
                            this.$store.ui.notify('جاري إعادة طباعة ' + title + ' عبر RawBT...', 'success');
                        },

                        formatMoney: formatMoney
                    };
                });
            });
        })();
    </script>
</body>
</html>
