<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#065f46">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="جواس للموزعين">

    <title>@yield('title', 'شركة جواس — نظام الموزعين')</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/icons/apple-touch-icon.png') }}">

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
        $jawasImageJsPath = public_path('js/jawas-image.js');
        $jawasApiJsPath = public_path('js/jawas-api.js');
        $jawasOfflineJsPath = public_path('js/jawas-offline.js');
        $jawasStatementImageJsPath = public_path('js/jawas-statement-image.js');
        $distributorCssVersion = is_file($distributorCssPath) ? filemtime($distributorCssPath) : time();
        $jawasImageJsVersion = is_file($jawasImageJsPath) ? filemtime($jawasImageJsPath) : time();
        $jawasApiJsVersion = is_file($jawasApiJsPath) ? filemtime($jawasApiJsPath) : time();
        $jawasOfflineJsVersion = is_file($jawasOfflineJsPath) ? filemtime($jawasOfflineJsPath) : time();
        $jawasStatementImageJsVersion = is_file($jawasStatementImageJsPath) ? filemtime($jawasStatementImageJsPath) : time();
    @endphp
    <link rel="stylesheet" href="{{ asset('assets/css/distributor.css') }}?v={{ $distributorCssVersion }}">
    <link rel="stylesheet" href="{{ asset('assets/css/distributor-overrides.css') }}?v=30">
    <script src="{{ asset('js/jawas-image.js') }}?v={{ $jawasImageJsVersion }}"></script>
    <script src="{{ asset('js/jawas-api.js') }}?v={{ $jawasApiJsVersion }}"></script>
    <script src="{{ asset('js/jawas-offline.js') }}?v={{ $jawasOfflineJsVersion }}"></script>
    <script src="{{ asset('js/jawas-statement-image.js') }}?v={{ $jawasStatementImageJsVersion }}"></script>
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
    {{-- Main Interactive App Shell (.no-print hides the entire app UI during thermal printing) --}}
    <div x-data class="no-print min-h-screen w-full max-w-[430px] mx-auto bg-light-surface dark:bg-dark-surface flex flex-col relative overflow-x-hidden shadow-2xl">
        @yield('content')

        @unless (View::hasSection('is_guest'))
            @include('distributor.partials.drawer', [
                'distributor' => $distributor ?? [
                    'name' => 'أحمد باوزير',
                    'status_text' => 'متصل • آخر مزامنة الآن',
                    'unsynced_count' => 0,
                ],
            ])

            @include('distributor.partials.add-store-modal', [
                'regions' => $regions ?? ['المكلا', 'فوه', 'الشحر', 'الديس'],
            ])

            @include('distributor.partials.payment-modal')

            {{-- Offline Outbox Inspector & Unified Batch Sync Bottom Sheet Modal --}}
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
                    class="fixed inset-0 bg-black/50 jawas-sheet-backdrop"
                ></div>

                <div
                    x-show="$store.ui.outboxModalOpen"
                    x-transition:enter="transition ease-out duration-250 transform"
                    x-transition:enter-start="translate-y-full"
                    x-transition:enter-end="translate-y-0"
                    x-transition:leave="transition ease-in duration-200 transform"
                    x-transition:leave-start="translate-y-0"
                    x-transition:leave-end="translate-y-full"
                    class="jawas-sheet-panel relative z-10 w-full max-w-[430px] max-h-[82vh] flex flex-col bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-container dark:text-dark-on-surface-container rounded-t-2xl shadow-2xl border-t border-light-outline-variant dark:border-dark-outline px-5 pt-2 pb-6"
                >
                    <div class="jawas-drag-handle"></div>

                    <div class="flex items-start justify-between gap-3 mb-3 shrink-0">
                        <div>
                            <h3 class="text-base font-extrabold text-light-on-surface dark:text-dark-on-surface">
                                صندوق المزامنة الموحد
                            </h3>
                            <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">
                                إرسال جميع البقالات والعهد وفواتير المبيعات والسندات في دفعة واحدة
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
                                        x-text="item.status === 'failed' ? 'تتطلب المراجعة' : 'بانتظار المزامنة'"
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

                    <div class="jawas-modal-actions shrink-0">
                        <button
                            type="button"
                            @click="$store.ui.syncOutboxNow()"
                            :disabled="$store.ui.syncingOutbox || $store.ui.outboxPendingCount === 0 || !$store.ui.isOnline"
                            class="jawas-modal-btn-primary bg-primary text-on-primary text-sm shadow-sm hover:opacity-95 transition disabled:opacity-50"
                        >
                            <span x-show="!$store.ui.syncingOutbox">مزامنة الدفعة الآن</span>
                            <span x-cloak x-show="$store.ui.syncingOutbox">جاري إرسال الدفعة...</span>
                        </button>
                        <button
                            type="button"
                            @click="$store.ui.outboxModalOpen = false"
                            class="jawas-modal-btn-secondary bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high text-sm"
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

    {{-- Sibling Thermal Receipt Print Modal (Isolated outside .no-print so @media print renders ONLY 58mm/80mm paper) --}}
    @unless (View::hasSection('is_guest'))
        @include('distributor.partials.receipt-modal')
        @include('distributor.partials.return-receipt-modal')
        @include('distributor.partials.statement-share-modal')
        @include('distributor.partials.sales-return-modal')

    {{-- Global Styled Confirmation Modal (Mobile RTL Dark/Light) --}}
    <div
        x-cloak
        x-show="$store.ui.confirmModal.open"
        @keydown.escape.window="if ($store.ui.confirmModal.open && !$store.ui.confirmModal.busy) { $store.ui.closeConfirm(); }"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-[90] flex items-end sm:items-center justify-center p-0 sm:p-4"
        role="dialog"
        aria-modal="true"
    >
        <div
            @click="$store.ui.closeConfirm()"
            class="fixed inset-0 bg-slate-950/65 backdrop-blur-sm"
        ></div>

        <div
            x-show="$store.ui.confirmModal.open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="jawas-sheet-panel relative z-10 w-full max-w-[430px] rounded-t-2xl sm:rounded-2xl bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface dark:text-dark-on-surface border-t sm:border border-light-outline-variant dark:border-dark-outline shadow-2xl px-5 pt-2.5 pb-6 space-y-4"
        >
            <div class="jawas-drag-handle sm:hidden"></div>

            <div class="flex items-start gap-3">
                <div
                    class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 border"
                    :class="$store.ui.confirmModal.variant === 'danger'
                        ? 'bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text border-danger/30'
                        : ($store.ui.confirmModal.variant === 'warning'
                            ? 'bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text border-warning/30'
                            : 'bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text border-success/30')"
                >
                    <svg x-show="$store.ui.confirmModal.variant === 'danger'" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                    <svg x-show="$store.ui.confirmModal.variant === 'warning'" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <svg x-show="$store.ui.confirmModal.variant === 'success'" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>

                <div class="min-w-0 flex-1 space-y-1">
                    <h3 class="text-sm font-extrabold leading-snug" x-text="$store.ui.confirmModal.title">تأكيد الإجراء</h3>
                    <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant leading-relaxed" x-text="$store.ui.confirmModal.message"></p>
                </div>
            </div>

            <div
                x-show="$store.ui.confirmModal.targetLabel || $store.ui.confirmModal.targetMeta"
                class="rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline-variant dark:border-dark-outline px-3.5 py-2.5 space-y-1 text-xs"
            >
                <div x-show="$store.ui.confirmModal.targetLabel" class="font-extrabold" x-text="$store.ui.confirmModal.targetLabel"></div>
                <div x-show="$store.ui.confirmModal.targetMeta" class="font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums" dir="auto" x-text="$store.ui.confirmModal.targetMeta"></div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 pt-1">
                <button
                    type="button"
                    @click="$store.ui.executeConfirm()"
                    :disabled="$store.ui.confirmModal.busy"
                    class="jawas-tap h-11 rounded-xl text-white text-xs font-extrabold inline-flex items-center justify-center gap-1.5 transition disabled:opacity-60"
                    :class="$store.ui.confirmModal.variant === 'danger'
                        ? 'bg-danger hover:opacity-95'
                        : ($store.ui.confirmModal.variant === 'warning'
                            ? 'bg-warning text-on-warning hover:opacity-95'
                            : 'bg-primary text-on-primary hover:opacity-95')"
                >
                    <svg x-show="$store.ui.confirmModal.busy" class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" d="M12 3a9 9 0 019 9" />
                    </svg>
                    <span x-text="$store.ui.confirmModal.busy ? 'جارٍ التنفيذ...' : ($store.ui.confirmModal.confirmText || 'تأكيد')"></span>
                </button>

                <button
                    type="button"
                    @click="$store.ui.closeConfirm()"
                    :disabled="$store.ui.confirmModal.busy"
                    class="h-11 rounded-xl bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high text-xs font-extrabold disabled:opacity-50"
                    x-text="$store.ui.confirmModal.cancelText || 'إلغاء'"
                ></button>
            </div>
        </div>
    </div>
    @endunless

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () {});
            });
        }

        (function () {
            window.jawasHaptic = function (ms) {
                try {
                    if (typeof navigator !== 'undefined' && typeof navigator.vibrate === 'function') {
                        navigator.vibrate(Number(ms) > 0 ? Number(ms) : 12);
                    }
                } catch (e) {}
            };

            function formatMoney(value) {
                var num = Number(value) || 0;
                return num.toLocaleString('en-US', {
                    minimumFractionDigits: 0,
                    maximumFractionDigits: 2
                });
            }

            function formatExchangeRate(rate) {
                var num = Number(rate);
                return isFinite(num) ? num.toFixed(2) : '0.00';
            }

            window.currencySymbol = function (code) {
                if (window.JawasApi && typeof window.JawasApi.currencySymbol === 'function') {
                    return window.JawasApi.currencySymbol(code);
                }
                var c = String(code || 'SAR').trim().toUpperCase();
                if (c === 'SAR') {
                    return 'ر.س';
                }
                if (c === 'YER') {
                    return 'ر.ي';
                }
                if (c === 'USD') {
                    return '$';
                }
                return c;
            };

            window.roundYerCashHalfDown = function (exactYer) {
                if (window.JawasApi && typeof window.JawasApi.roundYerCashHalfDown === 'function') {
                    return window.JawasApi.roundYerCashHalfDown(exactYer);
                }
                var val = Number(exactYer) || 0;
                return val <= 0 ? 0 : Math.floor((val + 49.9999) / 100) * 100;
            };

            function toWesternDigits(text) {
                if (window.JawasApi && typeof window.JawasApi.toWesternDigits === 'function') {
                    return window.JawasApi.toWesternDigits(text);
                }
                return String(text == null ? '' : text);
            }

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

            window.JawasBalance = {
                state: function (rawBalance) {
                    var val = Number(rawBalance || 0);
                    if (val > 0.009) {
                        return 'debit';
                    }
                    if (val < -0.009) {
                        return 'credit';
                    }
                    return 'settled';
                },
                absFormatted: function (rawBalance) {
                    var absVal = Math.abs(Number(rawBalance || 0));
                    var clean = Math.abs(absVal) <= 0.009 ? 0 : absVal;
                    return Number.isInteger(clean)
                        ? clean.toLocaleString('en-US')
                        : clean.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                },
                label: function (rawBalance) {
                    var st = this.state(rawBalance);
                    if (st === 'debit') {
                        return 'عليه';
                    }
                    if (st === 'credit') {
                        return 'له';
                    }
                    return 'خالص';
                },
                text: function (rawBalance, currencyCode) {
                    var st = this.state(rawBalance);
                    var amt = this.absFormatted(rawBalance);
                    var sym = currencyCode ? window.currencySymbol(currencyCode) : 'ر.ي';
                    if (st === 'debit') {
                        return 'عليه ' + amt + ' ' + sym;
                    }
                    if (st === 'credit') {
                        return 'له ' + amt + ' ' + sym;
                    }
                    return 'خالص 0 ' + sym;
                },
                receiptLine: function (rawBalance, currencyCode) {
                    var st = this.state(rawBalance);
                    var amt = this.absFormatted(rawBalance);
                    var sym = currencyCode ? window.currencySymbol(currencyCode) : 'ر.ي';
                    if (st === 'debit') {
                        return { label: 'الرصيد المتبقي على العميل:', value: 'عليه ' + amt + ' ' + sym };
                    }
                    if (st === 'credit') {
                        return { label: 'الرصيد لصالح العميل:', value: 'له ' + amt + ' ' + sym };
                    }
                    return { label: 'رصيد العميل الحالي:', value: 'خالص (0 ' + sym + ')' };
                },
                badgeClass: function (rawBalance) {
                    var st = this.state(rawBalance);
                    if (st === 'debit') {
                        return 'jawas-badge-debit';
                    }
                    if (st === 'credit') {
                        return 'jawas-badge-credit';
                    }
                    return 'jawas-badge-settled';
                },
                textClass: function (rawBalance) {
                    var st = this.state(rawBalance);
                    if (st === 'debit') {
                        return 'jawas-balance-text-debit';
                    }
                    if (st === 'credit') {
                        return 'jawas-balance-text-credit';
                    }
                    return 'jawas-balance-text-settled';
                }
            };

            window.sortCustomersArabic = function (list) {
                if (!Array.isArray(list)) {
                    return [];
                }
                var norm = function (str) {
                    return String(str || '').trim().replace(/[أإآ]/g, 'ا');
                };
                return [].concat(list).sort(function (a, b) {
                    return norm(a && a.name).localeCompare(norm(b && b.name), 'ar');
                });
            };

            window.printThermalReceiptElement = function (elementId) {
                var targetId = elementId || 'thermal-receipt-paper';
                var el = document.getElementById(targetId);
                if (!el) {
                    try {
                        window.print();
                    } catch (err) {}
                    return false;
                }

                var iframe = document.createElement('iframe');
                iframe.setAttribute('aria-hidden', 'true');
                iframe.style.position = 'fixed';
                iframe.style.width = '0';
                iframe.style.height = '0';
                iframe.style.border = '0';
                iframe.style.visibility = 'hidden';
                iframe.style.pointerEvents = 'none';

                var cleaned = false;
                var cleanup = function () {
                    if (cleaned) {
                        return;
                    }
                    cleaned = true;
                    try {
                        if (iframe && iframe.parentNode) {
                            iframe.parentNode.removeChild(iframe);
                        }
                    } catch (err) {}
                };

                document.body.appendChild(iframe);

                var doc = iframe.contentDocument || (iframe.contentWindow && iframe.contentWindow.document);
                if (!doc) {
                    cleanup();
                    try {
                        window.print();
                    } catch (err) {}
                    return false;
                }

                var printCss = [
                    '@page { size: 80mm auto; margin: 3mm; }',
                    '* { box-sizing: border-box; }',
                    'html, body { margin: 0; padding: 0; background: #ffffff; color: #000000; font-family: Tahoma, Arial, sans-serif; font-size: 12px; line-height: 1.5; direction: rtl; -webkit-print-color-adjust: exact; print-color-adjust: exact; }',
                    'body { padding: 4mm; }',
                    'div, span, p { border: none; }',
                    '#thermal-receipt-paper, #thermal-return-receipt-paper, #thermal-statement-paper, .tr-paper { width: 100%; max-width: 76mm; margin: 0 auto; background: #ffffff; color: #111827; border: 1px solid #111827; padding: 10px 8px; font-size: 12px; line-height: 1.5; font-variant-numeric: tabular-nums; direction: rtl; }',
                    '.tr-header { border: none; border-bottom: 1px dashed #4b5563; padding-bottom: 10px; margin-bottom: 10px; text-align: center; }',
                    '.tr-brand { font-size: 15px; font-weight: 800; color: #111827; }',
                    '.tr-subtitle { font-size: 11px; font-weight: 700; color: #374151; margin-top: 2px; }',
                    '.tr-reprint-badge { display: inline-block; margin-top: 6px; padding: 2px 8px; border: 1px solid #111827; border-radius: 4px; font-size: 10px; font-weight: 800; color: #111827; }',
                    '.tr-section { border: none; border-bottom: 1px dashed #4b5563; padding-bottom: 8px; margin-bottom: 8px; }',
                    '.tr-row { border: none; display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 4px; font-size: 11px; }',
                    '.tr-row:last-child { margin-bottom: 0; }',
                    '.tr-label { font-weight: 700; flex-shrink: 0; color: #111827; }',
                    '.tr-val { font-weight: 800; text-align: left; color: #111827; }',
                    '.tr-customer-block { border: none; border-top: 1px solid #d1d5db; padding-top: 6px; margin-top: 6px; }',
                    '.tr-customer-sub, .tr-muted { font-size: 10px; font-weight: 600; color: #4b5563; margin-top: 2px; text-align: right; line-height: 1.45; }',
                    '.tr-items-head { border: none; border-bottom: 1px solid #111827; display: flex; justify-content: space-between; align-items: center; gap: 8px; padding-bottom: 5px; margin-bottom: 6px; font-size: 10px; font-weight: 800; }',
                    '.tr-item { border: none; border-bottom: 1px solid #d1d5db; padding-bottom: 6px; margin-bottom: 6px; }',
                    '.tr-item:last-child { border-bottom: none; padding-bottom: 0; margin-bottom: 0; }',
                    '.tr-item-top { border: none; display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; font-size: 11px; font-weight: 800; }',
                    '.tr-item-breakdown { font-size: 10px; font-weight: 600; color: #4b5563; margin-top: 2px; line-height: 1.45; }',
                    '.tr-item-discount { font-size: 10px; font-weight: 700; color: #111827; margin-top: 2px; }',
                    '.tr-totals { border: none; border-bottom: 1px dashed #4b5563; padding-bottom: 8px; margin-bottom: 8px; }',
                    '.tr-grand-row { border: none; border-top: 1.5px solid #111827; padding-top: 6px; margin-top: 6px; display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; font-size: 12px; font-weight: 800; }',
                    '.tr-box { background: #f9fafb; border: 1px solid #111827; border-radius: 4px; padding: 8px; margin-bottom: 8px; text-align: center; }',
                    '.tr-sub-box { background: #f9fafb; border: 1px solid #4b5563; border-radius: 4px; padding: 5px 8px; margin: 5px 0; }',
                    '.tr-footer { border: none; padding-top: 4px; text-align: center; font-size: 10px; font-weight: 700; }',
                    '.tr-footer-sub { font-size: 9px; font-weight: 600; color: #4b5563; margin-top: 2px; }',
                    '.shrink-0 { flex-shrink: 0; }'
                ].join('\n');

                doc.open();
                doc.write(
                    '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>طباعة الإيصال</title>' +
                    '<style>' + printCss + '</style></head><body>' +
                    el.outerHTML +
                    '</body></html>'
                );
                doc.close();

                setTimeout(function () {
                    try {
                        var win = iframe.contentWindow;
                        if (win) {
                            win.onafterprint = function () {
                                cleanup();
                            };
                            win.focus();
                            win.print();
                        }
                    } catch (err) {
                        try {
                            window.print();
                        } catch (e2) {}
                    }
                    setTimeout(cleanup, 5000);
                }, 150);

                return true;
            };

            function formatReceiptDateTime(isoOrSqlString) {
                var targetDate = null;
                if (!isoOrSqlString) {
                    targetDate = new Date();
                } else {
                    try {
                        var raw = String(isoOrSqlString).trim();
                        var normalizedIso = raw.indexOf(' ') !== -1 && raw.indexOf('T') === -1
                            ? raw.replace(' ', 'T')
                            : raw;
                        var hasTz = /(Z|[+-]\d{2}:?\d{2})$/i.test(normalizedIso);
                        if (!hasTz && /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/.test(normalizedIso)) {
                            normalizedIso += '+03:00';
                        }
                        targetDate = new Date(normalizedIso);
                        if (isNaN(targetDate.getTime())) {
                            return raw;
                        }
                    } catch (err) {
                        return String(isoOrSqlString);
                    }
                }

                try {
                    return new Intl.DateTimeFormat('ar-YE', {
                        timeZone: 'Asia/Aden',
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: true
                    }).format(targetDate);
                } catch (err2) {
                    return String(isoOrSqlString || '');
                }
            }

            function paymentTypeArabicLabel(paymentType) {
                if (paymentType === 'cash' || paymentType === 'paid') {
                    return 'نقداً (كاش)';
                }
                if (paymentType === 'partial') {
                    return 'دفع جزئي';
                }
                return 'آجل (ذمم)';
            }

            function shortOfflineRef(prefix, uuid) {
                var clean = String(uuid || '').replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
                return prefix + '-' + (clean.slice(0, 6) || 'LOCAL');
            }

            document.addEventListener('alpine:init', function () {
                var cachedSnap = window.JawasApi ? window.JawasApi.getBootstrap() : null;

                Alpine.store('ui', {
                    balance: window.JawasBalance,
                    sortCustomersArabic: window.sortCustomersArabic,
                    drawerOpen: false,
                    addStoreOpen: false,
                    paymentModalOpen: false,
                    outboxModalOpen: false,
                    receiptModalOpen: false,
                    returnReceiptModalOpen: false,
                    printingReceipt: false,
                    activeReceipt: null,
                    activeReturnReceipt: null,
                    activeSplitReceipts: [],
                    activeSplitIndex: 0,

                    isDark: document.documentElement.classList.contains('dark'),
                    isOnline: typeof navigator !== 'undefined' ? navigator.onLine !== false : true,
                    hasApiSession: Boolean(window.JawasApi && window.JawasApi.getToken()),
                    bootstrapLoaded: Boolean(cachedSnap),
                    syncing: false,
                    syncingOutbox: false,
                    loggingOut: false,
                    deferredInstallPrompt: null,
                    installBannerDismissed: (function () {
                        try {
                            return localStorage.getItem('jawas_install_dismissed') === '1';
                        } catch (e) {
                            return false;
                        }
                    })(),
                    isStandalone: (function () {
                        try {
                            return (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
                        } catch (e) {
                            return false;
                        }
                    })(),
                    lastSyncTime: window.JawasApi ? window.JawasApi.getLastSyncLabel() : 'الآن',

                    outboxItems: [],

                    distributor: cachedSnap ? cachedSnap.distributor : null,
                    settlementCycle: cachedSnap ? cachedSnap.settlement_cycle : null,
                    currencies: cachedSnap && Array.isArray(cachedSnap.currencies) ? cachedSnap.currencies : [],
                    regions: cachedSnap && Array.isArray(cachedSnap.regions) ? cachedSnap.regions : [],
                    categories: cachedSnap && Array.isArray(cachedSnap.categories) ? cachedSnap.categories : [],
                    products: cachedSnap && Array.isArray(cachedSnap.products) ? cachedSnap.products : [],
                    vanStocks: cachedSnap && Array.isArray(cachedSnap.van_stocks) ? cachedSnap.van_stocks : [],
                    customers: window.sortCustomersArabic(cachedSnap && Array.isArray(cachedSnap.customers) ? cachedSnap.customers : []),
                    salesReturns: cachedSnap && Array.isArray(cachedSnap.sales_returns) ? cachedSnap.sales_returns : [],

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

                    paymentForm: {
                        client_uuid: window.JawasApi ? window.JawasApi.generateUuid() : '',
                        customer_id: '',
                        customer_account_id: '',
                        account_currency_code: 'SAR',
                        currency_code: 'SAR',
                        amount: '',
                        is_full_settlement: false,
                        notes: '',
                        submitting: false,
                        errorMessage: ''
                    },

                    returnModal: {
                        open: false,
                        loading: false,
                        invoice_id: null,
                        invoice_client_uuid: null,
                        invoice_number: '',
                        invoice_date_label: '',
                        customer_id: null,
                        customer_account_id: null,
                        customer_name: '',
                        currency_code: 'SAR',
                        settlement_type: 'credit',
                        notes: '',
                        notesExpanded: false,
                        items: [],
                        submitting: false,
                        errorMessage: ''
                    },

                    statementShareModal: {
                        open: false,
                        busy: false,
                        period: '30',
                        currency: 'ALL',
                        issued_at_label: '',
                        distributor_name: '',
                        customer_id: null,
                        customer_name: '',
                        customer_meta: '',
                        customer_whatsapp_phone: '',
                        accounts: [],
                        entries: []
                    },

                    init: function () {
                        var self = this;

                        window.addEventListener('beforeinstallprompt', function (e) {
                            e.preventDefault();
                            self.deferredInstallPrompt = e;
                        });

                        window.addEventListener('appinstalled', function () {
                            self.deferredInstallPrompt = null;
                            self.isStandalone = true;
                            window.jawasHaptic(18);
                            self.notify('تم تثبيت تطبيق جواس على جهازك بنجاح ✓', 'success');
                        });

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
                            var totalCleared = (Number(detail.synced) || 0) + (Number(detail.duplicate) || 0);
                            if (totalCleared > 0 && detail.failed > 0) {
                                window.jawasHaptic(14);
                                self.notify('تمت مزامنة ' + totalCleared + ' عملية، وتوجد ' + detail.failed + ' عملية تتطلب المراجعة.', 'warning');
                            } else if (totalCleared > 0) {
                                window.jawasHaptic(14);
                                self.notify('تمت مزامنة ' + totalCleared + ' عملية معلقة مع الخادم بنجاح ✓', 'success');
                            } else if (detail.failed > 0) {
                                self.notify('توجد ' + detail.failed + ' عملية في صندوق المزامنة تتطلب المراجعة.', 'danger');
                            }
                        });

                        window.addEventListener('pageshow', function () {
                            if (window.JawasApi && window.JawasApi.getToken()) {
                                var freshLocal = window.JawasApi.getBootstrap();
                                if (freshLocal && Array.isArray(freshLocal.customers)) {
                                    self.customers = window.sortCustomersArabic(freshLocal.customers);
                                    if (freshLocal.settlement_cycle) {
                                        self.settlementCycle = freshLocal.settlement_cycle;
                                    }
                                    if (Array.isArray(freshLocal.van_stocks)) {
                                        self.vanStocks = freshLocal.van_stocks;
                                    }
                                }
                                self.reloadOutbox();
                            }
                        });

                        this.reloadOutbox();

                        this.syncNewStoreDefaultRegion(true);

                        if (window.JawasApi && window.JawasApi.getToken() && window.location.pathname !== window.JawasApi.LOGIN_PATH) {
                            this.refreshData(true);
                        }
                    },

                    persistOptimisticSnapshot: function () {
                        if (!window.JawasApi) {
                            return;
                        }
                        var snap = window.JawasApi.getBootstrap() || {};
                        snap.distributor = this.distributor;
                        snap.settlement_cycle = this.settlementCycle;
                        snap.currencies = this.currencies;
                        snap.regions = this.regions;
                        snap.categories = this.categories;
                        snap.products = this.products;
                        snap.van_stocks = this.vanStocks;
                        snap.customers = this.customers;
                        snap.sales_returns = this.salesReturns;
                        window.JawasApi.setBootstrap(snap);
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

                    get pendingSyncCount() {
                        return this.outboxTotalCount;
                    },

                    get canInstallApp() {
                        return Boolean(this.deferredInstallPrompt) && !this.isStandalone && !this.installBannerDismissed;
                    },

                    promptInstall: function () {
                        var self = this;
                        if (!this.deferredInstallPrompt) {
                            return;
                        }
                        window.jawasHaptic(12);
                        var promptEvt = this.deferredInstallPrompt;
                        promptEvt.prompt();
                        promptEvt.userChoice.then(function (choice) {
                            if (choice && choice.outcome === 'accepted') {
                                self.deferredInstallPrompt = null;
                            }
                        }).catch(function () {});
                    },

                    dismissInstallBanner: function () {
                        this.installBannerDismissed = true;
                        try {
                            localStorage.setItem('jawas_install_dismissed', '1');
                        } catch (e) {}
                    },

                    get activeCurrencies() {
                        if (Array.isArray(this.currencies) && this.currencies.length > 0) {
                            return this.currencies;
                        }
                        return [
                            { code: 'SAR', name_ar: 'ريال سعودي', symbol: 'ر.س', is_base: false, exchange_rate: '530.0000' },
                            { code: 'YER', name_ar: 'ريال يمني', symbol: 'ر.ي', is_base: true, exchange_rate: '1.0000' }
                        ];
                    },

                    currencySymbol: function (code) {
                        return window.currencySymbol(code);
                    },

                    currencyByCode: function (code) {
                        var target = String(code || 'SAR').toUpperCase();
                        return this.activeCurrencies.find(function (c) {
                            return String(c.code).toUpperCase() === target;
                        }) || this.activeCurrencies[0];
                    },

                    rateForCurrency: function (code) {
                        var curr = this.currencyByCode(code);
                        return Math.max(0.0001, Number(curr ? curr.exchange_rate : 1) || 1);
                    },

                    fxRate: function (fromCode, toCode) {
                        var from = String(fromCode || 'SAR').trim().toUpperCase();
                        var to = String(toCode || 'SAR').trim().toUpperCase();
                        if (from === to) {
                            return 1;
                        }
                        return this.rateForCurrency(from) / this.rateForCurrency(to);
                    },

                    fxConvert: function (amount, fromCode, toCode) {
                        var num = Number(amount) || 0;
                        if (num <= 0) {
                            return 0;
                        }
                        return Math.round(num * this.fxRate(fromCode, toCode) * 100) / 100;
                    },

                    fxSnapshot: function (paidCode, targetCode) {
                        var direct = this.fxRate(paidCode, targetCode);
                        return direct >= 1 ? direct : (1 / direct);
                    },

                    roundYerCashHalfDown: function (exactYer) {
                        return window.roundYerCashHalfDown(exactYer);
                    },

                    get cycleCashBoxes() {
                        if (!this.settlementCycle || !Array.isArray(this.settlementCycle.cash_boxes)) {
                            return [];
                        }
                        var order = { SAR: 0, YER: 1, USD: 2 };
                        return this.settlementCycle.cash_boxes
                            .filter(function (b) {
                                return b && b.currency_code && Math.abs(Number(b.expected_amount) || 0) >= 0.01;
                            })
                            .slice()
                            .sort(function (a, b) {
                                var ca = String(a.currency_code || '').toUpperCase();
                                var cb = String(b.currency_code || '').toUpperCase();
                                var ia = order.hasOwnProperty(ca) ? order[ca] : 99;
                                var ib = order.hasOwnProperty(cb) ? order[cb] : 99;
                                if (ia !== ib) {
                                    return ia - ib;
                                }
                                return ca.localeCompare(cb);
                            });
                    },

                    customerAccountForCurrency: function (customer, currencyCode) {
                        if (!customer || !Array.isArray(customer.accounts)) {
                            return null;
                        }
                        var code = String(currencyCode || 'SAR').trim().toUpperCase();
                        return customer.accounts.find(function (acc) {
                            return acc && String(acc.currency_code || '').trim().toUpperCase() === code;
                        }) || null;
                    },

                    customerHasActiveAccount: function (customer, currencyCode) {
                        if (!customer) {
                            return false;
                        }
                        if (!Array.isArray(customer.accounts)) {
                            return true;
                        }
                        var acc = this.customerAccountForCurrency(customer, currencyCode);
                        return Boolean(acc && acc.is_active !== false);
                    },

                    customerBalanceInCurrency: function (customer, currencyCode) {
                        if (!customer) {
                            return 0;
                        }
                        var acc = this.customerAccountForCurrency(customer, currencyCode);
                        if (acc) {
                            return Math.round((Number(acc.current_balance) || 0) * 100) / 100;
                        }
                        return Math.round((Number(customer.current_balance) || 0) * 100) / 100;
                    },

                    customerCurrencyBadges: function (customer) {
                        if (!customer) {
                            return [{
                                currency_code: 'SAR',
                                balance: 0,
                                text: 'خالص',
                                badgeClass: 'jawas-badge-settled'
                            }];
                        }
                        if (Array.isArray(customer.accounts) && customer.accounts.length > 0) {
                            var badges = [];
                            customer.accounts.forEach(function (acc) {
                                var bal = Math.round((Number(acc.current_balance) || 0) * 100) / 100;
                                if (Math.abs(bal) > 0.009) {
                                    badges.push({
                                        currency_code: String(acc.currency_code || 'SAR').toUpperCase(),
                                        balance: bal,
                                        text: window.JawasBalance.text(bal, acc.currency_code),
                                        badgeClass: window.JawasBalance.badgeClass(bal)
                                    });
                                }
                            });
                            if (badges.length === 0) {
                                return [{
                                    currency_code: 'SAR',
                                    balance: 0,
                                    text: 'خالص',
                                    badgeClass: 'jawas-badge-settled'
                                }];
                            }
                            return badges;
                        }
                        var legacyBal = Math.round((Number(customer.current_balance) || 0) * 100) / 100;
                        if (Math.abs(legacyBal) <= 0.009) {
                            return [{
                                currency_code: 'YER',
                                balance: 0,
                                text: 'خالص',
                                badgeClass: 'jawas-badge-settled'
                            }];
                        }
                        return [{
                            currency_code: 'YER',
                            balance: legacyBal,
                            text: window.JawasBalance.text(legacyBal, 'YER'),
                            badgeClass: window.JawasBalance.badgeClass(legacyBal)
                        }];
                    },

                    get offlineCustomers() {
                        var self = this;
                        var existingUuids = {};
                        this.customers.forEach(function (c) {
                            if (c && c.client_uuid && !c.pending_sync && !c.sync_failed) {
                                existingUuids[String(c.client_uuid).toLowerCase()] = true;
                            }
                        });

                        // Compute net local balance adjustments per currency from pending offline invoices/payments targeting offline customers
                        var offlineBalanceMap = {};
                        var offlineCurrencyMap = {};
                        function addCurrDelta(uuid, curr, delta) {
                            if (!offlineCurrencyMap[uuid]) {
                                offlineCurrencyMap[uuid] = { SAR: 0, YER: 0 };
                            }
                            var code = String(curr || 'SAR').toUpperCase();
                            offlineCurrencyMap[uuid][code] = Math.round(((offlineCurrencyMap[uuid][code] || 0) + delta) * 100) / 100;
                        }

                        this.outboxItems.forEach(function (item) {
                            var p = item.payload || {};
                            var meta = item.meta || {};
                            var cUuid = String(p.customer_client_uuid || '').toLowerCase();
                            if (!cUuid) {
                                return;
                            }
                            if (item.entity_type === 'invoice') {
                                offlineBalanceMap[cUuid] = (offlineBalanceMap[cUuid] || 0) + (Number(meta.remaining_credit_base) || 0);
                                if (Array.isArray(meta.split_receipts) && meta.split_receipts.length > 0) {
                                    meta.split_receipts.forEach(function (sr) {
                                        var rem = Number(sr.remaining_amount_original != null ? sr.remaining_amount_original : sr.remaining_credit_base) || 0;
                                        addCurrDelta(cUuid, sr.currency_code || 'SAR', rem);
                                    });
                                } else {
                                    var invCurr = meta.invoice_currency_code || (meta.receipt && meta.receipt.currency_code) || 'SAR';
                                    var remOrig = Number(meta.remaining_amount_original != null ? meta.remaining_amount_original : (meta.remaining_credit_base || 0)) || 0;
                                    addCurrDelta(cUuid, invCurr, remOrig);
                                }
                            } else if (item.entity_type === 'payment') {
                                offlineBalanceMap[cUuid] = (offlineBalanceMap[cUuid] || 0) - (Number(meta.amount_base) || 0);
                                var payAccCurr = p.account_currency_code || meta.account_currency_code || meta.currency_code || 'SAR';
                                var accAmt = Number(meta.account_amount != null ? meta.account_amount : (meta.amount_base || 0)) || 0;
                                addCurrDelta(cUuid, payAccCurr, -accAmt);
                            }
                        });

                        return this.outboxItems
                            .filter(function (item) {
                                return item.entity_type === 'customer' && !existingUuids[String(item.client_uuid).toLowerCase()];
                            })
                            .map(function (item) {
                                var p = item.payload || {};
                                var cUuid = String(item.client_uuid).toLowerCase();
                                var localPh = (item.meta && item.meta.phone_local) ||
                                    (window.JawasApi ? window.JawasApi.formatLocalPhone(p.phone) : '');
                                var calcBal = Math.round((offlineBalanceMap[cUuid] || 0) * 100) / 100;
                                var currDeltas = offlineCurrencyMap[cUuid] || { SAR: 0, YER: 0 };
                                var offlineAccounts = [
                                    { id: null, currency_code: 'SAR', opening_balance: '0.00', current_balance: (Number(currDeltas.SAR) || 0).toFixed(2), is_active: true },
                                    { id: null, currency_code: 'YER', opening_balance: '0.00', current_balance: (Number(currDeltas.YER) || 0).toFixed(2), is_active: true }
                                ];
                                Object.keys(currDeltas).forEach(function (extraCurr) {
                                    var up = String(extraCurr || '').toUpperCase();
                                    if (up && up !== 'SAR' && up !== 'YER' && Math.abs(Number(currDeltas[extraCurr]) || 0) > 0.009) {
                                        offlineAccounts.push({
                                            id: null,
                                            currency_code: up,
                                            opening_balance: '0.00',
                                            current_balance: Number(currDeltas[extraCurr]).toFixed(2),
                                            is_active: true
                                        });
                                    }
                                });
                                return {
                                    id: 'offline_' + item.client_uuid,
                                    client_uuid: item.client_uuid,
                                    name: p.name || 'بقالة جديدة',
                                    phone: p.phone || null,
                                    phone_local: localPh || null,
                                    region_id: p.region_id,
                                    address: p.address || null,
                                    current_balance: calcBal.toFixed(2),
                                    accounts: offlineAccounts,
                                    credit_limit: '0.00',
                                    last_transaction_at: null,
                                    pending_sync: item.status === 'pending',
                                    sync_failed: item.status === 'failed',
                                    sync_error: item.error_message || null
                                };
                            });
                    },

                    get mergedCustomers() {
                        var pendingUpdates = this.outboxItems.filter(function (item) {
                            return item.entity_type === 'customer_update';
                        });

                        function applyPendingUpdate(cust) {
                            var matchUpdate = null;
                            pendingUpdates.forEach(function (upd) {
                                var p = upd.payload || {};
                                var matchById = p.customer_id && cust.id && !window.JawasOffline.isOfflineId(cust.id) && Number(p.customer_id) === Number(cust.id);
                                var matchByUuid = p.customer_client_uuid && cust.client_uuid && String(p.customer_client_uuid).toLowerCase() === String(cust.client_uuid).toLowerCase();
                                if (matchById || matchByUuid) {
                                    matchUpdate = upd;
                                }
                            });
                            if (!matchUpdate || !matchUpdate.payload) {
                                return cust;
                            }
                            var up = matchUpdate.payload;
                            var meta = matchUpdate.meta || {};
                            var phLocal = meta.phone_local !== undefined
                                ? meta.phone_local
                                : (window.JawasApi ? window.JawasApi.formatLocalPhone(up.phone) : '');
                            return Object.assign({}, cust, {
                                name: up.name || cust.name,
                                phone: up.phone !== undefined ? up.phone : cust.phone,
                                phone_local: phLocal || null,
                                region_id: up.region_id !== undefined ? Number(up.region_id) : cust.region_id,
                                address: up.address !== undefined ? up.address : cust.address,
                                pending_update_sync: matchUpdate.status === 'pending'
                            });
                        }

                        var serverOnly = this.customers.filter(function (c) {
                            return !c.pending_sync && !c.sync_failed;
                        });
                        return this.offlineCustomers.concat(serverOnly).map(applyPendingUpdate);
                    },

                    get sortedMergedCustomers() {
                        return window.sortCustomersArabic(this.mergedCustomers);
                    },

                    syncCustomerRecord: function (updatedCustomer) {
                        if (!updatedCustomer) {
                            return;
                        }
                        var mergedRecord = Object.assign({}, updatedCustomer);
                        var idx = this.customers.findIndex(function (c) {
                            var sameId = updatedCustomer.id && c.id && !window.JawasOffline.isOfflineId(c.id) && Number(c.id) === Number(updatedCustomer.id);
                            var sameUuid = updatedCustomer.client_uuid && c.client_uuid && String(c.client_uuid).toLowerCase() === String(updatedCustomer.client_uuid).toLowerCase();
                            return sameId || sameUuid;
                        });
                        if (idx >= 0) {
                            mergedRecord = Object.assign({}, this.customers[idx], updatedCustomer);
                            this.customers.splice(idx, 1, mergedRecord);
                        } else if (updatedCustomer.id && !window.JawasOffline.isOfflineId(updatedCustomer.id)) {
                            this.customers.push(mergedRecord);
                        }
                        this.customers = window.sortCustomersArabic(this.customers);
                        this.persistOptimisticSnapshot();
                        window.dispatchEvent(new CustomEvent('jawas:customer-updated', { detail: mergedRecord }));
                    },

                    customerByAnyId: function (idOrUuid) {
                        if (idOrUuid === undefined || idOrUuid === null || idOrUuid === '') {
                            return null;
                        }
                        var targetStr = String(idOrUuid);
                        var targetLower = targetStr.toLowerCase();
                        return this.mergedCustomers.find(function (c) {
                            if (String(c.id) === targetStr) {
                                return true;
                            }
                            if (c.client_uuid && String(c.client_uuid).toLowerCase() === targetLower) {
                                return true;
                            }
                            if (c.client_uuid && ('offline_' + String(c.client_uuid).toLowerCase()) === targetLower) {
                                return true;
                            }
                            return false;
                        }) || null;
                    },

                    outboxEntityLabel: function (entityType) {
                        var labels = {
                            customer: 'إضافة بقالة جديدة',
                            customer_update: 'تعديل بيانات بقالة',
                            custody: 'استلام عهدة بضاعة',
                            invoice: 'فاتورة مبيعات ميدانية',
                            payment: 'سند تحصيل دفعة',
                            return: 'مرتجع مبيعات',
                            print: 'توثيق طباعة إيصال'
                        };
                        return labels[entityType] || entityType;
                    },

                    outboxItemTitle: function (item) {
                        if (item.meta && item.meta.title) {
                            return item.meta.title;
                        }
                        if (item.entity_type === 'return' && item.meta && item.meta.invoice_number) {
                            return 'مرتجع — ' + item.meta.invoice_number;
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
                        this.outboxModalOpen = true;
                        if (this.outboxFailedCount === 0 && this.outboxPendingCount > 0 && this.isOnline) {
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
                        var match = (this.outboxItems || []).find(function (it) {
                            return String(it.client_uuid) === String(clientUuid);
                        });
                        this.openConfirm({
                            title: 'حذف عملية من صندوق المزامنة',
                            message: 'سيتم حذف هذه العملية المحلية نهائياً ولن يتم إرسالها إلى النظام.',
                            targetLabel: match && match.meta && match.meta.title ? match.meta.title : 'عملية محلية بانتظار المزامنة',
                            confirmText: 'حذف نهائي',
                            variant: 'danger',
                            onConfirm: function () {
                                return window.JawasOffline.remove(clientUuid).then(function () {
                                    return self.reloadOutbox().then(function () {
                                        self.notify('تم حذف العملية من صندوق المزامنة المحلي.', 'warning');
                                        if (self.outboxItems.length === 0) {
                                            self.outboxModalOpen = false;
                                        }
                                    });
                                });
                            }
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
                        this.customers = window.sortCustomersArabic(Array.isArray(data.customers) ? data.customers : []);
                        this.salesReturns = Array.isArray(data.sales_returns) ? data.sales_returns : [];
                        this.lastSyncTime = window.JawasApi ? window.JawasApi.getLastSyncLabel() : 'الآن';

                        this.syncNewStoreDefaultRegion(true);
                    },

                    applyOptimisticCustodyStock: function (displayItems) {
                        var self = this;
                        var updatedStocks = this.vanStocks.map(function (s) {
                            return Object.assign({}, s);
                        });

                        (displayItems || []).forEach(function (item) {
                            var prod = self.productById(item.product_id);
                            var upc = Math.max(1, Number((prod && prod.units_per_carton) || item.units_per_carton_snapshot || 1));
                            var lName = (prod && (prod.major_unit_name || prod.large_unit_name)) || 'كرتون';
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
                        this.persistOptimisticSnapshot();
                    },

                    /**
                     * Optimistically deduct van_stocks, update customer balance, clearance quota, and expected_cash after an invoice.
                     */
                    applyLocalInvoiceEffects: function (effect) {
                        var self = this;
                        var deductedLines = effect.lines || [];

                        this.vanStocks = this.vanStocks.map(function (stock) {
                            var matchLine = deductedLines.find(function (l) {
                                return Number(l.product_id) === Number(stock.product_id);
                            });
                            if (!matchLine) {
                                return stock;
                            }
                            var prod = self.productById(stock.product_id);
                            var upc = Math.max(1, Number((prod && prod.units_per_carton) || matchLine.units_per_carton || 1));
                            var lName = (prod && (prod.major_unit_name || prod.large_unit_name)) || 'كرتون';
                            var sName = (prod && prod.small_unit_name) || 'باكت';
                            var nextBase = Math.max(0, (Number(stock.quantity_base_units) || 0) - (Number(matchLine.base_units_qty) || 0));

                            return Object.assign({}, stock, {
                                quantity_base_units: nextBase,
                                cartons: Math.floor(nextBase / upc),
                                packets: nextBase % upc,
                                formatted: formatStockArabic(nextBase, upc, lName, sName),
                                updated_at: new Date().toISOString()
                            });
                        });

                        // Update clearance quota locally if any clearance (carton or base-unit) was applied
                        this.products = this.products.map(function (prod) {
                            var clrLine = deductedLines.find(function (l) {
                                return Number(l.product_id) === Number(prod.id) &&
                                    l.is_clearance &&
                                    ((Number(l.base_units_qty) || 0) > 0 || (Number(l.cartons_qty) || 0) > 0);
                            });
                            if (!clrLine) {
                                return prod;
                            }
                            var nextProd = Object.assign({}, prod);
                            var upc = Math.max(1, Number(prod.units_per_carton) || 1);
                            var usedCartons = Number(clrLine.cartons_qty) || 0;
                            var usedUnits = Number(clrLine.small_units_qty) || 0;
                            var usedBase = Number(clrLine.base_units_qty) || ((usedCartons * upc) + usedUnits);
                            var isCartonOnlyProd = Boolean(prod.is_carton_only) || upc === 1;
                            var isPacketClearance = Boolean(
                                clrLine.clearance_allows_small_units ||
                                prod.clearance_allows_small_units ||
                                (prod.clearance_scope === 'distributor' && !isCartonOnlyProd && (
                                    prod.effective_clearance_unit_price !== undefined ||
                                    prod.clearance_remaining_base_units !== undefined
                                ))
                            );

                            if (prod.effective_is_clearance_active) {
                                if (isPacketClearance && prod.clearance_remaining_base_units != null) {
                                    var nextRemBase = Math.max(0, Number(prod.clearance_remaining_base_units) - usedBase);
                                    nextProd.clearance_remaining_base_units = nextRemBase;
                                    nextProd.clearance_remaining_cartons = Math.floor(nextRemBase / upc);
                                    if (nextRemBase <= 0) {
                                        nextProd.effective_is_clearance_active = false;
                                    }
                                } else if (prod.clearance_remaining_cartons != null) {
                                    var nextRemCartons = Math.max(0, Number(prod.clearance_remaining_cartons) - usedCartons);
                                    nextProd.clearance_remaining_cartons = nextRemCartons;
                                    if (prod.clearance_remaining_base_units != null) {
                                        nextProd.clearance_remaining_base_units = nextRemCartons * upc;
                                    }
                                    if (nextRemCartons <= 0) {
                                        nextProd.effective_is_clearance_active = false;
                                    }
                                }
                            }

                            if (Array.isArray(prod.clearance_discounts) && prod.clearance_discounts.length > 0) {
                                var consumed = usedCartons * upc;
                                nextProd.clearance_discounts = prod.clearance_discounts.map(function (d, idx) {
                                    if (idx !== 0) {
                                        return d;
                                    }
                                    var nextUsed = (Number(d.used_base_units) || 0) + consumed;
                                    var nextRem = Math.max(0, (Number(d.max_base_units) || 0) - nextUsed);
                                    return Object.assign({}, d, {
                                        used_base_units: nextUsed,
                                        remaining_base_units: nextRem
                                    });
                                }).filter(function (d) {
                                    return d.remaining_base_units === undefined || Number(d.remaining_base_units) > 0;
                                });
                            }

                            return nextProd;
                        });

                        // Update customer accounts & aggregate balance if numeric server customer
                        var remainingCredit = Number(effect.remaining_credit_base) || 0;
                        var exactNewBalance = effect.server_customer_balance;
                        var accountChanges = Array.isArray(effect.account_changes) ? effect.account_changes : [];
                        if (accountChanges.length === 0 && (effect.account_currency_code || effect.currency_code)) {
                            accountChanges = [{
                                currency_code: String(effect.account_currency_code || effect.currency_code || 'SAR').toUpperCase(),
                                remaining_delta: Number(effect.remaining_credit_original != null ? effect.remaining_credit_original : remainingCredit) || 0
                            }];
                        }

                        if (effect.customer_id && !window.JawasOffline.isOfflineId(effect.customer_id)) {
                            this.customers = this.customers.map(function (c) {
                                if (Number(c.id) !== Number(effect.customer_id)) {
                                    return c;
                                }
                                var nextAccounts = Array.isArray(c.accounts) ? c.accounts.map(function (acc) {
                                    var ch = accountChanges.find(function (x) {
                                        return String(x.currency_code).toUpperCase() === String(acc.currency_code).toUpperCase();
                                    });
                                    if (!ch) {
                                        return acc;
                                    }
                                    var nextAccBal = ch.exact_balance !== undefined && ch.exact_balance !== null
                                        ? Number(ch.exact_balance)
                                        : (Math.round(((Number(acc.current_balance) || 0) + (Number(ch.remaining_delta) || 0)) * 100) / 100);
                                    return Object.assign({}, acc, {
                                        current_balance: nextAccBal.toFixed(2)
                                    });
                                }) : c.accounts;

                                var nextBal = exactNewBalance !== undefined && exactNewBalance !== null
                                    ? Number(exactNewBalance)
                                    : (Math.round(((Number(c.current_balance) || 0) + remainingCredit) * 100) / 100);
                                return Object.assign({}, c, {
                                    current_balance: nextBal.toFixed(2),
                                    accounts: nextAccounts,
                                    last_transaction_at: new Date().toISOString()
                                });
                            });
                        }

                        // Increment open settlement cycle expected_cash & cash_boxes
                        var paidBase = Number(effect.paid_amount_base) || 0;
                        var boxDeltas = Array.isArray(effect.cash_box_deltas) ? effect.cash_box_deltas : [];
                        if (boxDeltas.length === 0 && (Number(effect.paid_amount_original) || 0) > 0 && effect.paid_currency_code) {
                            boxDeltas = [{
                                currency_code: String(effect.paid_currency_code).toUpperCase(),
                                amount: Number(effect.paid_amount_original) || 0
                            }];
                        }
                        if ((paidBase > 0 || boxDeltas.length > 0) && this.settlementCycle) {
                            var nextCash = Math.round(((Number(this.settlementCycle.expected_cash) || 0) + paidBase) * 100) / 100;
                            var nextBoxes = Array.isArray(this.settlementCycle.cash_boxes)
                                ? this.settlementCycle.cash_boxes.map(function (b) { return Object.assign({}, b); })
                                : [];
                            boxDeltas.forEach(function (d) {
                                var amtD = Number(d.amount) || 0;
                                var codeD = String(d.currency_code || '').toUpperCase();
                                if (amtD <= 0 || !codeD) {
                                    return;
                                }
                                var ex = nextBoxes.find(function (b) { return String(b.currency_code).toUpperCase() === codeD; });
                                if (ex) {
                                    ex.expected_amount = (Math.round(((Number(ex.expected_amount) || 0) + amtD) * 100) / 100).toFixed(2);
                                } else {
                                    nextBoxes.push({ id: null, currency_code: codeD, expected_amount: amtD.toFixed(2), delivered_amount: '0.00' });
                                }
                            });
                            this.settlementCycle = Object.assign({}, this.settlementCycle, {
                                expected_cash: nextCash.toFixed(2),
                                cash_boxes: nextBoxes
                            });
                        }

                        this.persistOptimisticSnapshot();
                    },

                    /**
                     * Optimistically decrement customer balance & increment expected_cash after a standalone payment.
                     */
                    applyLocalPaymentEffects: function (effect) {
                        var amountBase = Number(effect.amount_base) || 0;
                        var accountAmount = Number(effect.account_amount != null ? effect.account_amount : amountBase) || 0;
                        var accountCurr = String(effect.account_currency_code || effect.currency_code || 'SAR').toUpperCase();
                        var paidCurr = String(effect.paid_currency_code || effect.currency_code || accountCurr).toUpperCase();
                        var paidAmt = Number(effect.paid_amount != null ? effect.paid_amount : amountBase) || 0;
                        var exactNewBalance = effect.server_customer_balance;

                        if (effect.customer_id && !window.JawasOffline.isOfflineId(effect.customer_id)) {
                            this.customers = this.customers.map(function (c) {
                                if (Number(c.id) !== Number(effect.customer_id)) {
                                    return c;
                                }
                                var nextAccounts = Array.isArray(c.accounts) ? c.accounts.map(function (acc) {
                                    var matchesId = effect.customer_account_id && Number(acc.id) === Number(effect.customer_account_id);
                                    var matchesCurr = String(acc.currency_code || '').toUpperCase() === accountCurr;
                                    if (!matchesId && !matchesCurr) {
                                        return acc;
                                    }
                                    var nextAccBal = Math.round(((Number(acc.current_balance) || 0) - accountAmount) * 100) / 100;
                                    return Object.assign({}, acc, {
                                        current_balance: nextAccBal.toFixed(2)
                                    });
                                }) : c.accounts;

                                var nextBal = exactNewBalance !== undefined && exactNewBalance !== null
                                    ? Number(exactNewBalance)
                                    : (Math.round(((Number(c.current_balance) || 0) - amountBase) * 100) / 100);
                                return Object.assign({}, c, {
                                    current_balance: nextBal.toFixed(2),
                                    accounts: nextAccounts,
                                    last_transaction_at: new Date().toISOString()
                                });
                            });
                        }

                        if ((amountBase > 0 || paidAmt > 0) && this.settlementCycle) {
                            var nextCash = Math.round(((Number(this.settlementCycle.expected_cash) || 0) + amountBase) * 100) / 100;
                            var nextBoxes = Array.isArray(this.settlementCycle.cash_boxes)
                                ? this.settlementCycle.cash_boxes.map(function (b) { return Object.assign({}, b); })
                                : [];
                            if (paidAmt > 0 && paidCurr) {
                                var ex = nextBoxes.find(function (b) { return String(b.currency_code).toUpperCase() === paidCurr; });
                                if (ex) {
                                    ex.expected_amount = (Math.round(((Number(ex.expected_amount) || 0) + paidAmt) * 100) / 100).toFixed(2);
                                } else {
                                    nextBoxes.push({ id: null, currency_code: paidCurr, expected_amount: paidAmt.toFixed(2), delivered_amount: '0.00' });
                                }
                            }
                            this.settlementCycle = Object.assign({}, this.settlementCycle, {
                                expected_cash: nextCash.toFixed(2),
                                cash_boxes: nextBoxes
                            });
                        }

                        this.persistOptimisticSnapshot();
                    },

                    // --- Thermal Receipt Modal Helpers ---
                    customerMetaString: function (customerObj, fallbackObj) {
                        var src = customerObj || fallbackObj;
                        if (!src) {
                            return '';
                        }
                        var regionId = src.region_id || (fallbackObj && fallbackObj.customer_region_id);
                        var region = src.region || src.customer_region || (regionId ? this.regionNameById(regionId) : '');
                        var addr = src.address || src.customer_address || '';
                        var ph = this.localPhone(src) || (src.customer_phone_local || '') || (fallbackObj && fallbackObj.customer_phone_local) || '';

                        var locParts = [];
                        if (region && region !== 'غير محدد') {
                            locParts.push(String(region).trim());
                        }
                        if (addr && String(addr).trim() !== '') {
                            locParts.push(String(addr).trim());
                        }
                        var locStr = locParts.join(' - ');

                        var sections = [];
                        if (locStr) {
                            sections.push(locStr);
                        }
                        if (ph && String(ph).trim() !== '') {
                            sections.push(String(ph).trim());
                        }
                        return sections.join(' | ');
                    },

                    formatReceiptItemBreakdown: function (cartons, smalls, largeName, smallName, cPrice, sPrice, unitsPerCarton, currencyCode) {
                        var upc = Math.max(1, Number(unitsPerCarton) || 12);
                        var sym = window.currencySymbol(currencyCode || 'SAR');
                        var parts = [];
                        if (cartons > 0) {
                            parts.push(cartons + ' ' + largeName + ' × ' + formatMoney(cPrice) + ' ' + sym);
                        }
                        if (smalls > 0 && upc !== 1) {
                            parts.push(smalls + ' ' + smallName + ' × ' + formatMoney(sPrice) + ' ' + sym);
                        }
                        return parts.join(' + ');
                    },

                    normalizeInvoiceReceipt: function (invoiceData, customerFallback) {
                        var self = this;
                        if (!invoiceData) {
                            return null;
                        }
                        var cust = this.customerByAnyId(invoiceData.customer_id || invoiceData.customer_client_uuid) || customerFallback || null;
                        var isOffline = Boolean(invoiceData.is_offline || invoiceData.pending_sync || !invoiceData.id || window.JawasOffline.isOfflineId(invoiceData.id));
                        var invCurrCode = String(invoiceData.account_currency_code || invoiceData.currency_code || 'SAR').toUpperCase();
                        var invCurrSym = window.currencySymbol(invCurrCode);

                        var firstPayment = Array.isArray(invoiceData.payments) && invoiceData.payments.length > 0
                            ? invoiceData.payments[0]
                            : null;
                        var paidCurrCode = String(
                            (firstPayment && (firstPayment.paid_currency_code || firstPayment.currency_code))
                            || invoiceData.paid_currency_code
                            || invoiceData.currency_code
                            || invCurrCode
                        ).toUpperCase();

                        var mappedItems = (invoiceData.items || []).map(function (item) {
                            var prod = self.productById(item.product_id);
                            var upc = Math.max(1, Number(item.units_per_carton != null ? item.units_per_carton : (prod && prod.units_per_carton != null ? prod.units_per_carton : 12)) || 12);
                            var largeName = item.major_unit_name || item.large_unit_name || (prod && (prod.major_unit_name || prod.large_unit_name)) || 'كرتون';
                            var smallName = item.small_unit_name || (prod && prod.small_unit_name) || 'حبة';
                            var itemCurr = String(item.currency_code || (prod && prod.currency_code) || invCurrCode).toUpperCase();

                            var cartons = Number(item.cartons_qty) || 0;
                            var smalls = upc === 1 ? 0 : (Number(item.small_units_qty) || 0);
                            if (upc === 1 && cartons === 0 && (Number(item.small_units_qty) || 0) > 0) {
                                cartons = Number(item.small_units_qty) || 0;
                            }
                            if (cartons === 0 && smalls === 0) {
                                var baseUnits = Number(item.base_units_qty != null ? item.base_units_qty : item.base_units_deducted) || 0;
                                if (baseUnits > 0) {
                                    cartons = Math.floor(baseUnits / upc);
                                    smalls = upc === 1 ? 0 : (baseUnits % upc);
                                }
                            }

                            var cPrice = Number(
                                (item.carton_price != null && Number(item.carton_price) > 0)
                                    ? item.carton_price
                                    : (Number(item.carton_price_snapshot) > 0
                                        ? item.carton_price_snapshot
                                        : (prod ? prod.carton_price : 0))
                            ) || 0;

                            var sPrice = Number(
                                (item.small_unit_price != null && Number(item.small_unit_price) > 0)
                                    ? item.small_unit_price
                                    : (Number(item.small_unit_price_snapshot) > 0
                                        ? item.small_unit_price_snapshot
                                        : (prod ? prod.small_unit_price : 0))
                            ) || 0;

                            var breakdownText = self.formatReceiptItemBreakdown(cartons, smalls, largeName, smallName, cPrice, sPrice, upc, itemCurr);
                            var lineTotalVal = Number(
                                item.line_total_original != null
                                    ? item.line_total_original
                                    : (item.line_total != null ? item.line_total : item.line_total_base)
                            ) || 0;
                            var lineDiscountVal = Number(
                                item.discount_amount_original != null
                                    ? item.discount_amount_original
                                    : (item.discount_amount != null ? item.discount_amount : item.discount_amount_base)
                            ) || 0;

                            return {
                                name: item.product_name || item.name || (prod && prod.name) || ('صنف #' + item.product_id),
                                currency_code: itemCurr,
                                currency_symbol: window.currencySymbol(itemCurr),
                                cartons_qty: cartons,
                                small_units_qty: smalls,
                                carton_price: cPrice,
                                small_unit_price: sPrice,
                                small_unit_name: smallName,
                                breakdown_text: breakdownText,
                                is_clearance: Boolean(item.is_clearance || item.clearance_discount_applied),
                                discount_amount: lineDiscountVal,
                                line_total: lineTotalVal
                            };
                        });

                        var custAcc = cust ? this.customerAccountForCurrency(cust, invCurrCode) : null;
                        var resolvedBalance = custAcc
                            ? Number(custAcc.current_balance)
                            : (invoiceData.customer_account_balance !== undefined && invoiceData.customer_account_balance !== null
                                ? Number(invoiceData.customer_account_balance)
                                : (invoiceData.customer_balance !== undefined && invoiceData.customer_balance !== null
                                    ? Number(invoiceData.customer_balance)
                                    : (cust ? Number(cust.current_balance) : null)));

                        var grandOrig = Number(
                            invoiceData.grand_total_original != null
                                ? invoiceData.grand_total_original
                                : (invoiceData.grand_total != null ? invoiceData.grand_total : invoiceData.grand_total_base)
                        ) || 0;
                        var discountOrig = Number(
                            invoiceData.discount_total_original != null
                                ? invoiceData.discount_total_original
                                : (invoiceData.discount_total != null ? invoiceData.discount_total : invoiceData.discount_total_base)
                        ) || 0;
                        var subtotalOrig = Number(
                            invoiceData.subtotal_original != null
                                ? invoiceData.subtotal_original
                                : (invoiceData.subtotal != null ? invoiceData.subtotal : (grandOrig + discountOrig))
                        ) || 0;

                        var paidAccountAmt = firstPayment && firstPayment.account_amount != null
                            ? Number(firstPayment.account_amount)
                            : Number(
                                invoiceData.paid_amount_account != null
                                    ? invoiceData.paid_amount_account
                                    : (invoiceData.paid_amount_original != null ? invoiceData.paid_amount_original : invoiceData.paid_amount)
                            ) || 0;
                        var paidActualAmt = firstPayment && firstPayment.paid_amount != null
                            ? Number(firstPayment.paid_amount)
                            : Number(
                                invoiceData.paid_amount_actual != null
                                    ? invoiceData.paid_amount_actual
                                    : (invoiceData.paid_amount_original != null ? invoiceData.paid_amount_original : paidAccountAmt)
                            ) || 0;
                        var remainingOrig = Number(
                            invoiceData.remaining_amount_original != null
                                ? invoiceData.remaining_amount_original
                                : Math.max(0, grandOrig - paidAccountAmt)
                        ) || 0;
                        var receiptSummary = (firstPayment && firstPayment.receipt_summary)
                            || invoiceData.receipt_summary
                            || '';
                        if (!receiptSummary && paidActualAmt > 0 && paidCurrCode !== invCurrCode) {
                            var usedRate = Number((firstPayment && firstPayment.exchange_rate) || invoiceData.exchange_rate || this.fxSnapshot(paidCurrCode, invCurrCode)) || 1;
                            receiptSummary = 'تم استلام ' + formatMoney(paidActualAmt) + ' ' + window.currencySymbol(paidCurrCode) +
                                ' وتقييدها بمبلغ ' + formatMoney(paidAccountAmt) + ' ' + invCurrSym +
                                ' في حساب ' + invCurrCode + ' (بسعر صرف ' + formatExchangeRate(usedRate) + ')';
                        }

                        var rawPhone = (cust && cust.phone) || invoiceData.customer_phone || invoiceData.customer_phone_local || '';
                        var whatsappPhone = window.JawasApi && rawPhone ? (window.JawasApi.normalizeYemeniPhone(rawPhone) || '') : '';

                        return {
                            type: 'invoice',
                            server_id: isOffline ? null : Number(invoiceData.id),
                            client_uuid: invoiceData.client_uuid || null,
                            is_offline: isOffline,
                            number: invoiceData.invoice_number || shortOfflineRef('OFF-INV', invoiceData.client_uuid),
                            timestamp_label: formatReceiptDateTime(invoiceData.device_created_at || invoiceData.created_at),
                            distributor_name: this.distributorName,
                            customer_name: invoiceData.customer_name || (cust ? cust.name : 'عميل نقدي'),
                            customer_meta: invoiceData.customer_meta || this.customerMetaString(cust, invoiceData),
                            customer_whatsapp_phone: whatsappPhone,
                            payment_type_label: paymentTypeArabicLabel(invoiceData.payment_type || invoiceData.payment_status),
                            currency_code: invCurrCode,
                            currency_symbol: invCurrSym,
                            paid_currency_code: paidCurrCode,
                            paid_currency_symbol: window.currencySymbol(paidCurrCode),
                            is_cross_currency_payment: paidActualAmt > 0 && paidCurrCode !== invCurrCode,
                            exchange_rate: Number((firstPayment && firstPayment.exchange_rate) || invoiceData.exchange_rate) || 1,
                            is_foreign_currency: invCurrCode !== 'YER',
                            subtotal_original: subtotalOrig,
                            discount_total_original: discountOrig,
                            grand_total_original: grandOrig,
                            paid_amount_original: paidActualAmt,
                            paid_amount_account: paidAccountAmt,
                            remaining_amount_original: remainingOrig,
                            receipt_summary: receiptSummary,
                            subtotal_base: Number(invoiceData.subtotal_base != null ? invoiceData.subtotal_base : subtotalOrig) || 0,
                            discount_total_base: Number(invoiceData.discount_total_base != null ? invoiceData.discount_total_base : discountOrig) || 0,
                            grand_total_base: Number(invoiceData.grand_total_base != null ? invoiceData.grand_total_base : grandOrig) || 0,
                            paid_amount_base: Number(invoiceData.paid_amount_base != null ? invoiceData.paid_amount_base : paidAccountAmt) || 0,
                            remaining_credit_base: Number(invoiceData.remaining_credit_base != null ? invoiceData.remaining_credit_base : remainingOrig) || 0,
                            customer_balance: resolvedBalance,
                            customer_balance_currency: invCurrCode,
                            print_count: Number(invoiceData.print_count) || 0,
                            items: mappedItems,
                            raw_invoice: invoiceData
                        };
                    },

                    openInvoiceReceipt: function (invoiceDataOrResponse, customerFallback) {
                        var self = this;
                        if (!invoiceDataOrResponse) {
                            return;
                        }
                        var rawList = null;
                        if (Array.isArray(invoiceDataOrResponse)) {
                            rawList = invoiceDataOrResponse;
                        } else if (invoiceDataOrResponse.is_split && Array.isArray(invoiceDataOrResponse.invoices)) {
                            rawList = invoiceDataOrResponse.invoices;
                        } else if (Array.isArray(invoiceDataOrResponse.invoices) && invoiceDataOrResponse.invoices.length > 0) {
                            rawList = invoiceDataOrResponse.invoices;
                        }

                        if (rawList && rawList.length > 1) {
                            var normalizedList = rawList.map(function (inv) {
                                return self.normalizeInvoiceReceipt(inv, customerFallback);
                            }).filter(Boolean);
                            this.activeSplitReceipts = normalizedList;
                            this.activeSplitIndex = 0;
                            this.activeReceipt = normalizedList[0] || null;
                            this.receiptModalOpen = Boolean(this.activeReceipt);
                            return;
                        }

                        var singleRaw = (rawList && rawList.length === 1) ? rawList[0] : invoiceDataOrResponse;
                        this.activeSplitReceipts = [];
                        this.activeSplitIndex = 0;
                        this.activeReceipt = this.normalizeInvoiceReceipt(singleRaw, customerFallback);
                        this.receiptModalOpen = Boolean(this.activeReceipt);
                    },

                    selectSplitReceipt: function (idx, autoPrint) {
                        if (!Array.isArray(this.activeSplitReceipts) || !this.activeSplitReceipts[idx]) {
                            return;
                        }
                        this.activeSplitIndex = idx;
                        this.activeReceipt = this.activeSplitReceipts[idx];
                        if (autoPrint) {
                            var self = this;
                            this.$nextTick(function () {
                                self.printActiveReceipt();
                            });
                        }
                    },

                    openPaymentReceipt: function (paymentData, customerFallback) {
                        if (!paymentData) {
                            return;
                        }
                        var cust = this.customerByAnyId(paymentData.customer_id || paymentData.customer_client_uuid) || customerFallback || null;
                        var isOffline = Boolean(paymentData.is_offline || paymentData.pending_sync || !paymentData.id || window.JawasOffline.isOfflineId(paymentData.id));
                        var paidCurrCode = String(paymentData.paid_currency_code || paymentData.currency_code || 'SAR').toUpperCase();
                        var accCurrCode = String(paymentData.account_currency_code || paymentData.currency_code || paidCurrCode).toUpperCase();
                        var paidAmt = Number(paymentData.paid_amount != null ? paymentData.paid_amount : (paymentData.amount_original != null ? paymentData.amount_original : paymentData.amount)) || 0;
                        var accAmt = Number(paymentData.account_amount != null ? paymentData.account_amount : (paymentData.amount_base != null ? paymentData.amount_base : paidAmt)) || 0;
                        var usedRate = Number(paymentData.exchange_rate || paymentData.exchange_rate_snapshot || this.fxSnapshot(paidCurrCode, accCurrCode)) || 1;

                        var receiptSummary = paymentData.receipt_summary || '';
                        if (!receiptSummary) {
                            if (paidCurrCode === accCurrCode) {
                                receiptSummary = 'تم استلام ' + formatMoney(paidAmt) + ' ' + window.currencySymbol(paidCurrCode) + ' وقيده في حساب ' + accCurrCode;
                            } else {
                                receiptSummary = 'تم استلام ' + formatMoney(paidAmt) + ' ' + window.currencySymbol(paidCurrCode) +
                                    ' وتقييدها بمبلغ ' + formatMoney(accAmt) + ' ' + window.currencySymbol(accCurrCode) +
                                    ' في حساب ' + accCurrCode + ' (بسعر صرف ' + formatExchangeRate(usedRate) + ')';
                            }
                        }

                        var custAcc = cust ? this.customerAccountForCurrency(cust, accCurrCode) : null;
                        var resolvedBalance = custAcc
                            ? Number(custAcc.current_balance)
                            : (paymentData.customer_balance !== undefined && paymentData.customer_balance !== null
                                ? Number(paymentData.customer_balance)
                                : (cust ? Number(cust.current_balance) : null));
                        var rawPhone = (cust && cust.phone) || paymentData.customer_phone || paymentData.customer_phone_local || '';
                        var whatsappPhone = window.JawasApi && rawPhone ? (window.JawasApi.normalizeYemeniPhone(rawPhone) || '') : '';

                        this.activeSplitReceipts = [];
                        this.activeSplitIndex = 0;
                        this.activeReceipt = {
                            type: 'payment',
                            server_id: isOffline ? null : Number(paymentData.id),
                            client_uuid: paymentData.client_uuid || null,
                            is_offline: isOffline,
                            number: paymentData.receipt_number || shortOfflineRef('OFF-PAY', paymentData.client_uuid),
                            timestamp_label: formatReceiptDateTime(paymentData.device_created_at || paymentData.created_at),
                            distributor_name: paymentData.distributor_name || this.distributorName,
                            customer_name: paymentData.customer_name || (cust ? cust.name : 'عميل'),
                            customer_meta: paymentData.customer_meta || this.customerMetaString(cust, paymentData),
                            customer_whatsapp_phone: whatsappPhone,
                            currency_code: paidCurrCode,
                            currency_symbol: window.currencySymbol(paidCurrCode),
                            paid_currency_code: paidCurrCode,
                            paid_currency_symbol: window.currencySymbol(paidCurrCode),
                            account_currency_code: accCurrCode,
                            account_currency_symbol: window.currencySymbol(accCurrCode),
                            is_cross_currency: paidCurrCode !== accCurrCode,
                            exchange_rate: usedRate,
                            is_foreign_currency: paidCurrCode !== accCurrCode,
                            paid_amount: paidAmt,
                            account_amount: accAmt,
                            amount_original: paidAmt,
                            amount_base: Number(paymentData.amount_base != null ? paymentData.amount_base : accAmt) || 0,
                            receipt_summary: receiptSummary,
                            invoice_number: paymentData.invoice_number || null,
                            note: paymentData.note || paymentData.notes || '',
                            customer_balance: resolvedBalance,
                            customer_balance_currency: accCurrCode,
                            print_count: Number(paymentData.print_count) || 0
                        };

                        this.receiptModalOpen = true;
                    },

                    buildReceiptWhatsAppText: function (rec) {
                        if (!rec) {
                            return '';
                        }
                        if (rec.type === 'payment') {
                            var payLines = [
                                'سند قبض — شركة جواس',
                                'رقم السند: ' + rec.number,
                                'العميل: ' + rec.customer_name,
                                'التاريخ: ' + rec.timestamp_label,
                                rec.receipt_summary || ('المبلغ المستلم: ' + formatMoney(rec.paid_amount) + ' ' + rec.paid_currency_symbol)
                            ];
                            if (rec.customer_balance !== null && rec.customer_balance !== undefined) {
                                payLines.push('الرصيد الحالي (' + (rec.account_currency_code || rec.currency_code) + '): ' + window.JawasBalance.text(rec.customer_balance, rec.account_currency_code || rec.currency_code));
                            }
                            return payLines.join('\n');
                        }
                        var sym = rec.currency_symbol || window.currencySymbol(rec.currency_code);
                        var invLines = [
                            'فاتورة مبيعات (' + rec.currency_code + ') — شركة جواس',
                            'رقم الفاتورة: ' + rec.number,
                            'العميل: ' + rec.customer_name,
                            'التاريخ: ' + rec.timestamp_label,
                            '----------------'
                        ];
                        (rec.items || []).forEach(function (it) {
                            invLines.push(it.name + ': ' + (it.breakdown_text ? it.breakdown_text + ' = ' : '') + formatMoney(it.line_total) + ' ' + sym);
                        });
                        invLines.push('----------------');
                        invLines.push('الصافي: ' + formatMoney(rec.grand_total_original) + ' ' + sym);
                        if (Number(rec.paid_amount_account) > 0) {
                            invLines.push('المدفوع: ' + (rec.receipt_summary || (formatMoney(rec.paid_amount_account) + ' ' + sym)));
                        }
                        invLines.push('المتبقي آجل: ' + formatMoney(rec.remaining_amount_original) + ' ' + sym);
                        if (rec.customer_balance !== null && rec.customer_balance !== undefined) {
                            invLines.push('الرصيد (' + rec.currency_code + '): ' + window.JawasBalance.text(rec.customer_balance, rec.currency_code));
                        }
                        return invLines.join('\n');
                    },

                    shareReceiptWhatsApp: function (recOverride) {
                        var rec = recOverride || this.activeReceipt;
                        if (!rec) {
                            return;
                        }
                        var phone = String(rec.customer_whatsapp_phone || '').replace(/[^0-9]/g, '');
                        var msg = this.buildReceiptWhatsAppText(rec);
                        window.open('https://wa.me/' + phone + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
                    },

                    closeReceiptModal: function () {
                        this.receiptModalOpen = false;
                        this.activeSplitReceipts = [];
                        this.activeSplitIndex = 0;
                    },

                    printActiveReceipt: function () {
                        var self = this;
                        var rec = this.activeReceipt;
                        if (!rec || this.printingReceipt) {
                            return;
                        }

                        this.printingReceipt = true;
                        window.jawasHaptic(10);

                        // Trigger isolated <iframe> print preview ONLY for #thermal-receipt-paper
                        try {
                            window.printThermalReceiptElement('thermal-receipt-paper');
                        } catch (err) {
                            try {
                                window.print();
                            } catch (e2) {}
                        }

                        var entityType = rec.type === 'payment' ? 'payment' : 'invoice';

                        function queuePrintOffline() {
                            var pPromise = window.JawasOffline
                                ? window.JawasOffline.enqueuePrint(
                                    entityType,
                                    { client_uuid: rec.client_uuid, server_id: rec.server_id },
                                    { title: 'طباعة ' + (entityType === 'payment' ? 'سند #' : 'فاتورة مبيعات #') + rec.number }
                                )
                                : Promise.resolve();

                            return pPromise.then(function () {
                                rec.print_count = (Number(rec.print_count) || 0) + 1;
                                self.printingReceipt = false;
                                self.reloadOutbox();
                                window.dispatchEvent(new CustomEvent('jawas:receipt-printed', {
                                    detail: { type: entityType, server_id: rec.server_id, client_uuid: rec.client_uuid, print_count: rec.print_count }
                                }));
                            });
                        }

                        if (!this.isOnline || !rec.server_id) {
                            queuePrintOffline();
                            return;
                        }

                        var apiCall = entityType === 'payment'
                            ? window.JawasApi.recordPaymentPrint(rec.server_id)
                            : window.JawasApi.recordInvoicePrint(rec.server_id);

                        apiCall.then(function (res) {
                            if (!res.ok && res.isNetworkError) {
                                queuePrintOffline();
                                return;
                            }
                            self.printingReceipt = false;
                            if (res.ok && res.data) {
                                rec.print_count = Number(res.data.print_count) || ((Number(rec.print_count) || 0) + 1);
                            } else {
                                rec.print_count = (Number(rec.print_count) || 0) + 1;
                            }
                            window.dispatchEvent(new CustomEvent('jawas:receipt-printed', {
                                detail: { type: entityType, server_id: rec.server_id, client_uuid: rec.client_uuid, print_count: rec.print_count }
                            }));
                        });
                    },

                    // --- Global Payment Collection Modal Helpers ---
                    get selectedPaymentCustomer() {
                        return this.customerByAnyId(this.paymentForm.customer_id);
                    },

                    get selectedCustomerAccounts() {
                        var cust = this.selectedPaymentCustomer;
                        if (!cust) {
                            return [];
                        }
                        if (Array.isArray(cust.accounts) && cust.accounts.length > 0) {
                            return cust.accounts;
                        }
                        return [{
                            id: null,
                            currency_code: 'YER',
                            opening_balance: '0.00',
                            current_balance: String(cust.current_balance || '0.00'),
                            is_active: true
                        }];
                    },

                    get selectedPaymentAccount() {
                        var accs = this.selectedCustomerAccounts;
                        if (accs.length === 0) {
                            return null;
                        }
                        var targetId = this.paymentForm.customer_account_id;
                        var targetCurr = String(this.paymentForm.account_currency_code || '').toUpperCase();
                        return accs.find(function (a) {
                            if (targetId && a.id && String(a.id) === String(targetId)) {
                                return true;
                            }
                            if (targetCurr && String(a.currency_code || '').toUpperCase() === targetCurr) {
                                return true;
                            }
                            return false;
                        }) || accs[0];
                    },

                    selectPaymentCustomer: function (custId, preferredCurrency) {
                        this.paymentForm.customer_id = String(custId || '');
                        var accs = this.selectedCustomerAccounts;
                        var chosen = null;
                        if (preferredCurrency) {
                            var prefUpper = String(preferredCurrency).toUpperCase();
                            chosen = accs.find(function (a) {
                                return String(a.currency_code || '').toUpperCase() === prefUpper;
                            }) || null;
                        }
                        if (!chosen) {
                            var indebted = accs.filter(function (a) {
                                return (Number(a.current_balance) || 0) > 0.009;
                            });
                            if (indebted.length === 1) {
                                chosen = indebted[0];
                            } else if (indebted.length > 1) {
                                chosen = indebted.find(function (a) { return String(a.currency_code).toUpperCase() === 'SAR'; }) || indebted[0];
                            } else {
                                chosen = accs.find(function (a) { return String(a.currency_code).toUpperCase() === 'SAR'; }) || accs[0] || null;
                            }
                        }
                        if (chosen) {
                            this.selectPaymentAccount(chosen);
                        }
                    },

                    selectPaymentAccount: function (acc) {
                        if (!acc) {
                            return;
                        }
                        var curr = String(acc.currency_code || 'SAR').toUpperCase();
                        this.paymentForm.customer_account_id = acc.id ? String(acc.id) : '';
                        this.paymentForm.account_currency_code = curr;
                        this.paymentForm.currency_code = curr;
                        this.paymentForm.is_full_settlement = false;
                        this.paymentForm.errorMessage = '';
                    },

                    setPaymentPaidCurrency: function (paidCode) {
                        var code = String(paidCode || 'SAR').toUpperCase();
                        this.paymentForm.currency_code = code;
                        var acc = this.selectedPaymentAccount;
                        var accCurr = acc ? String(acc.currency_code || 'SAR').toUpperCase() : 'SAR';
                        if (code !== 'YER' || accCurr === 'YER') {
                            this.paymentForm.is_full_settlement = false;
                        }
                    },

                    get paymentFormAccountCurrency() {
                        var acc = this.selectedPaymentAccount;
                        return acc ? String(acc.currency_code || 'SAR').toUpperCase() : String(this.paymentForm.account_currency_code || 'SAR').toUpperCase();
                    },

                    get paymentFormPaidCurrency() {
                        return String(this.paymentForm.currency_code || this.paymentFormAccountCurrency || 'SAR').toUpperCase();
                    },

                    get paymentFormIsCrossCurrency() {
                        return this.paymentFormPaidCurrency !== this.paymentFormAccountCurrency;
                    },

                    get paymentFormCanFullSettleInYer() {
                        var acc = this.selectedPaymentAccount;
                        var accBal = acc ? (Number(acc.current_balance) || 0) : 0;
                        return this.paymentFormPaidCurrency === 'YER' && this.paymentFormAccountCurrency !== 'YER' && accBal > 0.009;
                    },

                    get paymentFormFullYerRoundedAmount() {
                        var acc = this.selectedPaymentAccount;
                        var accBal = acc ? Math.max(0, Number(acc.current_balance) || 0) : 0;
                        if (accBal <= 0.009) {
                            return 0;
                        }
                        var exactYer = Math.round(accBal * this.fxRate(this.paymentFormAccountCurrency, 'YER') * 100) / 100;
                        return this.roundYerCashHalfDown(exactYer);
                    },

                    fillFullAccountPayment: function () {
                        var acc = this.selectedPaymentAccount;
                        var accBal = acc ? Math.max(0, Number(acc.current_balance) || 0) : 0;
                        if (accBal <= 0.009) {
                            return;
                        }
                        var paidCurr = this.paymentFormPaidCurrency;
                        var accCurr = this.paymentFormAccountCurrency;
                        if (paidCurr === accCurr) {
                            this.paymentForm.is_full_settlement = false;
                            this.paymentForm.amount = accBal.toFixed(2).replace(/\.00$/, '');
                            return;
                        }
                        if (paidCurr === 'YER' && accCurr !== 'YER') {
                            this.paymentForm.is_full_settlement = true;
                            this.paymentForm.amount = this.paymentFormFullYerRoundedAmount;
                            return;
                        }
                        var rawConverted = this.fxConvert(accBal, accCurr, paidCurr);
                        this.paymentForm.is_full_settlement = false;
                        this.paymentForm.amount = rawConverted;
                    },

                    get paymentFormExchangeRate() {
                        return this.fxSnapshot(this.paymentFormPaidCurrency, this.paymentFormAccountCurrency);
                    },

                    get paymentFormBaseAmount() {
                        var amt = Number(this.paymentForm.amount) || 0;
                        if (amt <= 0) {
                            return 0;
                        }
                        return this.fxConvert(amt, this.paymentFormPaidCurrency, 'YER');
                    },

                    get paymentFormAccountAmount() {
                        var amt = Number(this.paymentForm.amount) || 0;
                        if (amt <= 0) {
                            return 0;
                        }
                        var acc = this.selectedPaymentAccount;
                        var accCurr = this.paymentFormAccountCurrency;
                        var paidCurr = this.paymentFormPaidCurrency;
                        if (this.paymentForm.is_full_settlement && paidCurr === 'YER' && accCurr !== 'YER' && acc) {
                            var fullYer = this.paymentFormFullYerRoundedAmount;
                            if (Math.abs(amt - fullYer) <= 0.01) {
                                return Math.max(0, Number(acc.current_balance) || 0);
                            }
                        }
                        return this.fxConvert(amt, paidCurr, accCurr);
                    },

                    get paymentFormReceiptPreview() {
                        var amt = Number(this.paymentForm.amount) || 0;
                        if (amt <= 0) {
                            return '';
                        }
                        var paidCurr = this.paymentFormPaidCurrency;
                        var accCurr = this.paymentFormAccountCurrency;
                        var paidSym = window.currencySymbol(paidCurr);
                        var accSym = window.currencySymbol(accCurr);
                        var accAmt = this.paymentFormAccountAmount;
                        if (paidCurr === accCurr) {
                            return 'سيُستلم ' + formatMoney(amt) + ' ' + paidSym + ' ويُقيّد في حساب ' + accCurr;
                        }
                        return 'سيُستلم ' + formatMoney(amt) + ' ' + paidSym +
                            ' وتُقيّد بمبلغ ' + formatMoney(accAmt) + ' ' + accSym +
                            ' في حساب ' + accCurr + ' (صرف ' + formatExchangeRate(this.paymentFormExchangeRate) + ')';
                    },

                    openPaymentModal: function (preselectedCustomerId, preferredCurrency) {
                        if (!this.paymentForm.client_uuid && window.JawasApi) {
                            this.paymentForm.client_uuid = window.JawasApi.generateUuid();
                        }

                        var targetId = '';
                        if (preselectedCustomerId !== undefined && preselectedCustomerId !== null && preselectedCustomerId !== '') {
                            targetId = String(preselectedCustomerId);
                        } else if (this.paymentForm.customer_id && this.customerByAnyId(this.paymentForm.customer_id)) {
                            targetId = String(this.paymentForm.customer_id);
                        } else {
                            var withDebt = this.mergedCustomers.find(function (c) {
                                return (Number(c.current_balance) || 0) > 0;
                            });
                            var fallbackCust = withDebt || this.mergedCustomers[0] || null;
                            targetId = fallbackCust ? String(fallbackCust.id) : '';
                        }

                        this.selectPaymentCustomer(targetId, preferredCurrency);
                        this.paymentForm.amount = '';
                        this.paymentForm.errorMessage = '';
                        this.paymentModalOpen = true;
                    },

                    submitPaymentForm: function () {
                        var self = this;
                        this.paymentForm.errorMessage = '';

                        if (!this.hasOpenCycle) {
                            this.paymentForm.errorMessage = 'لا توجد دورة تصفية مفتوحة للموزع حالياً — لا يمكن تسجيل سند قبض.';
                            return;
                        }

                        var targetCustomer = this.selectedPaymentCustomer;
                        if (!targetCustomer) {
                            this.paymentForm.errorMessage = 'يرجى اختيار البقالة / العميل.';
                            return;
                        }

                        var targetAcc = this.selectedPaymentAccount;
                        var accCurr = this.paymentFormAccountCurrency;
                        var paidCurr = this.paymentFormPaidCurrency;

                        var amountNum = Math.round((Number(this.paymentForm.amount) || 0) * 100) / 100;
                        if (amountNum <= 0) {
                            this.paymentForm.errorMessage = 'يرجى إدخال مبلغ تحصيل أكبر من صفر.';
                            return;
                        }

                        var isFullSettle = Boolean(this.paymentForm.is_full_settlement);
                        if (isFullSettle && paidCurr === 'YER' && accCurr !== 'YER') {
                            var expectedRoundedYer = this.paymentFormFullYerRoundedAmount;
                            if (Math.abs(amountNum - expectedRoundedYer) > 0.01) {
                                isFullSettle = false;
                            }
                        } else if (!isFullSettle && paidCurr === 'YER' && accCurr !== 'YER' && targetAcc && Number(targetAcc.current_balance) > 0.009) {
                            if (Math.abs(amountNum - this.paymentFormFullYerRoundedAmount) <= 0.01) {
                                isFullSettle = true;
                            }
                        }

                        if (!this.paymentForm.client_uuid) {
                            this.paymentForm.client_uuid = window.JawasApi.generateUuid();
                        }

                        var snapshotRate = this.fxSnapshot(paidCurr, accCurr);
                        var baseAmount = this.fxConvert(amountNum, paidCurr, 'YER');
                        var accountAmount = isFullSettle && paidCurr === 'YER' && accCurr !== 'YER' && targetAcc
                            ? Math.max(0, Number(targetAcc.current_balance) || 0)
                            : this.fxConvert(amountNum, paidCurr, accCurr);
                        var cleanNote = String(this.paymentForm.notes || '').trim() || null;
                        var deviceCreatedAt = window.JawasApi.nowTimestamp();
                        var custRef = window.JawasOffline.buildCustomerReference(targetCustomer);
                        var accCurrentBal = targetAcc ? (Number(targetAcc.current_balance) || 0) : (Number(targetCustomer.current_balance) || 0);
                        var projectedAccountBalance = Math.round((accCurrentBal - accountAmount) * 100) / 100;

                        var paidSym = window.currencySymbol(paidCurr);
                        var accSym = window.currencySymbol(accCurr);
                        var receiptSummary = paidCurr === accCurr
                            ? ('تم استلام ' + formatMoney(amountNum) + ' ' + paidSym + ' وقيده في حساب ' + accCurr)
                            : ('تم استلام ' + formatMoney(amountNum) + ' ' + paidSym + ' وتقييدها بمبلغ ' + formatMoney(accountAmount) + ' ' + accSym + ' في حساب ' + accCurr + ' (بسعر صرف ' + formatExchangeRate(snapshotRate) + ')');

                        var syncPayload = {
                            client_uuid: this.paymentForm.client_uuid,
                            account_currency_code: accCurr,
                            paid_currency_code: paidCurr,
                            paid_amount: amountNum,
                            amount: amountNum,
                            currency_code: paidCurr,
                            client_exchange_rate: snapshotRate,
                            is_full_settlement: isFullSettle,
                            note: cleanNote,
                            device_created_at: deviceCreatedAt
                        };
                        if (targetAcc && targetAcc.id) {
                            syncPayload.customer_account_id = Number(targetAcc.id);
                        }
                        if (custRef.customer_id) {
                            syncPayload.customer_id = custRef.customer_id;
                        }
                        if (custRef.customer_client_uuid) {
                            syncPayload.customer_client_uuid = custRef.customer_client_uuid;
                        }

                        function finalizePaymentModalReset() {
                            self.paymentForm.client_uuid = window.JawasApi.generateUuid();
                            self.paymentForm.amount = '';
                            self.paymentForm.is_full_settlement = false;
                            self.paymentForm.notes = '';
                            self.paymentForm.errorMessage = '';
                            self.paymentForm.submitting = false;
                            self.paymentModalOpen = false;
                        }

                        function queuePaymentOffline(triggerImmediateBatchSync) {
                            if (!self.hasOpenCycle) {
                                self.paymentForm.submitting = false;
                                self.paymentForm.errorMessage = 'لا توجد دورة تصفية مفتوحة للموزع حالياً — لا يمكن تسجيل سند قبض.';
                                return Promise.resolve();
                            }

                            var offlineReceipt = {
                                id: 'offline_' + syncPayload.client_uuid,
                                client_uuid: syncPayload.client_uuid,
                                is_offline: true,
                                receipt_number: shortOfflineRef('OFF-PAY', syncPayload.client_uuid),
                                customer_id: targetCustomer.id,
                                customer_account_id: targetAcc && targetAcc.id ? Number(targetAcc.id) : null,
                                account_currency_code: accCurr,
                                customer_client_uuid: custRef.customer_client_uuid,
                                customer_name: targetCustomer.name,
                                customer_meta: self.customerMetaString(targetCustomer),
                                currency_code: paidCurr,
                                paid_currency_code: paidCurr,
                                exchange_rate: snapshotRate,
                                paid_amount: amountNum,
                                amount_original: amountNum,
                                account_amount: accountAmount,
                                amount_base: baseAmount,
                                receipt_summary: receiptSummary,
                                note: cleanNote,
                                customer_balance: projectedAccountBalance,
                                print_count: 0,
                                device_created_at: deviceCreatedAt
                            };

                            return window.JawasOffline.enqueue('payment', syncPayload.client_uuid, syncPayload, {
                                title: 'سند قبض — ' + targetCustomer.name + ' (' + formatMoney(amountNum) + ' ' + paidSym + ')',
                                customer_id: custRef.customer_id,
                                customer_account_id: targetAcc && targetAcc.id ? Number(targetAcc.id) : null,
                                account_currency_code: accCurr,
                                customer_client_uuid: custRef.customer_client_uuid,
                                paid_currency_code: paidCurr,
                                amount_original: amountNum,
                                currency_code: paidCurr,
                                exchange_rate: snapshotRate,
                                account_amount: accountAmount,
                                amount_base: baseAmount,
                                receipt_summary: receiptSummary,
                                note: cleanNote,
                                device_created_at: deviceCreatedAt,
                                receipt: offlineReceipt
                            }).then(function () {
                                self.applyLocalPaymentEffects({
                                    customer_id: custRef.customer_id,
                                    customer_account_id: targetAcc && targetAcc.id ? Number(targetAcc.id) : null,
                                    account_currency_code: accCurr,
                                    paid_currency_code: paidCurr,
                                    paid_amount: amountNum,
                                    account_amount: accountAmount,
                                    amount_base: baseAmount
                                });
                                self.reloadOutbox();
                                finalizePaymentModalReset();
                                window.jawasHaptic(15);
                                window.dispatchEvent(new CustomEvent('jawas:payment-saved', { detail: offlineReceipt }));
                                self.openPaymentReceipt(offlineReceipt, targetCustomer);

                                if (triggerImmediateBatchSync && self.isOnline) {
                                    window.JawasOffline.syncOutbox();
                                    self.notify('تم حفظ السند ومزامنته مع البقالة الجديدة ✓', 'success');
                                } else {
                                    self.notify('تم حفظ سند القبض محلياً — ستتم المزامنة تلقائياً عند عودة الإنترنت', 'warning');
                                }
                            });
                        }

                        this.paymentForm.submitting = true;

                        if (!this.isOnline || custRef.is_offline_customer) {
                            queuePaymentOffline(custRef.is_offline_customer && this.isOnline);
                            return;
                        }

                        window.JawasApi.createPayment({
                            client_uuid: syncPayload.client_uuid,
                            customer_id: custRef.customer_id,
                            customer_account_id: targetAcc && targetAcc.id ? Number(targetAcc.id) : undefined,
                            account_currency_code: accCurr,
                            paid_currency_code: paidCurr,
                            paid_amount: amountNum,
                            amount: amountNum,
                            currency_code: paidCurr,
                            client_exchange_rate: snapshotRate,
                            is_full_settlement: isFullSettle,
                            note: cleanNote,
                            device_created_at: deviceCreatedAt
                        }).then(function (res) {
                            if (!res.ok && res.isNetworkError) {
                                queuePaymentOffline(false);
                                return;
                            }

                            self.paymentForm.submitting = false;

                            if (!res.ok) {
                                if (res.status === 422 && String(res.message || '').indexOf('دورة تصفية') !== -1) {
                                    self.settlementCycle = null;
                                    self.persistOptimisticSnapshot();
                                    self.refreshData(true);
                                }
                                self.paymentForm.errorMessage = res.message;
                                return;
                            }

                            var resData = res.data || {};
                            self.applyLocalPaymentEffects({
                                customer_id: custRef.customer_id,
                                customer_account_id: resData.customer_account_id || (targetAcc && targetAcc.id ? Number(targetAcc.id) : null),
                                account_currency_code: resData.account_currency_code || accCurr,
                                paid_currency_code: resData.paid_currency_code || paidCurr,
                                paid_amount: Number(resData.paid_amount != null ? resData.paid_amount : amountNum),
                                account_amount: Number(resData.account_amount != null ? resData.account_amount : accountAmount),
                                amount_base: Number(resData.amount_base) || baseAmount,
                                server_customer_balance: resData.customer_balance
                            });

                            finalizePaymentModalReset();
                            window.jawasHaptic(15);
                            window.dispatchEvent(new CustomEvent('jawas:payment-saved', { detail: resData }));
                            self.notify('تم إصدار سند القبض #' + (resData.receipt_number || '') + ' بنجاح ✓', 'success');
                            self.openPaymentReceipt(resData, targetCustomer);
                        });
                    },

                    computeInvoiceRemainingReturnable: function (invoice) {
                        if (!invoice) {
                            return 0;
                        }
                        if (Array.isArray(invoice.items) && invoice.items.length > 0) {
                            return invoice.items.reduce(function (sum, it) {
                                var upc = Math.max(1, Number(it.units_per_carton) || 12);
                                var soldBase = Number(
                                    it.base_units_qty != null
                                        ? it.base_units_qty
                                        : (it.base_units_deducted != null
                                            ? it.base_units_deducted
                                            : (((Number(it.cartons_qty) || 0) * upc) + (Number(it.small_units_qty) || 0)))
                                ) || 0;
                                var returned = Math.max(0, Number(it.returned_base_units) || 0);
                                var rem = it.remaining_returnable_base_units != null
                                    ? Math.max(0, Number(it.remaining_returnable_base_units) || 0)
                                    : Math.max(0, soldBase - returned);
                                return sum + rem;
                            }, 0);
                        }
                        if (invoice.has_returnable_items === false) {
                            return 0;
                        }
                        return null;
                    },

                    isInvoiceFullyReturned: function (invoice) {
                        if (!invoice || invoice.is_offline || invoice.pending_sync || invoice.sync_failed) {
                            return false;
                        }
                        if (invoice.has_returnable_items === false) {
                            return true;
                        }
                        if (Array.isArray(invoice.items) && invoice.items.length > 0) {
                            return this.computeInvoiceRemainingReturnable(invoice) === 0;
                        }
                        return false;
                    },

                    canReturnInvoice: function (invoice) {
                        if (!invoice) {
                            return false;
                        }
                        var rawId = invoice.server_id != null ? invoice.server_id : invoice.id;
                        var isOff = Boolean(
                            invoice.is_offline ||
                            invoice.pending_sync ||
                            invoice.sync_failed ||
                            !rawId ||
                            (window.JawasOffline && window.JawasOffline.isOfflineId(rawId))
                        );
                        if (isOff) {
                            return false;
                        }
                        if (this.isInvoiceFullyReturned(invoice)) {
                            return false;
                        }
                        return true;
                    },

                    get canReturnActiveReceipt() {
                        if (!this.activeReceipt || this.activeReceipt.type !== 'invoice' || this.activeReceipt.is_offline) {
                            return false;
                        }
                        return this.canReturnInvoice(this.activeReceipt.raw_invoice || this.activeReceipt);
                    },

                    get isActiveReceiptFullyReturned() {
                        if (!this.activeReceipt || this.activeReceipt.type !== 'invoice' || this.activeReceipt.is_offline) {
                            return false;
                        }
                        return this.isInvoiceFullyReturned(this.activeReceipt.raw_invoice || this.activeReceipt);
                    },

                    get cycleReturnsSummary() {
                        var sum = (this.settlementCycle && this.settlementCycle.returns_summary) || {};
                        var creditMap = (sum.credit_returns_by_currency && !Array.isArray(sum.credit_returns_by_currency)) ? sum.credit_returns_by_currency : {};
                        var cashMap = (sum.cash_returns_by_currency && !Array.isArray(sum.cash_returns_by_currency)) ? sum.cash_returns_by_currency : {};
                        var totalMap = (sum.total_returns_by_currency && !Array.isArray(sum.total_returns_by_currency)) ? sum.total_returns_by_currency : {};
                        return {
                            credit_returns_by_currency: creditMap,
                            cash_returns_by_currency: cashMap,
                            total_returns_by_currency: totalMap,
                            returns_count: Number(sum.returns_count) || 0
                        };
                    },

                    get cycleReturnsCount() {
                        var serverCount = this.cycleReturnsSummary.returns_count;
                        var pendingCount = (this.outboxItems || []).filter(function (i) {
                            return i && i.entity_type === 'return';
                        }).length;
                        return serverCount + pendingCount;
                    },

                    formatReturnCurrencyList: function (mapObj) {
                        var self = this;
                        if (!mapObj || Array.isArray(mapObj) || typeof mapObj !== 'object') {
                            return [];
                        }
                        var order = { SAR: 0, YER: 1, USD: 2 };
                        return Object.keys(mapObj)
                            .filter(function (c) { return (Number(mapObj[c]) || 0) >= 0.01; })
                            .sort(function (a, b) {
                                var ia = order.hasOwnProperty(a) ? order[a] : 99;
                                var ib = order.hasOwnProperty(b) ? order[b] : 99;
                                return ia !== ib ? ia - ib : a.localeCompare(b);
                            })
                            .map(function (c) {
                                var amt = Number(mapObj[c]) || 0;
                                return {
                                    currency_code: c,
                                    symbol: self.currencySymbol(c),
                                    amount: amt,
                                    formatted: formatMoney(amt)
                                };
                            });
                    },

                    formatReturnSettlementLabel: function (type) {
                        return String(type || 'credit').toLowerCase() === 'cash'
                            ? 'رد كاش من الصندوق'
                            : 'خصم من المديونية';
                    },

                    formatReturnItemsSummary: function (ret) {
                        if (!ret || !Array.isArray(ret.items) || ret.items.length === 0) {
                            return '';
                        }
                        return ret.items.map(function (it) {
                            var cQty = Number(it.cartons_qty) || 0;
                            var sQty = Number(it.small_units_qty) || 0;
                            var lName = it.major_unit_name || 'كرتون';
                            var sName = it.small_unit_name || 'باكت';
                            var parts = [];
                            if (cQty > 0) { parts.push(cQty + ' ' + lName); }
                            if (sQty > 0) { parts.push(sQty + ' ' + sName); }
                            return (it.product_name || ('صنف #' + it.product_id)) + (parts.length > 0 ? (' (' + parts.join(' و ') + ')') : '');
                        }).join(' • ');
                    },

                    buildReturnModalRows: function (rawInv) {
                        var self = this;
                        var rows = [];
                        var invCurr = String(rawInv.account_currency_code || rawInv.currency_code || 'SAR').toUpperCase();
                        (Array.isArray(rawInv.items) ? rawInv.items : []).forEach(function (it) {
                            var itemId = Number(it.invoice_item_id || it.id);
                            if (!itemId) {
                                return;
                            }
                            var prod = self.productById(it.product_id);
                            var upc = Math.max(1, Number(it.units_per_carton != null ? it.units_per_carton : (prod && prod.units_per_carton != null ? prod.units_per_carton : 12)) || 12);
                            var isCartonOnly = Boolean(it.is_carton_only !== undefined ? it.is_carton_only : (prod && prod.is_carton_only)) || upc === 1;
                            var soldBase = Number(
                                it.base_units_qty != null
                                    ? it.base_units_qty
                                    : (it.base_units_deducted != null
                                        ? it.base_units_deducted
                                        : (((Number(it.cartons_qty) || 0) * upc) + (Number(it.small_units_qty) || 0)))
                            ) || 0;
                            var returnedBase = Math.max(0, Number(it.returned_base_units) || 0);
                            var remBase = it.remaining_returnable_base_units != null
                                ? Math.max(0, Number(it.remaining_returnable_base_units) || 0)
                                : Math.max(0, soldBase - returnedBase);
                            if (remBase <= 0) {
                                return;
                            }
                            var lName = it.major_unit_name || it.large_unit_name || (prod && (prod.major_unit_name || prod.large_unit_name)) || 'كرتون';
                            var sName = it.small_unit_name || (prod && prod.small_unit_name) || 'باكت';
                            var itemCurr = String(it.currency_code || invCurr || (prod && prod.currency_code) || 'SAR').toUpperCase();
                            var effCarton = Number(
                                it.effective_carton_price != null
                                    ? it.effective_carton_price
                                    : (it.carton_price != null ? it.carton_price : (it.carton_price_snapshot || 0))
                            ) || 0;
                            var effSmall = Number(
                                it.effective_small_unit_price != null
                                    ? it.effective_small_unit_price
                                    : (it.small_unit_price != null ? it.small_unit_price : (it.small_unit_price_snapshot || 0))
                            ) || 0;
                            rows.push({
                                invoice_item_id: itemId,
                                product_id: Number(it.product_id),
                                product_name: it.product_name || it.name || (prod && prod.name) || ('صنف #' + it.product_id),
                                major_unit_name: lName,
                                small_unit_name: sName,
                                units_per_carton: upc,
                                is_carton_only: isCartonOnly,
                                currency_code: itemCurr,
                                is_clearance: Boolean(it.is_clearance || it.clearance_discount_applied),
                                effective_carton_price: effCarton,
                                effective_small_unit_price: isCartonOnly ? 0 : effSmall,
                                remaining_returnable_base_units: remBase,
                                remaining_label: formatStockArabic(remBase, upc, lName, sName),
                                cartons_qty: 0,
                                small_units_qty: 0
                            });
                        });
                        return rows;
                    },

                    openReturnFromReceipt: function () {
                        var rec = this.activeReceipt;
                        if (!rec || rec.type !== 'invoice') {
                            return;
                        }
                        var rawInv = rec.raw_invoice || rec;
                        var rawId = rawInv && (rawInv.server_id != null ? rawInv.server_id : rawInv.id);
                        if (!rawId || rec.is_offline || (window.JawasOffline && window.JawasOffline.isOfflineId(rawId))) {
                            this.notify('يمكن تسجيل المرتجع بعد مزامنة الفاتورة مع الخادم.', 'warning');
                            return;
                        }
                        var custFallback = {
                            id: rawInv.customer_id || rec.customer_id || null,
                            name: rawInv.customer_name || rec.customer_name || 'عميل',
                            phone: rawInv.customer_phone || rec.customer_whatsapp_phone || ''
                        };
                        var invPayload = Object.assign({}, rawInv, {
                            id: Number(rawId),
                            invoice_number: rawInv.invoice_number || rec.number || ('#' + rawId),
                            currency_code: rawInv.account_currency_code || rawInv.currency_code || rec.currency_code || 'SAR',
                            customer_id: rawInv.customer_id || rec.customer_id || null,
                            customer_name: rawInv.customer_name || rec.customer_name || 'عميل',
                            device_created_at: rawInv.device_created_at || rawInv.created_at || null
                        });
                        this.closeReceiptModal();
                        this.openSalesReturnModal(invPayload, custFallback);
                    },

                    hasCompleteReturnableItems: function (invoice) {
                        if (!invoice || !Array.isArray(invoice.items) || invoice.items.length === 0) {
                            return false;
                        }
                        return invoice.items.every(function (it) {
                            if (!it) {
                                return false;
                            }
                            var itemId = Number(it.invoice_item_id || it.id);
                            var hasRem = it.remaining_returnable_base_units !== undefined && it.remaining_returnable_base_units !== null;
                            var hasUpc = Number(it.units_per_carton) > 0;
                            return itemId > 0 && hasRem && hasUpc;
                        });
                    },

                    findCachedInvoiceById: function (invoiceId, customerId) {
                        var targetId = Number(invoiceId);
                        if (!targetId) {
                            return null;
                        }
                        var found = null;
                        for (var ci = 0; ci < (this.customers || []).length; ci++) {
                            var c = this.customers[ci];
                            if (!c || !Array.isArray(c.recent_ledger_entries)) {
                                continue;
                            }
                            for (var ei = 0; ei < c.recent_ledger_entries.length; ei++) {
                                var entry = c.recent_ledger_entries[ei];
                                if (entry && entry.entry_type === 'invoice' && entry.invoice && Number(entry.invoice.id) === targetId) {
                                    if (this.hasCompleteReturnableItems(entry.invoice)) {
                                        return entry.invoice;
                                    }
                                    found = entry.invoice;
                                }
                            }
                        }
                        if (customerId && window.JawasApi && typeof window.JawasApi.getCachedCustomerStatement === 'function') {
                            var cachedStmt = window.JawasApi.getCachedCustomerStatement(customerId);
                            if (cachedStmt && Array.isArray(cachedStmt.entries)) {
                                for (var si = 0; si < cachedStmt.entries.length; si++) {
                                    var se = cachedStmt.entries[si];
                                    if (se && se.entry_type === 'invoice' && se.invoice && Number(se.invoice.id) === targetId) {
                                        if (this.hasCompleteReturnableItems(se.invoice)) {
                                            return se.invoice;
                                        }
                                        found = found || se.invoice;
                                    }
                                }
                            }
                        }
                        return found;
                    },

                    openSalesReturnModal: function (invoice, customerFallback) {
                        var self = this;
                        if (!invoice) {
                            return;
                        }
                        var rawId = invoice.server_id != null ? invoice.server_id : invoice.id;
                        if (!rawId || (window.JawasOffline && window.JawasOffline.isOfflineId(rawId)) || invoice.is_offline || invoice.pending_sync) {
                            this.notify('يمكن تسجيل المرتجع بعد مزامنة الفاتورة مع الخادم.', 'warning');
                            return;
                        }

                        var invoiceIdNum = Number(rawId);
                        var custIdCandidate = invoice.customer_id
                            ? Number(invoice.customer_id)
                            : (customerFallback && customerFallback.id && !window.JawasOffline.isOfflineId(customerFallback.id) ? Number(customerFallback.id) : null);

                        var workingInvoice = invoice;
                        if (!this.hasCompleteReturnableItems(workingInvoice)) {
                            var cachedInv = this.findCachedInvoiceById(invoiceIdNum, custIdCandidate);
                            if (cachedInv && Array.isArray(cachedInv.items) && cachedInv.items.length > 0) {
                                workingInvoice = Object.assign({}, invoice, cachedInv);
                            }
                        }

                        var resolvedCustId = workingInvoice.customer_id ? Number(workingInvoice.customer_id) : custIdCandidate;
                        var cust = this.customerByAnyId(resolvedCustId) || customerFallback || null;
                        var invCurr = String(workingInvoice.account_currency_code || workingInvoice.currency_code || 'SAR').toUpperCase();
                        var builtRows = this.buildReturnModalRows(workingInvoice);
                        var needsServerRefresh = !this.hasCompleteReturnableItems(workingInvoice) || builtRows.length === 0;

                        if (needsServerRefresh && !this.isOnline && builtRows.length === 0) {
                            this.notify('لا تتوفر تفاصيل هذه الفاتورة محلياً حالياً — يرجى الاتصال بالإنترنت للمتابعة.', 'warning');
                            return;
                        }

                        this.receiptModalOpen = false;
                        this.returnReceiptModalOpen = false;
                        this.returnModal = {
                            open: true,
                            loading: false,
                            invoice_id: invoiceIdNum,
                            invoice_client_uuid: workingInvoice.client_uuid || null,
                            invoice_number: workingInvoice.invoice_number || ('#' + invoiceIdNum),
                            invoice_date_label: formatReceiptDateTime(workingInvoice.device_created_at || workingInvoice.created_at),
                            customer_id: resolvedCustId || (cust && cust.id && !window.JawasOffline.isOfflineId(cust.id) ? Number(cust.id) : null),
                            customer_account_id: workingInvoice.customer_account_id ? Number(workingInvoice.customer_account_id) : null,
                            customer_name: workingInvoice.customer_name || (cust ? cust.name : 'عميل'),
                            currency_code: invCurr,
                            settlement_type: 'credit',
                            notes: '',
                            notesExpanded: false,
                            items: builtRows,
                            submitting: false,
                            errorMessage: ''
                        };

                        if (needsServerRefresh && this.isOnline && window.JawasApi) {
                            this.returnModal.loading = true;
                            var applyFetchedInvoice = function (fetchedInv) {
                                self.returnModal.loading = false;
                                if (!fetchedInv) {
                                    return;
                                }
                                var rows = self.buildReturnModalRows(fetchedInv);
                                self.returnModal.items = rows;
                                if (fetchedInv.invoice_number) {
                                    self.returnModal.invoice_number = fetchedInv.invoice_number;
                                }
                                if (fetchedInv.currency_code) {
                                    self.returnModal.currency_code = String(fetchedInv.currency_code).toUpperCase();
                                }
                                if (!self.returnModal.customer_account_id && fetchedInv.customer_account_id) {
                                    self.returnModal.customer_account_id = Number(fetchedInv.customer_account_id);
                                }
                                if (!self.returnModal.customer_id && fetchedInv.customer_id) {
                                    self.returnModal.customer_id = Number(fetchedInv.customer_id);
                                }
                                if ((!self.returnModal.customer_name || self.returnModal.customer_name === 'عميل') && fetchedInv.customer_name) {
                                    self.returnModal.customer_name = fetchedInv.customer_name;
                                }
                                if (fetchedInv.device_created_at || fetchedInv.created_at) {
                                    self.returnModal.invoice_date_label = formatReceiptDateTime(fetchedInv.device_created_at || fetchedInv.created_at);
                                }
                            };

                            var fetchViaInvoiceEndpoint = function () {
                                return window.JawasApi.getInvoice(invoiceIdNum).then(function (res) {
                                    if (res && res.ok && res.data) {
                                        applyFetchedInvoice(res.data);
                                    } else {
                                        self.returnModal.loading = false;
                                        if (self.returnModal.items.length === 0) {
                                            self.returnModal.errorMessage = (res && res.message) || 'تعذر تحميل أصناف الفاتورة للإرجاع.';
                                        }
                                    }
                                });
                            };

                            if (this.returnModal.customer_id && typeof window.JawasApi.getCustomerReturnableInvoices === 'function') {
                                window.JawasApi.getCustomerReturnableInvoices(this.returnModal.customer_id, {
                                    q: this.returnModal.invoice_number,
                                    per_page: 25
                                }).then(function (res) {
                                    if (res && res.ok && Array.isArray(res.data)) {
                                        var match = res.data.find(function (cand) {
                                            return Number(cand.id) === invoiceIdNum;
                                        });
                                        if (match) {
                                            applyFetchedInvoice(match);
                                            return;
                                        }
                                    }
                                    fetchViaInvoiceEndpoint();
                                });
                            } else {
                                fetchViaInvoiceEndpoint();
                            }
                        }
                    },

                    closeSalesReturnModal: function () {
                        if (this.returnModal.submitting) {
                            return;
                        }
                        this.returnModal.open = false;
                        this.returnModal.errorMessage = '';
                    },

                    fillSingleReturnItem: function (item) {
                        if (!item) {
                            return;
                        }
                        var upc = Math.max(1, Number(item.units_per_carton) || 1);
                        var rem = Math.max(0, Number(item.remaining_returnable_base_units) || 0);
                        item.cartons_qty = Math.floor(rem / upc);
                        item.small_units_qty = item.is_carton_only ? 0 : (rem % upc);
                    },

                    fillAllReturnItems: function () {
                        this.returnModal.items = this.returnModal.items.map(function (item) {
                            var upc = Math.max(1, Number(item.units_per_carton) || 1);
                            var rem = Math.max(0, Number(item.remaining_returnable_base_units) || 0);
                            return Object.assign({}, item, {
                                cartons_qty: Math.floor(rem / upc),
                                small_units_qty: item.is_carton_only ? 0 : (rem % upc)
                            });
                        });
                    },

                    clearAllReturnItems: function () {
                        this.returnModal.items = this.returnModal.items.map(function (item) {
                            return Object.assign({}, item, {
                                cartons_qty: 0,
                                small_units_qty: 0
                            });
                        });
                    },

                    adjustReturnQty: function (item, field, delta) {
                        var upc = Math.max(1, Number(item.units_per_carton) || 1);
                        var rem = Math.max(0, Number(item.remaining_returnable_base_units) || 0);
                        var cartons = Math.max(0, Number(item.cartons_qty) || 0);
                        var smalls = item.is_carton_only ? 0 : Math.max(0, Number(item.small_units_qty) || 0);

                        if (field === 'cartons_qty') {
                            var maxCartons = Math.floor(Math.max(0, rem - smalls) / upc);
                            item.cartons_qty = Math.max(0, Math.min(maxCartons, cartons + delta));
                        } else if (!item.is_carton_only) {
                            var maxSmalls = Math.max(0, rem - (cartons * upc));
                            item.small_units_qty = Math.max(0, Math.min(maxSmalls, smalls + delta));
                        }
                    },

                    onReturnQtyInput: function (item, field, rawVal, inputEl) {
                        var upc = Math.max(1, Number(item.units_per_carton) || 1);
                        var rem = Math.max(0, Number(item.remaining_returnable_base_units) || 0);
                        var parsed = Math.max(0, parseInt(String(rawVal || '0'), 10) || 0);
                        var cartons = Math.max(0, Number(item.cartons_qty) || 0);
                        var smalls = item.is_carton_only ? 0 : Math.max(0, Number(item.small_units_qty) || 0);

                        if (field === 'cartons_qty') {
                            var maxCartons = Math.floor(Math.max(0, rem - smalls) / upc);
                            var clampedC = Math.min(maxCartons, parsed);
                            item.cartons_qty = clampedC;
                            if (inputEl) { inputEl.value = String(clampedC); }
                        } else if (!item.is_carton_only) {
                            var maxSmalls = Math.max(0, rem - (cartons * upc));
                            var clampedS = Math.min(maxSmalls, parsed);
                            item.small_units_qty = clampedS;
                            if (inputEl) { inputEl.value = String(clampedS); }
                        }
                    },

                    computeReturnLineTotal: function (item) {
                        if (!item) {
                            return 0;
                        }
                        var cartons = Math.max(0, Number(item.cartons_qty) || 0);
                        var smalls = item.is_carton_only ? 0 : Math.max(0, Number(item.small_units_qty) || 0);
                        var total = (cartons * (Number(item.effective_carton_price) || 0)) + (smalls * (Number(item.effective_small_unit_price) || 0));
                        return Math.round(total * 100) / 100;
                    },

                    get returnSelectedBaseUnitsTotal() {
                        return (this.returnModal.items || []).reduce(function (sum, item) {
                            var upc = Math.max(1, Number(item.units_per_carton) || 1);
                            var c = Math.max(0, Number(item.cartons_qty) || 0);
                            var s = item.is_carton_only ? 0 : Math.max(0, Number(item.small_units_qty) || 0);
                            return sum + (c * upc) + s;
                        }, 0);
                    },

                    get returnTotalsByCurrency() {
                        var self = this;
                        var map = {};
                        (this.returnModal.items || []).forEach(function (item) {
                            var lineTot = self.computeReturnLineTotal(item);
                            if (lineTot <= 0) {
                                return;
                            }
                            var code = String(item.currency_code || self.returnModal.currency_code || 'SAR').toUpperCase();
                            map[code] = Math.round(((map[code] || 0) + lineTot) * 100) / 100;
                        });
                        var order = { SAR: 0, YER: 1, USD: 2 };
                        return Object.keys(map)
                            .sort(function (a, b) {
                                var ia = order.hasOwnProperty(a) ? order[a] : 99;
                                var ib = order.hasOwnProperty(b) ? order[b] : 99;
                                return ia !== ib ? ia - ib : a.localeCompare(b);
                            })
                            .map(function (c) {
                                return {
                                    currency_code: c,
                                    symbol: self.currencySymbol(c),
                                    amount: map[c],
                                    formatted: formatMoney(map[c])
                                };
                            });
                    },

                    applyLocalSalesReturnEffects: function (effect) {
                        var self = this;
                        var restockedLines = Array.isArray(effect.lines) ? effect.lines : [];

                        // 1. Restock van_stocks locally (allow creating entry if product wasn't in van yet)
                        var updatedStocks = this.vanStocks.map(function (s) { return Object.assign({}, s); });
                        restockedLines.forEach(function (line) {
                            var addBase = Math.max(0, Number(line.total_base_units) || 0);
                            if (addBase <= 0) {
                                return;
                            }
                            var prod = self.productById(line.product_id);
                            var upc = Math.max(1, Number((prod && prod.units_per_carton) || line.units_per_carton_snapshot || 1));
                            var lName = line.major_unit_name || (prod && (prod.major_unit_name || prod.large_unit_name)) || 'كرتون';
                            var sName = line.small_unit_name || (prod && prod.small_unit_name) || 'باكت';
                            var existing = updatedStocks.find(function (st) {
                                return Number(st.product_id) === Number(line.product_id);
                            });
                            if (existing) {
                                var nextBase = (Number(existing.quantity_base_units) || 0) + addBase;
                                existing.quantity_base_units = nextBase;
                                existing.cartons = Math.floor(nextBase / upc);
                                existing.packets = nextBase % upc;
                                existing.formatted = formatStockArabic(nextBase, upc, lName, sName);
                                existing.updated_at = new Date().toISOString();
                            } else {
                                updatedStocks.push({
                                    id: 'offline_ret_stock_' + line.product_id,
                                    product_id: Number(line.product_id),
                                    product_name: line.product_name || (prod && prod.name) || ('صنف #' + line.product_id),
                                    quantity_base_units: addBase,
                                    cartons: Math.floor(addBase / upc),
                                    packets: addBase % upc,
                                    formatted: formatStockArabic(addBase, upc, lName, sName),
                                    updated_at: new Date().toISOString()
                                });
                            }
                        });
                        this.vanStocks = updatedStocks;

                        // 2. Patch cached invoice items & customer balance (when credit return)
                        var retCurr = String(effect.currency_code || 'SAR').toUpperCase();
                        var totalOrig = Math.round((Number(effect.total_amount) || 0) * 100) / 100;
                        var totalBase = Math.round((Number(effect.total_amount_base) || (totalOrig * this.rateForCurrency(retCurr))) * 100) / 100;
                        var isCredit = String(effect.settlement_type || 'credit').toLowerCase() === 'credit';
                        var byItemId = {};
                        restockedLines.forEach(function (line) {
                            if (line.invoice_item_id) {
                                byItemId[Number(line.invoice_item_id)] = Number(line.total_base_units) || 0;
                            }
                        });

                        this.customers = this.customers.map(function (c) {
                            var isTargetCust = effect.customer_id && Number(c.id) === Number(effect.customer_id);
                            var nextEntries = Array.isArray(c.recent_ledger_entries) ? c.recent_ledger_entries.map(function (entry) {
                                if (!entry || entry.entry_type !== 'invoice' || !entry.invoice || Number(entry.invoice.id) !== Number(effect.invoice_id)) {
                                    return entry;
                                }
                                var nextItems = Array.isArray(entry.invoice.items) ? entry.invoice.items.map(function (it) {
                                    var delta = byItemId[Number(it.invoice_item_id || it.id)] || 0;
                                    if (delta <= 0) {
                                        return it;
                                    }
                                    var nextReturned = (Number(it.returned_base_units) || 0) + delta;
                                    var nextRem = Math.max(0, (Number(it.remaining_returnable_base_units) || 0) - delta);
                                    return Object.assign({}, it, {
                                        returned_base_units: nextReturned,
                                        remaining_returnable_base_units: nextRem
                                    });
                                }) : entry.invoice.items;
                                return Object.assign({}, entry, {
                                    invoice: Object.assign({}, entry.invoice, { items: nextItems })
                                });
                            }) : c.recent_ledger_entries;

                            if (!isTargetCust || !isCredit) {
                                return nextEntries !== c.recent_ledger_entries ? Object.assign({}, c, { recent_ledger_entries: nextEntries }) : c;
                            }

                            var nextAccounts = Array.isArray(c.accounts) ? c.accounts.map(function (acc) {
                                if (String(acc.currency_code || '').toUpperCase() !== retCurr) {
                                    return acc;
                                }
                                var nextAccBal = Math.round(((Number(acc.current_balance) || 0) - totalOrig) * 100) / 100;
                                return Object.assign({}, acc, { current_balance: nextAccBal.toFixed(2) });
                            }) : c.accounts;

                            var nextCustBal = c.current_balance != null
                                ? (Math.round(((Number(c.current_balance) || 0) - totalBase) * 100) / 100).toFixed(2)
                                : c.current_balance;
                            return Object.assign({}, c, {
                                accounts: nextAccounts,
                                current_balance: nextCustBal,
                                recent_ledger_entries: nextEntries,
                                last_transaction_at: new Date().toISOString()
                            });
                        });

                        // 3. Subtract from cycle cash boxes & expected cash on cash refund (NEGATIVE ALLOWED)
                        if (this.settlementCycle) {
                            var nextCycle = Object.assign({}, this.settlementCycle);
                            if (!isCredit && totalOrig > 0) {
                                var nextBoxes = Array.isArray(nextCycle.cash_boxes)
                                    ? nextCycle.cash_boxes.map(function (b) { return Object.assign({}, b); })
                                    : [];
                                var box = nextBoxes.find(function (b) { return String(b.currency_code || '').toUpperCase() === retCurr; });
                                if (box) {
                                    box.expected_amount = (Math.round(((Number(box.expected_amount) || 0) - totalOrig) * 100) / 100).toFixed(2);
                                } else {
                                    nextBoxes.push({ id: null, currency_code: retCurr, expected_amount: (-totalOrig).toFixed(2), delivered_amount: '0.00' });
                                }
                                nextCycle.cash_boxes = nextBoxes;
                                nextCycle.expected_cash = (Math.round(((Number(nextCycle.expected_cash) || 0) - totalBase) * 100) / 100).toFixed(2);
                            }

                            // 4. Update returns_summary counters locally (only for synced returns so offline ones don't double-count with outboxItems badge)
                            if (!effect.is_offline) {
                                var prevSum = (nextCycle.returns_summary && typeof nextCycle.returns_summary === 'object') ? nextCycle.returns_summary : {};
                                var creditMap = Object.assign({}, (prevSum.credit_returns_by_currency && !Array.isArray(prevSum.credit_returns_by_currency)) ? prevSum.credit_returns_by_currency : {});
                                var cashMap = Object.assign({}, (prevSum.cash_returns_by_currency && !Array.isArray(prevSum.cash_returns_by_currency)) ? prevSum.cash_returns_by_currency : {});
                                var totalMap = Object.assign({}, (prevSum.total_returns_by_currency && !Array.isArray(prevSum.total_returns_by_currency)) ? prevSum.total_returns_by_currency : {});
                                if (isCredit) {
                                    creditMap[retCurr] = Math.round(((Number(creditMap[retCurr]) || 0) + totalOrig) * 100) / 100;
                                } else {
                                    cashMap[retCurr] = Math.round(((Number(cashMap[retCurr]) || 0) + totalOrig) * 100) / 100;
                                }
                                totalMap[retCurr] = Math.round(((Number(totalMap[retCurr]) || 0) + totalOrig) * 100) / 100;
                                nextCycle.returns_summary = {
                                    credit_returns_by_currency: creditMap,
                                    cash_returns_by_currency: cashMap,
                                    total_returns_by_currency: totalMap,
                                    returns_count: (Number(prevSum.returns_count) || 0) + 1
                                };
                            }
                            this.settlementCycle = nextCycle;
                        }

                        // 5. Prepend to cached salesReturns if synced server record
                        if (effect.return_record && !effect.is_offline) {
                            var rec = effect.return_record;
                            var deduped = (this.salesReturns || []).filter(function (existing) {
                                return String(existing.client_uuid || '') !== String(rec.client_uuid || '') && Number(existing.id) !== Number(rec.id);
                            });
                            deduped.unshift(rec);
                            this.salesReturns = deduped.slice(0, 50);
                        }

                        this.persistOptimisticSnapshot();
                        window.dispatchEvent(new CustomEvent('jawas:sales-return-saved', { detail: effect }));
                    },

                    submitSalesReturn: function () {
                        var self = this;
                        var m = this.returnModal;
                        m.errorMessage = '';

                        if (!this.hasOpenCycle) {
                            m.errorMessage = 'لا توجد دورة تصفية مفتوحة للموزع حالياً — لا يمكن تسجيل مرتجع.';
                            return;
                        }

                        var selectedItems = (m.items || []).filter(function (it) {
                            return ((Number(it.cartons_qty) || 0) > 0) || (!it.is_carton_only && (Number(it.small_units_qty) || 0) > 0);
                        });

                        if (selectedItems.length === 0) {
                            m.errorMessage = 'يرجى تحديد كمية صنف واحد على الأقل للإرجاع.';
                            return;
                        }

                        var apiItems = [];
                        var displayItems = [];
                        var totalAmount = 0;
                        for (var i = 0; i < selectedItems.length; i++) {
                            var it = selectedItems[i];
                            var upc = Math.max(1, Number(it.units_per_carton) || 1);
                            var cQty = Math.max(0, Number(it.cartons_qty) || 0);
                            var sQty = it.is_carton_only ? 0 : Math.max(0, Number(it.small_units_qty) || 0);
                            var baseQty = (cQty * upc) + sQty;
                            if (baseQty > it.remaining_returnable_base_units) {
                                m.errorMessage = 'الكمية المدخلة للصنف ' + it.product_name + ' تتجاوز المتاح للإرجاع.';
                                return;
                            }
                            var lineTotal = self.computeReturnLineTotal(it);
                            totalAmount = Math.round((totalAmount + lineTotal) * 100) / 100;
                            apiItems.push({
                                invoice_item_id: Number(it.invoice_item_id),
                                cartons_qty: cQty,
                                small_units_qty: sQty
                            });
                            displayItems.push({
                                invoice_item_id: Number(it.invoice_item_id),
                                product_id: Number(it.product_id),
                                product_name: it.product_name,
                                major_unit_name: it.major_unit_name,
                                small_unit_name: it.small_unit_name,
                                units_per_carton_snapshot: upc,
                                cartons_qty: cQty,
                                small_units_qty: sQty,
                                total_base_units: baseQty,
                                is_clearance: Boolean(it.is_clearance),
                                effective_carton_price: Number(it.effective_carton_price).toFixed(2),
                                effective_small_unit_price: Number(it.effective_small_unit_price).toFixed(2),
                                line_total: lineTotal.toFixed(2),
                                currency_code: it.currency_code
                            });
                        }

                        var clientUuid = window.JawasApi ? window.JawasApi.generateUuid() : ('ret-' + Date.now());
                        var deviceCreatedAt = window.JawasApi ? window.JawasApi.nowTimestamp() : new Date().toISOString();
                        var settlementType = m.settlement_type === 'cash' ? 'cash' : 'credit';
                        var currCode = String(m.currency_code || 'SAR').toUpperCase();
                        var notesClean = String(m.notes || '').trim();
                        var rateToYer = this.rateForCurrency(currCode);
                        var totalBaseEst = Math.round(totalAmount * rateToYer * 100) / 100;

                        var payload = {
                            client_uuid: clientUuid,
                            invoice_id: Number(m.invoice_id),
                            settlement_type: settlementType,
                            notes: notesClean || null,
                            device_created_at: deviceCreatedAt,
                            items: apiItems
                        };
                        if (m.invoice_client_uuid) {
                            payload.invoice_client_uuid = m.invoice_client_uuid;
                        }

                        function queueReturnOffline() {
                            if (!self.hasOpenCycle) {
                                m.submitting = false;
                                m.errorMessage = 'لا توجد دورة تصفية مفتوحة للموزع حالياً — لا يمكن تسجيل مرتجع.';
                                return Promise.resolve();
                            }
                            var offRecord = {
                                id: 'offline_' + clientUuid,
                                client_uuid: clientUuid,
                                return_number: shortOfflineRef('OFF-RET', clientUuid),
                                invoice_id: Number(m.invoice_id),
                                invoice_number: m.invoice_number,
                                customer_id: m.customer_id,
                                customer_name: m.customer_name,
                                settlement_type: settlementType,
                                currency_code: currCode,
                                total_amount: totalAmount.toFixed(2),
                                total_amount_base: totalBaseEst.toFixed(2),
                                notes: notesClean || null,
                                returned_at: deviceCreatedAt,
                                items: displayItems,
                                is_offline: true,
                                pending_sync: true
                            };
                            var outboxMeta = {
                                title: 'مرتجع مبيعات — ' + m.customer_name + ' (' + m.invoice_number + ')',
                                customer_id: m.customer_id,
                                customer_account_id: m.customer_account_id,
                                customer_name: m.customer_name,
                                invoice_id: Number(m.invoice_id),
                                invoice_number: m.invoice_number,
                                currency_code: currCode,
                                settlement_type: settlementType,
                                total_amount: totalAmount,
                                total_amount_base: totalBaseEst,
                                notes: notesClean || null,
                                device_created_at: deviceCreatedAt,
                                display_items: displayItems,
                                return_record: offRecord
                            };
                            return window.JawasOffline.enqueue('return', clientUuid, payload, outboxMeta).then(function () {
                                m.submitting = false;
                                m.open = false;
                                self.applyLocalSalesReturnEffects({
                                    invoice_id: Number(m.invoice_id),
                                    customer_id: m.customer_id,
                                    settlement_type: settlementType,
                                    currency_code: currCode,
                                    total_amount: totalAmount,
                                    total_amount_base: totalBaseEst,
                                    lines: displayItems,
                                    return_record: offRecord,
                                    is_offline: true
                                });
                                self.reloadOutbox();
                                window.jawasHaptic(15);
                                self.notify('تم حفظ المرتجع محلياً — ستتم المزامنة تلقائياً عند عودة الإنترنت', 'warning');
                                self.openReturnReceipt(offRecord);
                            });
                        }

                        m.submitting = true;
                        if (!this.isOnline) {
                            queueReturnOffline();
                            return;
                        }

                        window.JawasApi.createReturn(payload).then(function (res) {
                            if (!res.ok && res.isNetworkError) {
                                queueReturnOffline();
                                return;
                            }
                            m.submitting = false;
                            if (!res.ok) {
                                if (res.status === 422 && String(res.message || '').indexOf('دورة تصفية') !== -1) {
                                    self.settlementCycle = null;
                                    self.persistOptimisticSnapshot();
                                    self.refreshData(true);
                                }
                                m.errorMessage = res.message || 'تعذر تسجيل المرتجع، يرجى المراجعة والمحاولة.';
                                return;
                            }
                            var resData = res.data || {};
                            if (Array.isArray(resData.items) && resData.items.length > 0) {
                                var clrByItemId = {};
                                displayItems.forEach(function (di) {
                                    if (di.invoice_item_id && di.is_clearance) {
                                        clrByItemId[Number(di.invoice_item_id)] = true;
                                    }
                                });
                                resData = Object.assign({}, resData, {
                                    items: resData.items.map(function (ri) {
                                        return Object.assign({}, ri, {
                                            is_clearance: Boolean(ri.is_clearance || clrByItemId[Number(ri.invoice_item_id)])
                                        });
                                    })
                                });
                            }
                            m.open = false;
                            self.applyLocalSalesReturnEffects({
                                invoice_id: Number(m.invoice_id),
                                customer_id: m.customer_id,
                                settlement_type: resData.settlement_type || settlementType,
                                currency_code: resData.currency_code || currCode,
                                total_amount: Number(resData.total_amount != null ? resData.total_amount : totalAmount),
                                total_amount_base: Number(resData.total_amount_base != null ? resData.total_amount_base : totalBaseEst),
                                lines: displayItems,
                                return_record: resData,
                                is_offline: false
                            });
                            window.jawasHaptic(15);
                            self.notify('تم تسجيل مرتجع المبيعات #' + (resData.return_number || '') + ' بنجاح ✓', 'success');
                            self.openReturnReceipt(resData);
                        });
                    },

                    normalizeReturnReceipt: function (returnData, customerFallback) {
                        var self = this;
                        if (!returnData) {
                            return null;
                        }
                        var cust = this.customerByAnyId(returnData.customer_id) || customerFallback || null;
                        var isOffline = Boolean(
                            returnData.is_offline ||
                            returnData.pending_sync ||
                            !returnData.id ||
                            (window.JawasOffline && window.JawasOffline.isOfflineId(returnData.id))
                        );
                        var currCode = String(returnData.currency_code || 'SAR').trim().toUpperCase();
                        var currSym = window.currencySymbol(currCode);
                        var settleType = String(returnData.settlement_type || 'credit').toLowerCase() === 'cash' ? 'cash' : 'credit';

                        var mappedItems = (Array.isArray(returnData.items) ? returnData.items : []).map(function (item) {
                            var prod = self.productById(item.product_id);
                            var largeName = item.major_unit_name || (prod && (prod.major_unit_name || prod.large_unit_name)) || 'كرتون';
                            var smallName = item.small_unit_name || (prod && prod.small_unit_name) || 'باكت';
                            var itemCurr = String(item.currency_code || currCode).toUpperCase();
                            var itemSym = window.currencySymbol(itemCurr);
                            var cQty = Math.max(0, Number(item.cartons_qty) || 0);
                            var sQty = Math.max(0, Number(item.small_units_qty) || 0);
                            var cPrice = Number(item.effective_carton_price) || 0;
                            var sPrice = Number(item.effective_small_unit_price) || 0;
                            var parts = [];
                            if (cQty > 0) {
                                parts.push(cQty + ' ' + largeName + ' × ' + formatMoney(cPrice) + ' ' + itemSym);
                            }
                            if (sQty > 0) {
                                parts.push(sQty + ' ' + smallName + ' × ' + formatMoney(sPrice) + ' ' + itemSym);
                            }
                            return {
                                name: item.product_name || item.name || (prod && prod.name) || ('صنف #' + item.product_id),
                                currency_code: itemCurr,
                                currency_symbol: itemSym,
                                cartons_qty: cQty,
                                small_units_qty: sQty,
                                is_clearance: Boolean(item.is_clearance),
                                breakdown_text: parts.join(' + '),
                                line_total: Number(item.line_total) || 0
                            };
                        });

                        var custAcc = cust ? this.customerAccountForCurrency(cust, currCode) : null;
                        var resolvedBalance = custAcc
                            ? Number(custAcc.current_balance)
                            : (returnData.customer_balance !== undefined && returnData.customer_balance !== null
                                ? Number(returnData.customer_balance)
                                : (cust && cust.current_balance !== undefined && cust.current_balance !== null ? Number(cust.current_balance) : null));
                        var rawPhone = (cust && cust.phone) || returnData.customer_phone || returnData.customer_phone_local || '';
                        var whatsappPhone = window.JawasApi && rawPhone ? (window.JawasApi.normalizeYemeniPhone(rawPhone) || '') : '';

                        return {
                            type: 'return',
                            server_id: isOffline ? null : Number(returnData.id),
                            client_uuid: returnData.client_uuid || null,
                            is_offline: isOffline,
                            number: returnData.return_number || shortOfflineRef('OFF-RET', returnData.client_uuid),
                            invoice_number: returnData.invoice_number || null,
                            timestamp_label: formatReceiptDateTime(returnData.returned_at || returnData.device_created_at || returnData.created_at),
                            distributor_name: returnData.distributor_name || this.distributorName,
                            customer_name: returnData.customer_name || (cust ? cust.name : 'عميل'),
                            customer_meta: returnData.customer_meta || this.customerMetaString(cust, returnData),
                            customer_whatsapp_phone: whatsappPhone,
                            currency_code: currCode,
                            currency_symbol: currSym,
                            total_amount: Number(returnData.total_amount) || 0,
                            settlement_type: settleType,
                            settlement_label: settleType === 'cash' ? 'رد نقدي (كاش)' : 'خصم من المديونية',
                            notes: returnData.notes || '',
                            customer_balance: resolvedBalance,
                            items: mappedItems
                        };
                    },

                    openReturnReceipt: function (returnData, customerFallback) {
                        var normalized = this.normalizeReturnReceipt(returnData, customerFallback);
                        if (!normalized) {
                            return;
                        }
                        this.receiptModalOpen = false;
                        this.activeReturnReceipt = normalized;
                        this.returnReceiptModalOpen = true;
                    },

                    closeReturnReceiptModal: function () {
                        this.returnReceiptModalOpen = false;
                    },

                    buildReturnReceiptWhatsAppText: function (rec) {
                        if (!rec) {
                            return '';
                        }
                        var sym = rec.currency_symbol || window.currencySymbol(rec.currency_code);
                        var lines = [
                            'سند مرتجع مبيعات — شركة جواس',
                            'رقم المرتجع: ' + rec.number
                        ];
                        if (rec.invoice_number) {
                            lines.push('مرجع الفاتورة الأصلية: ' + rec.invoice_number);
                        }
                        lines.push('العميل: ' + rec.customer_name);
                        lines.push('التاريخ: ' + rec.timestamp_label);
                        lines.push('----------------');
                        (rec.items || []).forEach(function (it) {
                            lines.push(it.name + ': ' + (it.breakdown_text ? (it.breakdown_text + ' = ') : '') + formatMoney(it.line_total) + ' ' + (it.currency_symbol || sym));
                        });
                        lines.push('----------------');
                        lines.push('إجمالي قيمة المرتجع: ' + formatMoney(rec.total_amount) + ' ' + sym);
                        lines.push('طريقة التسوية: ' + rec.settlement_label);
                        if (rec.customer_balance !== null && rec.customer_balance !== undefined) {
                            lines.push('رصيد العميل الحالي (' + rec.currency_code + '): ' + window.JawasBalance.text(rec.customer_balance, rec.currency_code));
                        }
                        if (rec.notes) {
                            lines.push('ملاحظات: ' + rec.notes);
                        }
                        return lines.join('\n');
                    },

                    shareReturnReceiptWhatsApp: function (recOverride) {
                        var rec = recOverride || this.activeReturnReceipt;
                        if (!rec) {
                            return;
                        }
                        var phone = String(rec.customer_whatsapp_phone || '').replace(/[^0-9]/g, '');
                        var msg = this.buildReturnReceiptWhatsAppText(rec);
                        window.open('https://wa.me/' + phone + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
                    },

                    printActiveReturnReceipt: function () {
                        var rec = this.activeReturnReceipt;
                        if (!rec) {
                            return;
                        }
                        window.jawasHaptic(10);
                        try {
                            window.printThermalReceiptElement('thermal-return-receipt-paper');
                        } catch (err) {
                            try {
                                window.print();
                            } catch (e2) {}
                        }
                    },

                    openStatementShareModal: function (ctx) {
                        if (!ctx) {
                            return;
                        }
                        var entries = Array.isArray(ctx.entries) ? ctx.entries : [];
                        var accounts = Array.isArray(ctx.accounts) ? ctx.accounts : [];
                        this.receiptModalOpen = false;
                        this.returnReceiptModalOpen = false;
                        this.statementShareModal = {
                            open: true,
                            busy: false,
                            period: entries.length <= 25 ? 'all' : '30',
                            currency: 'ALL',
                            issued_at_label: formatReceiptDateTime(new Date().toISOString()),
                            distributor_name: this.distributorName,
                            customer_id: ctx.customer_id || null,
                            customer_name: ctx.customer_name || 'عميل',
                            customer_meta: ctx.customer_meta || '',
                            customer_whatsapp_phone: ctx.customer_whatsapp_phone || '',
                            accounts: accounts,
                            entries: entries
                        };
                    },

                    closeStatementShareModal: function () {
                        if (this.statementShareModal.busy) {
                            return;
                        }
                        this.statementShareModal.open = false;
                    },

                    setStatementSharePeriod: function (period) {
                        this.statementShareModal.period = (period === '7' || period === '30' || period === 'all') ? period : '30';
                    },

                    setStatementShareCurrency: function (currency) {
                        this.statementShareModal.currency = String(currency || 'ALL').toUpperCase();
                    },

                    get statementSharePeriodLabel() {
                        var p = this.statementShareModal.period;
                        if (p === '7') { return 'آخر 7 أيام'; }
                        if (p === '30') { return 'آخر 30 يوماً'; }
                        return 'الكل';
                    },

                    get statementShareCurrencies() {
                        var order = { SAR: 0, YER: 1, USD: 2 };
                        var map = {};
                        (this.statementShareModal.accounts || []).forEach(function (acc) {
                            var c = String((acc && acc.currency_code) || '').toUpperCase();
                            if (c) { map[c] = true; }
                        });
                        (this.statementShareModal.entries || []).forEach(function (e) {
                            var c = String((e && (e.account_currency_code || e.currency_code)) || '').toUpperCase();
                            if (c) { map[c] = true; }
                        });
                        return Object.keys(map).sort(function (a, b) {
                            var ia = order.hasOwnProperty(a) ? order[a] : 99;
                            var ib = order.hasOwnProperty(b) ? order[b] : 99;
                            return ia !== ib ? ia - ib : a.localeCompare(b);
                        });
                    },

                    get statementShareView() {
                        var self = this;
                        var m = this.statementShareModal;
                        var period = m.period || 'all';
                        var currFilter = String(m.currency || 'ALL').toUpperCase();
                        var cutoffMs = 0;
                        if (period === '7') {
                            cutoffMs = Date.now() - (7 * 86400000);
                        } else if (period === '30') {
                            cutoffMs = Date.now() - (30 * 86400000);
                        }

                        var balByCurr = {};
                        (m.accounts || []).forEach(function (acc) {
                            var code = String((acc && acc.currency_code) || '').toUpperCase();
                            if (code) {
                                balByCurr[code] = Number(acc.current_balance) || 0;
                            }
                        });

                        var filteredEntries = (m.entries || []).filter(function (e) {
                            if (!e) { return false; }
                            var eCurr = String(e.account_currency_code || e.currency_code || 'SAR').toUpperCase();
                            if (currFilter !== 'ALL' && eCurr !== currFilter) {
                                return false;
                            }
                            if (cutoffMs > 0) {
                                var rawDt = e.device_created_at || e.created_at;
                                var ms = rawDt ? Date.parse(rawDt) : NaN;
                                if (!Number.isNaN(ms) && ms < cutoffMs) {
                                    return false;
                                }
                            }
                            return true;
                        });

                        var summaryMap = {};
                        var ensureCurr = function (code) {
                            var upper = String(code || 'SAR').toUpperCase();
                            if (!summaryMap[upper]) {
                                summaryMap[upper] = {
                                    currency_code: upper,
                                    symbol: self.currencySymbol(upper),
                                    sales_debit: 0,
                                    payments_credit: 0,
                                    returns_credit: 0,
                                    current_balance: balByCurr.hasOwnProperty(upper) ? balByCurr[upper] : 0
                                };
                            }
                            return summaryMap[upper];
                        };

                        Object.keys(balByCurr).forEach(function (code) {
                            if (currFilter === 'ALL' || currFilter === code) {
                                ensureCurr(code);
                            }
                        });

                        filteredEntries.forEach(function (e) {
                            var eCurr = String(e.account_currency_code || e.currency_code || 'SAR').toUpperCase();
                            var bucket = ensureCurr(eCurr);
                            var debit = Number(e.debit) || 0;
                            var credit = Number(e.credit) || 0;
                            if (e.entry_type === 'invoice') {
                                bucket.sales_debit = Math.round((bucket.sales_debit + debit) * 100) / 100;
                            } else if (e.entry_type === 'payment') {
                                bucket.payments_credit = Math.round((bucket.payments_credit + credit) * 100) / 100;
                            } else if (e.entry_type === 'return') {
                                bucket.returns_credit = Math.round((bucket.returns_credit + credit) * 100) / 100;
                            }
                        });

                        var order = { SAR: 0, YER: 1, USD: 2 };
                        var summaries = Object.keys(summaryMap)
                            .sort(function (a, b) {
                                var ia = order.hasOwnProperty(a) ? order[a] : 99;
                                var ib = order.hasOwnProperty(b) ? order[b] : 99;
                                return ia !== ib ? ia - ib : a.localeCompare(b);
                            })
                            .map(function (code) { return summaryMap[code]; })
                            .filter(function (s) {
                                return currFilter !== 'ALL' ||
                                    Math.abs(s.current_balance) > 0.009 ||
                                    s.sales_debit > 0.009 ||
                                    s.payments_credit > 0.009 ||
                                    s.returns_credit > 0.009;
                            });

                        var rows = filteredEntries
                            .slice()
                            .sort(function (a, b) {
                                var tA = Date.parse(a.device_created_at || a.created_at || '') || 0;
                                var tB = Date.parse(b.device_created_at || b.created_at || '') || 0;
                                if (tB !== tA) { return tB - tA; }
                                return (Number(b.id) || 0) - (Number(a.id) || 0);
                            })
                            .map(function (e, idx) {
                                var eCurr = String(e.account_currency_code || e.currency_code || 'SAR').toUpperCase();
                                var sym = self.currencySymbol(eCurr);
                                var ref = e.reference_number ? (' #' + e.reference_number) : '';
                                var label = '';
                                var sublabel = '';
                                var amountText = '';
                                if (e.entry_type === 'invoice') {
                                    label = 'فاتورة' + ref;
                                    amountText = formatMoney(Number(e.debit) || 0) + ' ' + sym;
                                    sublabel = 'عليه';
                                } else if (e.entry_type === 'payment') {
                                    label = 'سند قبض' + ref;
                                    amountText = formatMoney(Number(e.credit) || 0) + ' ' + sym;
                                    sublabel = 'له';
                                } else if (e.entry_type === 'return') {
                                    label = 'مرتجع' + ref;
                                    var retCash = e.sales_return && e.sales_return.settlement_type === 'cash';
                                    if (retCash) {
                                        amountText = formatMoney((e.sales_return && e.sales_return.total_amount) || e.amount_original || 0) + ' ' + sym;
                                        sublabel = 'رد كاش';
                                    } else {
                                        amountText = formatMoney(Number(e.credit) || 0) + ' ' + sym;
                                        sublabel = 'خصم مديونية';
                                    }
                                } else if (e.entry_type === 'opening_balance') {
                                    label = 'رصيد افتتاحي';
                                    var opVal = Number(e.debit) > 0 ? Number(e.debit) : Number(e.credit);
                                    amountText = formatMoney(opVal || 0) + ' ' + sym;
                                    sublabel = Number(e.debit) > 0 ? 'عليه' : 'له';
                                } else {
                                    label = e.type_label || 'حركة مالية';
                                    var genVal = Number(e.debit) > 0 ? Number(e.debit) : Number(e.credit);
                                    amountText = formatMoney(genVal || 0) + ' ' + sym;
                                    sublabel = Number(e.debit) > 0 ? 'عليه' : 'له';
                                }
                                if (e.pending_sync) {
                                    sublabel = (sublabel ? sublabel + ' • ' : '') + 'محلي';
                                }
                                return {
                                    key: (e.id || idx) + '-' + e.entry_type,
                                    entry_type: e.entry_type,
                                    label: label,
                                    sublabel: sublabel,
                                    date_label: formatReceiptDateTime(e.device_created_at || e.created_at),
                                    amount_text: amountText
                                };
                            });

                        var maxRows = (window.JawasStatementImage && window.JawasStatementImage.MAX_ROWS) ? window.JawasStatementImage.MAX_ROWS : 40;
                        return {
                            summaries: summaries,
                            rows: rows,
                            previewRows: rows.slice(0, maxRows),
                            extraCount: Math.max(0, rows.length - maxRows)
                        };
                    },

                    buildStatementSharePayload: function () {
                        var m = this.statementShareModal;
                        var view = this.statementShareView;
                        return {
                            issued_at_label: m.issued_at_label,
                            period_label: this.statementSharePeriodLabel,
                            distributor_name: m.distributor_name,
                            customer_name: m.customer_name,
                            customer_meta: m.customer_meta,
                            summaries: view.summaries,
                            rows: view.rows
                        };
                    },

                    shareStatementImage: function () {
                        var self = this;
                        if (this.statementShareModal.busy) {
                            return;
                        }
                        if (!window.JawasStatementImage || typeof window.JawasStatementImage.generateStatementPng !== 'function') {
                            this.notify('تعذر تحميل أداة إنشاء الصورة، يرجى إعادة تحميل الصفحة.', 'danger');
                            return;
                        }
                        this.statementShareModal.busy = true;
                        var payload = this.buildStatementSharePayload();
                        var shortSummary = 'كشف حساب ' + payload.customer_name + ' — ' + payload.period_label;
                        window.JawasStatementImage.generateStatementPng(payload).then(function (result) {
                            self.statementShareModal.busy = false;
                            var canShareFiles = Boolean(
                                result.file &&
                                navigator &&
                                typeof navigator.share === 'function' &&
                                typeof navigator.canShare === 'function' &&
                                navigator.canShare({ files: [result.file] })
                            );
                            if (canShareFiles) {
                                return navigator.share({
                                    files: [result.file],
                                    title: shortSummary,
                                    text: shortSummary
                                }).catch(function (err) {
                                    if (err && err.name === 'AbortError') {
                                        return;
                                    }
                                    window.JawasStatementImage.downloadPng(result.file || result.blob, result.filename);
                                    self.notify('تم حفظ صورة كشف الحساب — يمكنك مشاركتها الآن', 'success');
                                });
                            }
                            window.JawasStatementImage.downloadPng(result.file || result.blob, result.filename);
                            self.notify('تم حفظ صورة كشف الحساب — يمكنك مشاركتها الآن', 'success');
                        }).catch(function () {
                            self.statementShareModal.busy = false;
                            self.notify('تعذر إنشاء صورة كشف الحساب، يمكنك استخدام الطباعة أو واتساب نص.', 'danger');
                        });
                    },

                    downloadStatementImage: function () {
                        var self = this;
                        if (this.statementShareModal.busy) {
                            return;
                        }
                        if (!window.JawasStatementImage || typeof window.JawasStatementImage.generateStatementPng !== 'function') {
                            this.notify('تعذر تحميل أداة إنشاء الصورة، يرجى إعادة تحميل الصفحة.', 'danger');
                            return;
                        }
                        this.statementShareModal.busy = true;
                        window.JawasStatementImage.generateStatementPng(this.buildStatementSharePayload()).then(function (result) {
                            self.statementShareModal.busy = false;
                            window.JawasStatementImage.downloadPng(result.file || result.blob, result.filename);
                            window.jawasHaptic(12);
                            self.notify('تم حفظ صورة كشف الحساب في جهازك', 'success');
                        }).catch(function () {
                            self.statementShareModal.busy = false;
                            self.notify('تعذر حفظ صورة كشف الحساب.', 'danger');
                        });
                    },

                    shareStatementTextWhatsApp: function () {
                        var m = this.statementShareModal;
                        var view = this.statementShareView;
                        var phone = String(m.customer_whatsapp_phone || '').replace(/[^0-9]/g, '');
                        var lines = [
                            'سند كشف حساب عميل — شركة جواس',
                            'العميل: ' + m.customer_name,
                            'الفترة: ' + this.statementSharePeriodLabel,
                            'تاريخ الإصدار: ' + m.issued_at_label,
                            '----------------'
                        ];
                        (view.summaries || []).forEach(function (sum) {
                            lines.push('حساب ' + sum.currency_code + ' (' + sum.symbol + '):');
                            lines.push('  المبيعات (عليه): ' + formatMoney(sum.sales_debit) + ' ' + sum.symbol);
                            lines.push('  التحصيلات (له): ' + formatMoney(sum.payments_credit) + ' ' + sum.symbol);
                            if (Number(sum.returns_credit) > 0.009) {
                                lines.push('  المرتجعات: ' + formatMoney(sum.returns_credit) + ' ' + sum.symbol);
                            }
                            lines.push('  الرصيد الحالي: ' + window.JawasBalance.text(sum.current_balance, sum.currency_code));
                        });
                        var lastTen = (view.rows || []).slice(0, 10);
                        if (lastTen.length > 0) {
                            lines.push('----------------');
                            lines.push('آخر الحركات:');
                            lastTen.forEach(function (r) {
                                lines.push('- ' + r.label + ' (' + r.date_label + '): ' + r.amount_text + (r.sublabel ? ' [' + r.sublabel + ']' : ''));
                            });
                        }
                        window.open('https://wa.me/' + phone + '?text=' + encodeURIComponent(lines.join('\n')), '_blank', 'noopener');
                    },

                    printStatementPaper: function () {
                        window.jawasHaptic(10);
                        try {
                            window.printThermalReceiptElement('thermal-statement-paper');
                        } catch (err) {
                            try {
                                window.print();
                            } catch (e2) {}
                        }
                    },

                    get distributorName() {
                        return (this.distributor && this.distributor.name) ? this.distributor.name : 'الموزع الميداني';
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
                        return this.mergedCustomers.reduce(function (sum, customer) {
                            var bal = Number(customer.current_balance) || 0;
                            return sum + (bal > 0 ? bal : 0);
                        }, 0);
                    },

                    get expectedCash() {
                        return this.settlementCycle ? (Number(this.settlementCycle.expected_cash) || 0) : 0;
                    },

                    get expectedCashEntries() {
                        var self = this;
                        var boxes = this.cycleCashBoxes;
                        if (boxes.length > 0) {
                            return boxes.map(function (box) {
                                var code = String(box.currency_code || 'SAR').trim().toUpperCase();
                                var amt = Math.round((Number(box.expected_amount) || 0) * 100) / 100;
                                return {
                                    currency_code: code,
                                    symbol: self.currencySymbol(code),
                                    amount: amt,
                                    formatted: amt < 0 ? ('-' + formatMoney(Math.abs(amt))) : formatMoney(amt)
                                };
                            });
                        }
                        if (this.settlementCycle && !Array.isArray(this.settlementCycle.cash_boxes) && Math.abs(this.expectedCash) >= 0.01) {
                            var legacyAmt = Math.round(this.expectedCash * 100) / 100;
                            return [{
                                currency_code: 'YER',
                                symbol: this.currencySymbol('YER'),
                                amount: legacyAmt,
                                formatted: legacyAmt < 0 ? ('-' + formatMoney(Math.abs(legacyAmt))) : formatMoney(legacyAmt)
                            }];
                        }
                        return [];
                    },

                    get marketCreditEntries() {
                        var self = this;
                        var totals = {};
                        this.mergedCustomers.forEach(function (customer) {
                            if (!customer) {
                                return;
                            }
                            if (Array.isArray(customer.accounts) && customer.accounts.length > 0) {
                                customer.accounts.forEach(function (acc) {
                                    var bal = Math.round((Number(acc && acc.current_balance) || 0) * 100) / 100;
                                    var code = String((acc && acc.currency_code) || 'SAR').trim().toUpperCase();
                                    if (bal >= 0.01 && code) {
                                        totals[code] = Math.round(((totals[code] || 0) + bal) * 100) / 100;
                                    }
                                });
                            } else {
                                var legacyBal = Math.round((Number(customer.current_balance) || 0) * 100) / 100;
                                if (legacyBal >= 0.01) {
                                    totals.YER = Math.round(((totals.YER || 0) + legacyBal) * 100) / 100;
                                }
                            }
                        });

                        var order = { SAR: 0, YER: 1, USD: 2 };
                        return Object.keys(totals)
                            .filter(function (code) {
                                return (Number(totals[code]) || 0) >= 0.01;
                            })
                            .sort(function (a, b) {
                                var ia = order.hasOwnProperty(a) ? order[a] : 99;
                                var ib = order.hasOwnProperty(b) ? order[b] : 99;
                                if (ia !== ib) {
                                    return ia - ib;
                                }
                                return a.localeCompare(b);
                            })
                            .map(function (code) {
                                var amt = totals[code];
                                return {
                                    currency_code: code,
                                    symbol: self.currencySymbol(code),
                                    amount: amt,
                                    formatted: formatMoney(amt)
                                };
                            });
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

                        return (window.JawasOffline ? window.JawasOffline.syncOutbox() : Promise.resolve({ synced: 0, duplicate: 0 }))
                            .then(function (syncSummary) {
                                // If syncOutbox already fetched and applied fresh bootstrap, skip redundant GET /bootstrap
                                var syncedAny = syncSummary && ((Number(syncSummary.synced) || 0) + (Number(syncSummary.duplicate) || 0)) > 0;
                                if (syncedAny && window.JawasApi.getBootstrap()) {
                                    return { ok: true, data: window.JawasApi.getBootstrap() };
                                }
                                return window.JawasApi.refreshBootstrap();
                            })
                            .then(function (res) {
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
                        var self = this;
                        if (!window.JawasApi) {
                            return;
                        }
                        var pendingCount = Number(this.outboxPendingCount || 0);
                        this.drawerOpen = false;
                        this.openConfirm({
                            title: 'تسجيل الخروج من التطبيق',
                            message: pendingCount > 0
                                ? ('تنبيه: يوجد ' + pendingCount + ' عمليات بانتظار المزامنة على هذا الجهاز. هل تريد تسجيل الخروج على أي حال؟')
                                : 'هل أنت متأكد من رغبتك في تسجيل الخروج من تطبيق الموزع؟',
                            targetLabel: (this.distributor && this.distributor.name) ? this.distributor.name : '',
                            confirmText: 'تسجيل الخروج',
                            variant: 'warning',
                            onConfirm: function () {
                                self.loggingOut = true;
                                window.JawasApi.logout();
                            }
                        });
                    },

                    get activeAddStoreRegions() {
                        return (Array.isArray(this.regions) ? this.regions : []).filter(function (reg) {
                            return reg && reg.is_active !== false;
                        });
                    },

                    syncNewStoreDefaultRegion: function (preserveValid) {
                        var regs = this.activeAddStoreRegions;
                        if (regs.length === 1) {
                            this.newStore.region_id = String(regs[0].id);
                            return;
                        }
                        if (regs.length === 0) {
                            this.newStore.region_id = '';
                            return;
                        }
                        if (preserveValid) {
                            var currentId = String(this.newStore.region_id || '');
                            var selectedValid = currentId !== '' && regs.some(function (r) {
                                return String(r.id) === currentId;
                            });
                            if (selectedValid) {
                                return;
                            }
                        }
                        var distRegId = this.distributor && this.distributor.region_id ? String(this.distributor.region_id) : '';
                        var distRegAllowed = regs.some(function (r) {
                            return String(r.id) === distRegId;
                        });
                        this.newStore.region_id = distRegAllowed ? distRegId : String(regs[0].id);
                    },

                    openAddStore: function () {
                        if (!this.newStore.client_uuid && window.JawasApi) {
                            this.newStore.client_uuid = window.JawasApi.generateUuid();
                        }
                        this.syncNewStoreDefaultRegion(true);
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
                            this.newStore.errorMessage = this.activeAddStoreRegions.length === 0
                                ? 'لم يتم تعيين خط سير لحسابك بعد — تواصل مع الإدارة لتعيين منطقتك ثم اضغط تحديث.'
                                : 'يرجى اختيار المنطقة / خط السير.';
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
                            self.syncNewStoreDefaultRegion(false);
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
                                window.jawasHaptic(15);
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
                                self.newStore.errorMessage = res.message;
                                return;
                            }

                            window.jawasHaptic(15);
                            window.dispatchEvent(new CustomEvent('jawas:customer-saved', { detail: res.data }));
                            resetAndCloseModal();
                            self.notify(res.message || ('تمت إضافة "' + res.data.name + '" بنجاح ✓'), 'success');
                        });
                    },

                    confirmModal: {
                        open: false,
                        title: '',
                        message: '',
                        targetLabel: '',
                        targetMeta: '',
                        confirmText: 'تأكيد',
                        cancelText: 'إلغاء',
                        variant: 'danger',
                        busy: false
                    },

                    openConfirm: function (options) {
                        var opts = options || {};
                        window.__jawasDistributorConfirmCb = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;
                        this.confirmModal = {
                            open: true,
                            title: opts.title || 'تأكيد الإجراء',
                            message: opts.message || 'هل أنت متأكد من المتابعة في هذا الإجراء؟',
                            targetLabel: opts.targetLabel || '',
                            targetMeta: opts.targetMeta || '',
                            confirmText: opts.confirmText || 'تأكيد',
                            cancelText: opts.cancelText || 'إلغاء',
                            variant: opts.variant || 'danger',
                            busy: false
                        };
                    },

                    closeConfirm: function (force) {
                        if (this.confirmModal.busy && !force) {
                            return;
                        }
                        window.__jawasDistributorConfirmCb = null;
                        this.confirmModal.open = false;
                        this.confirmModal.busy = false;
                    },

                    executeConfirm: function () {
                        var self = this;
                        if (this.confirmModal.busy) {
                            return;
                        }
                        var callback = window.__jawasDistributorConfirmCb;
                        if (typeof callback !== 'function') {
                            this.closeConfirm(true);
                            return;
                        }
                        this.confirmModal.busy = true;
                        Promise.resolve().then(function () {
                            return callback();
                        }).finally(function () {
                            self.confirmModal.busy = false;
                            self.closeConfirm(true);
                        });
                    },

                    formatMoney: formatMoney,
                    formatExchangeRate: formatExchangeRate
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
                                if (e.detail && Array.isArray(e.detail.regions) && self.selectedRegionId) {
                                    var stillAllowed = e.detail.regions.some(function (r) {
                                        return String(r.id) === String(self.selectedRegionId);
                                    });
                                    if (!stillAllowed) {
                                        self.selectedRegionId = '';
                                    }
                                }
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

                            window.addEventListener('jawas:payment-saved', function () {
                                self.apiCustomers = window.sortCustomersArabic(self.$store.ui.customers);
                            });

                            window.addEventListener('jawas:customer-updated', function () {
                                self.apiCustomers = window.sortCustomersArabic(self.$store.ui.customers);
                            });

                            window.addEventListener('pageshow', function () {
                                if (window.JawasApi) {
                                    var snapFresh = window.JawasApi.getBootstrap();
                                    if (snapFresh && Array.isArray(snapFresh.customers)) {
                                        self.apiCustomers = window.sortCustomersArabic(snapFresh.customers);
                                        self.apiReady = true;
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
                                    syncedUuids[String(c.client_uuid).toLowerCase()] = true;
                                }
                            });
                            var pendingOnly = offlineList.filter(function (oc) {
                                return !syncedUuids[String(oc.client_uuid).toLowerCase()];
                            });

                            // Keep live balance synchronized with $store.ui.customers
                            var storeBalanceById = {};
                            this.$store.ui.customers.forEach(function (sc) {
                                storeBalanceById[Number(sc.id)] = sc.current_balance;
                            });

                            var hydratedServer = this.apiCustomers
                                .filter(function (c) { return !c.pending_sync; })
                                .map(function (c) {
                                    if (storeBalanceById[Number(c.id)] !== undefined) {
                                        return Object.assign({}, c, { current_balance: storeBalanceById[Number(c.id)] });
                                    }
                                    return c;
                                });

                            return pendingOnly.concat(hydratedServer);
                        },

                        get filteredApiCustomers() {
                            var self = this;
                            var normQ = normalizeArabicText(this.searchQuery || '');

                            return window.sortCustomersArabic(this.combinedCustomers.filter(function (c) {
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
                            }));
                        },

                        storeUrl: function (customer) {
                            var id = typeof customer === 'object' ? customer.id : customer;
                            return this.statementBaseUrl + '/' + id;
                        },

                        formatMoney: formatMoney,
                        formatExchangeRate: formatExchangeRate
                    };
                });

                Alpine.data('custodyScreen', function (config) {
                    function mapProductsToLines(productsList, fallbackItems, categoriesList) {
                        var catById = {};
                        (categoriesList || []).forEach(function (c) {
                            if (c && c.id !== undefined && c.id !== null) {
                                catById[Number(c.id)] = c;
                            }
                        });

                        if (Array.isArray(productsList) && productsList.length > 0) {
                            return productsList.map(function (p) {
                                var catObj = (p.category && typeof p.category === 'object')
                                    ? p.category
                                    : (catById[Number(p.category_id)] || null);
                                var categoryId = (p.category_id !== undefined && p.category_id !== null && String(p.category_id).trim() !== '')
                                    ? String(p.category_id)
                                    : (catObj && catObj.id !== undefined ? String(catObj.id) : '');
                                var categoryName = String(
                                    p.category_name
                                    || (catObj && catObj.name)
                                    || (typeof p.category === 'string' ? p.category : '')
                                    || ''
                                ).trim();
                                if (categoryId === '' && categoryName !== '') {
                                    categoryId = categoryName;
                                }
                                var skuVal = String(p.sku || p.code || '').trim();
                                var smallName = p.small_unit_name || 'باكت';
                                var prodCurr = String(p.currency_code || 'SAR').trim().toUpperCase();

                                return {
                                    product_id: p.id,
                                    name: p.name,
                                    sku: skuVal,
                                    code: String(p.code || p.sku || '').trim(),
                                    category_id: categoryId,
                                    category_name: categoryName,
                                    currency_code: prodCurr,
                                    currency_symbol: window.currencySymbol(prodCurr),
                                    large_unit_name: p.major_unit_name || p.large_unit_name || 'كرتون',
                                    small_unit_name: smallName,
                                    units_per_carton: Number(p.units_per_carton) || 12,
                                    is_carton_only: Boolean(p.is_carton_only) || Number(p.units_per_carton) === 1,
                                    carton_price: Number(p.carton_price) || 0,
                                    small_unit_price: Number(p.small_unit_price) || 0,
                                    norm_search: normalizeArabicText((p.name || '') + ' ' + skuVal + ' ' + smallName),
                                    cartons_qty: 0,
                                    small_units_qty: 0
                                };
                            });
                        }

                        return (fallbackItems || []).map(function (item) {
                            var skuVal = String(item.sku || item.code || '').trim();
                            var categoryName = String(item.category_name || item.category || '').trim();
                            var categoryId = item.category_id !== undefined && item.category_id !== null
                                ? String(item.category_id)
                                : categoryName;
                            var prodCurr = String(item.currency_code || 'SAR').trim().toUpperCase();

                            return {
                                product_id: item.id,
                                name: item.name,
                                sku: skuVal,
                                code: String(item.code || item.sku || '').trim(),
                                category_id: categoryId,
                                category_name: categoryName,
                                currency_code: prodCurr,
                                currency_symbol: window.currencySymbol(prodCurr),
                                large_unit_name: 'كرتون',
                                small_unit_name: 'باكت',
                                units_per_carton: Number(item.units_per_carton) || 12,
                                is_carton_only: Boolean(item.is_carton_only) || Number(item.units_per_carton) === 1,
                                carton_price: Number(item.carton_price) || 0,
                                small_unit_price: Number(item.small_unit_price) || 500,
                                norm_search: normalizeArabicText((item.name || '') + ' ' + skuVal + ' باكت'),
                                cartons_qty: 0,
                                small_units_qty: 0
                            };
                        });
                    }

                    var snap = window.JawasApi ? window.JawasApi.getBootstrap() : null;

                    return {
                        activeTab: 'receive',
                        clientUuid: window.JawasApi ? window.JawasApi.generateUuid() : '',
                        selectedCustodyCurrency: 'SAR',
                        invoiceNumber: '',
                        paperTotal: '',
                        productSearch: '',
                        qtyFilter: 'all',
                        selectedCategoryId: 'all',
                        visibleLimit: 20,
                        toolbarStickyTop: 108,
                        lines: mapProductsToLines(
                            snap ? snap.products : [],
                            config ? config.items : [],
                            snap ? snap.categories : []
                        ),
                        photoFile: null,
                        photoPreview: null,
                        photoName: '',
                        photoSizeBytes: 0,
                        photoSizeLabel: '',
                        compressingPhoto: false,
                        _photoUploadSeq: 0,
                        submitting: false,
                        errorMessage: '',
                        lastSubmittedCustody: null,
                        custodiesHistory: [],
                        loadingHistory: false,
                        _historyLoaded: false,
                        _historyInFlight: null,
                        openCustodyMenuId: null,
                        photoModalOpen: false,
                        photoModalCustody: null,
                        photoModalSrc: null,
                        photoModalLoading: false,
                        photoModalError: '',
                        _activePhotoObjectUrl: null,
                        _photoFetchSeq: 0,
                        detailModalOpen: false,
                        detailModalCustody: null,

                        init: function () {
                            var self = this;

                            var updateToolbarTop = function () {
                                var headerEl = self.$root ? self.$root.querySelector('header') : null;
                                if (headerEl && headerEl.offsetHeight > 0) {
                                    self.toolbarStickyTop = headerEl.offsetHeight;
                                }
                            };
                            this.$nextTick(updateToolbarTop);
                            window.addEventListener('resize', updateToolbarTop);

                            window.addEventListener('jawas:bootstrap-updated', function (e) {
                                if (e.detail && Array.isArray(e.detail.products)) {
                                    var hasTypedQty = self.lines.some(function (l) {
                                        return (Number(l.cartons_qty) || 0) > 0 || (Number(l.small_units_qty) || 0) > 0;
                                    });
                                    if (!hasTypedQty) {
                                        self.lines = mapProductsToLines(
                                            e.detail.products,
                                            [],
                                            e.detail.categories || []
                                        );
                                    }
                                }
                            });

                            window.addEventListener('jawas:outbox-synced', function (e) {
                                var detail = (e && e.detail) || {};
                                if ((Number(detail.synced) || 0) + (Number(detail.duplicate) || 0) > 0) {
                                    self.loadHistory(true);
                                }
                            });

                            if (window.JawasApi && window.JawasApi.getToken() && !this._historyLoaded) {
                                this.loadHistory(false);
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
                                    var localPhoto = meta.paper_photo_data_url || p.paper_photo_base64 || null;
                                    return {
                                        id: 'offline_' + item.client_uuid,
                                        client_uuid: item.client_uuid,
                                        currency_code: String(meta.currency_code || p.currency_code || 'SAR').toUpperCase(),
                                        paper_invoice_number: meta.paper_invoice_number || p.paper_invoice_number || '—',
                                        paper_invoice_total: meta.paper_invoice_total != null ? meta.paper_invoice_total : (p.paper_invoice_total || 0),
                                        calculated_total: meta.calculated_total != null ? meta.calculated_total : (p.paper_invoice_total || 0),
                                        difference_amount: meta.difference_amount || 0,
                                        is_matched: Boolean(meta.is_matched),
                                        has_photo: Boolean(localPhoto),
                                        photo_url: null,
                                        paper_photo_data_url: localPhoto,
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

                        loadHistory: function (forceRefresh) {
                            var self = this;
                            if (!window.JawasApi || !window.JawasApi.getToken()) {
                                return Promise.resolve();
                            }
                            if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                                return Promise.resolve();
                            }
                            if (this._historyInFlight) {
                                return this._historyInFlight;
                            }
                            if (this._historyLoaded && forceRefresh === false) {
                                return Promise.resolve();
                            }
                            this.loadingHistory = true;
                            this._historyInFlight = window.JawasApi.getCustodies().then(function (res) {
                                self.loadingHistory = false;
                                self._historyLoaded = true;
                                self._historyInFlight = null;
                                if (res.ok && Array.isArray(res.data)) {
                                    self.custodiesHistory = res.data;
                                }
                                return res;
                            }).catch(function () {
                                self.loadingHistory = false;
                                self._historyInFlight = null;
                            });
                            return this._historyInFlight;
                        },

                        handlePhotoUpload: function (event) {
                            var self = this;
                            var rawFile = event.target.files && event.target.files[0];
                            if (!rawFile) {
                                return;
                            }

                            var uploadSeq = (this._photoUploadSeq || 0) + 1;
                            this._photoUploadSeq = uploadSeq;
                            this.compressingPhoto = true;
                            this.errorMessage = '';

                            var compressPromise = (window.JawasImage && typeof window.JawasImage.compressImage === 'function')
                                ? window.JawasImage.compressImage(rawFile)
                                : Promise.resolve(rawFile);

                            compressPromise.then(function (optimizedFile) {
                                if (self._photoUploadSeq !== uploadSeq) {
                                    return;
                                }
                                var finalFile = optimizedFile || rawFile;
                                if (self.photoPreview) {
                                    try {
                                        URL.revokeObjectURL(self.photoPreview);
                                    } catch (err) {}
                                }
                                self.photoFile = finalFile;
                                self.photoPreview = URL.createObjectURL(finalFile);
                                self.photoName = finalFile.name || rawFile.name || 'صورة الفاتورة الورقية';
                                self.photoSizeBytes = Number(finalFile.size) || 0;
                                self.photoSizeLabel = (window.JawasImage && typeof window.JawasImage.formatSizeAr === 'function')
                                    ? window.JawasImage.formatSizeAr(self.photoSizeBytes)
                                    : '';
                                self.compressingPhoto = false;
                                self.errorMessage = '';
                                var sizeNote = self.photoSizeLabel ? ' (' + self.photoSizeLabel + ')' : '';
                                self.$store.ui.notify('تم ضغط وإرفاق صورة الفاتورة الورقية بنجاح' + sizeNote + ' ✓', 'success');
                            }).catch(function () {
                                if (self._photoUploadSeq !== uploadSeq) {
                                    return;
                                }
                                if (self.photoPreview) {
                                    try {
                                        URL.revokeObjectURL(self.photoPreview);
                                    } catch (err) {}
                                }
                                self.photoFile = rawFile;
                                self.photoPreview = URL.createObjectURL(rawFile);
                                self.photoName = rawFile.name || 'صورة الفاتورة الورقية';
                                self.photoSizeBytes = Number(rawFile.size) || 0;
                                self.photoSizeLabel = (window.JawasImage && typeof window.JawasImage.formatSizeAr === 'function')
                                    ? window.JawasImage.formatSizeAr(self.photoSizeBytes)
                                    : '';
                                self.compressingPhoto = false;
                                self.errorMessage = '';
                                self.$store.ui.notify('تم إرفاق صورة الفاتورة الورقية بنجاح ✓', 'success');
                            });
                        },

                        normalizeArabic: function (text) {
                            return normalizeArabicText(text);
                        },

                        isLineActive: function (line) {
                            if (!line) {
                                return false;
                            }
                            var cartons = Math.max(0, parseInt(line.cartons_qty, 10) || 0);
                            var smallUnits = Math.max(0, parseInt(line.small_units_qty, 10) || 0);
                            return (cartons + smallUnits) > 0;
                        },

                        get custodyCurrencies() {
                            var active = (this.$store && this.$store.ui && Array.isArray(this.$store.ui.activeCurrencies))
                                ? this.$store.ui.activeCurrencies
                                : [];
                            var order = { SAR: 1, YER: 2, USD: 3 };
                            var list = active.length > 0
                                ? active.slice().sort(function (a, b) {
                                    var oa = order[String(a.code || '').toUpperCase()] || 99;
                                    var ob = order[String(b.code || '').toUpperCase()] || 99;
                                    return oa - ob;
                                })
                                : [
                                    { code: 'SAR', name_ar: 'ريال سعودي', symbol: 'ر.س' },
                                    { code: 'YER', name_ar: 'ريال يمني', symbol: 'ر.ي' }
                                ];
                            return list.map(function (curr) {
                                var code = String(curr.code || 'SAR').trim().toUpperCase();
                                var sym = window.currencySymbol(code);
                                var label = code === 'SAR'
                                    ? ('سعودي (' + sym + ')')
                                    : (code === 'YER'
                                        ? ('يمني (' + sym + ')')
                                        : (code === 'USD' ? ('دولار (' + sym + ')') : ((curr.name_ar || code) + ' (' + sym + ')')));
                                return {
                                    code: code,
                                    symbol: sym,
                                    label: label
                                };
                            });
                        },

                        selectCustodyCurrency: function (code) {
                            var nextCode = String(code || 'SAR').trim().toUpperCase();
                            if (nextCode === this.custodyDisplayCurrencyCode) {
                                return;
                            }
                            var hadEntered = this.enteredCount > 0;
                            this.lines.forEach(function (l) {
                                l.cartons_qty = 0;
                                l.small_units_qty = 0;
                            });
                            this.selectedCustodyCurrency = nextCode;
                            this.selectedCategoryId = 'all';
                            if (hadEntered && this.qtyFilter === 'entered') {
                                this.qtyFilter = 'all';
                            }
                            this.visibleLimit = 20;
                            this.errorMessage = '';
                        },

                        get custodyDisplayCurrencyCode() {
                            return String(this.selectedCustodyCurrency || 'SAR').trim().toUpperCase();
                        },

                        get custodyDisplayCurrencySymbol() {
                            return window.currencySymbol(this.custodyDisplayCurrencyCode);
                        },

                        get currencyLines() {
                            var targetCurrency = this.custodyDisplayCurrencyCode;
                            return this.lines.filter(function (line) {
                                return String(line.currency_code || 'SAR').trim().toUpperCase() === targetCurrency;
                            });
                        },

                        get enteredCount() {
                            var count = 0;
                            var activeList = this.currencyLines;
                            for (var i = 0; i < activeList.length; i++) {
                                if (this.isLineActive(activeList[i])) {
                                    count++;
                                }
                            }
                            return count;
                        },

                        get custodyCategories() {
                            var seen = {};
                            var cats = [];
                            var activeList = this.currencyLines;
                            for (var i = 0; i < activeList.length; i++) {
                                var l = activeList[i];
                                var catId = String(l.category_id || '').trim();
                                var catName = String(l.category_name || '').trim();
                                if (catId !== '' && catName !== '' && !seen[catId]) {
                                    seen[catId] = true;
                                    cats.push({ id: catId, name: catName });
                                }
                            }
                            return cats;
                        },

                        get filteredLines() {
                            var self = this;
                            var q = this.normalizeArabic(this.productSearch || '');
                            var hasMultiCat = this.custodyCategories.length >= 2;

                            return this.currencyLines.filter(function (line) {
                                if (self.qtyFilter === 'entered' && !self.isLineActive(line)) {
                                    return false;
                                }
                                if (hasMultiCat && self.selectedCategoryId !== 'all' && String(line.category_id) !== String(self.selectedCategoryId)) {
                                    return false;
                                }
                                if (q !== '') {
                                    var haystack = line.norm_search || self.normalizeArabic(
                                        (line.name || '') + ' ' + (line.sku || line.code || '') + ' ' + (line.small_unit_name || '')
                                    );
                                    if (haystack.indexOf(q) === -1) {
                                        return false;
                                    }
                                }
                                return true;
                            });
                        },

                        get displayedLines() {
                            return this.filteredLines.slice(0, this.visibleLimit);
                        },

                        get hasMoreLines() {
                            return this.filteredLines.length > this.visibleLimit;
                        },

                        loadMoreLines: function () {
                            this.visibleLimit += 20;
                        },

                        resetVisibleLimit: function () {
                            this.visibleLimit = 20;
                        },

                        clearSearch: function () {
                            this.productSearch = '';
                            this.visibleLimit = 20;
                            var self = this;
                            this.$nextTick(function () {
                                if (self.$refs && self.$refs.custodySearchInput) {
                                    self.$refs.custodySearchInput.focus();
                                }
                            });
                        },

                        toggleEnteredReview: function () {
                            if (this.enteredCount <= 0) {
                                return;
                            }
                            if (this.qtyFilter === 'entered' && String(this.productSearch || '').trim() === '') {
                                this.qtyFilter = 'all';
                                return;
                            }
                            this.qtyFilter = 'entered';
                            this.productSearch = '';
                            this.selectedCategoryId = 'all';
                            var self = this;
                            this.$nextTick(function () {
                                if (self.$refs && self.$refs.custodyToolbar) {
                                    self.$refs.custodyToolbar.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                                }
                            });
                        },

                        isCartonOnlyLine: function (line) {
                            return Boolean(line && (line.is_carton_only || Number(line.units_per_carton) === 1));
                        },

                        sanitizeLineQty: function (line, field, finalize) {
                            if (!line) {
                                return;
                            }
                            if (this.isCartonOnlyLine(line) && field === 'small_units_qty') {
                                line.small_units_qty = 0;
                                return;
                            }
                            var raw = toWesternDigits(line[field]);
                            var digitsOnly = String(raw).replace(/[^0-9]/g, '');
                            if (digitsOnly === '') {
                                line[field] = finalize ? 0 : '';
                                return;
                            }
                            var parsed = parseInt(digitsOnly, 10);
                            line[field] = isNaN(parsed) || parsed < 0 ? 0 : parsed;
                        },

                        focusSmallUnitInput: function (productId) {
                            var el = document.getElementById('custody-small-unit-' + productId);
                            if (el && el.offsetParent !== null) {
                                el.focus();
                                if (typeof el.select === 'function') {
                                    el.select();
                                }
                            }
                        },

                        handleSmallUnitEnter: function (event) {
                            if (event && event.target && typeof event.target.blur === 'function') {
                                event.target.blur();
                            }
                            if (String(this.productSearch || '').trim() !== '') {
                                this.clearSearch();
                            }
                        },

                        lineTotal: function (line) {
                            var cartons = Math.max(0, parseInt(line.cartons_qty, 10) || 0);
                            var smallUnits = this.isCartonOnlyLine(line) ? 0 : Math.max(0, parseInt(line.small_units_qty, 10) || 0);
                            return Math.round(((cartons * line.carton_price) + (smallUnits * line.small_unit_price)) * 100) / 100;
                        },

                        get selectedLines() {
                            var self = this;
                            return this.currencyLines.filter(function (line) {
                                var cartons = Math.max(0, parseInt(line.cartons_qty, 10) || 0);
                                var smallUnits = self.isCartonOnlyLine(line) ? 0 : Math.max(0, parseInt(line.small_units_qty, 10) || 0);
                                return (cartons + smallUnits) >= 1;
                            });
                        },

                        get itemsTotal() {
                            var self = this;
                            return this.selectedLines.reduce(function (sum, line) {
                                return Math.round((sum + self.lineTotal(line)) * 100) / 100;
                            }, 0);
                        },

                        get custodyTotalsByCurrency() {
                            var self = this;
                            var map = {};
                            this.selectedLines.forEach(function (line) {
                                var code = String(line.currency_code || self.custodyDisplayCurrencyCode).toUpperCase();
                                var lt = self.lineTotal(line);
                                if (lt <= 0) {
                                    return;
                                }
                                map[code] = Math.round(((map[code] || 0) + lt) * 100) / 100;
                            });
                            return Object.keys(map).map(function (code) {
                                return {
                                    currency_code: code,
                                    symbol: window.currencySymbol(code),
                                    total: map[code]
                                };
                            });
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
                            this.productSearch = '';
                            this.qtyFilter = 'all';
                            this.selectedCategoryId = 'all';
                            this.lines.forEach(function (l) {
                                l.cartons_qty = 0;
                                l.small_units_qty = 0;
                            });
                            if (this.photoPreview) {
                                try {
                                    URL.revokeObjectURL(this.photoPreview);
                                } catch (err) {}
                            }
                            this._photoUploadSeq = (this._photoUploadSeq || 0) + 1;
                            this.compressingPhoto = false;
                            this.photoFile = null;
                            this.photoPreview = null;
                            this.photoName = '';
                            this.photoSizeBytes = 0;
                            this.photoSizeLabel = '';
                        },

                        submitCustody: function () {
                            var self = this;
                            this.errorMessage = '';
                            this.lastSubmittedCustody = null;

                            if (this.compressingPhoto) {
                                this.errorMessage = 'جاري تجهيز وضغط صورة الفاتورة الورقية، يرجى الانتظار لحظة...';
                                return;
                            }

                            if (!this.$store.ui.hasOpenCycle) {
                                this.errorMessage = 'لا توجد دورة تصفية مفتوحة للموزع حالياً — لا يمكن استلام بضاعة جديدة.';
                                window.scrollTo({ top: 0, behavior: 'smooth' });
                                return;
                            }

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
                                    small_units_qty: self.isCartonOnlyLine(line) ? 0 : Math.max(0, parseInt(line.small_units_qty, 10) || 0)
                                };
                            });

                            var activeCustodyCurrency = this.custodyDisplayCurrencyCode;
                            var displayItems = this.selectedLines.map(function (line, idx) {
                                var cartons = Math.max(0, parseInt(line.cartons_qty, 10) || 0);
                                var upc = Math.max(1, Number(line.units_per_carton) || 1);
                                var smallUnits = self.isCartonOnlyLine(line) ? 0 : Math.max(0, parseInt(line.small_units_qty, 10) || 0);
                                return {
                                    id: 'offline_citem_' + idx + '_' + line.product_id,
                                    product_id: Number(line.product_id),
                                    product_name: line.name,
                                    currency_code: String(line.currency_code || activeCustodyCurrency).toUpperCase(),
                                    cartons_qty: cartons,
                                    small_units_qty: smallUnits,
                                    units_per_carton: upc,
                                    units_per_carton_snapshot: upc,
                                    is_carton_only: self.isCartonOnlyLine(line),
                                    total_base_units: (cartons * upc) + smallUnits,
                                    line_total: self.lineTotal(line)
                                };
                            });

                            var metaSnapshot = {
                                title: 'عهدة فاتورة #' + normalizedPaperNumber,
                                currency_code: activeCustodyCurrency,
                                paper_invoice_number: normalizedPaperNumber,
                                paper_invoice_total: this.paperTotalNumber,
                                calculated_total: this.itemsTotal,
                                difference_amount: this.difference,
                                is_matched: this.isMatched,
                                device_created_at: deviceCreatedAt,
                                items: displayItems
                            };

                            function queueCustodyOffline() {
                                if (!self.$store.ui.hasOpenCycle) {
                                    self.submitting = false;
                                    self.errorMessage = 'لا توجد دورة تصفية مفتوحة للموزع حالياً — لا يمكن استلام بضاعة جديدة.';
                                    window.scrollTo({ top: 0, behavior: 'smooth' });
                                    return;
                                }

                                if (!window.JawasOffline) {
                                    self.submitting = false;
                                    self.errorMessage = 'تعذر حفظ العهدة محلياً.';
                                    return;
                                }

                                window.JawasOffline.fileToCompressedBase64(self.photoFile, 1280, 0.78)
                                    .then(function (compressedBase64) {
                                        var jsonPayload = {
                                            client_uuid: self.clientUuid,
                                            currency_code: activeCustodyCurrency,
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
                                        window.jawasHaptic(15);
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
                            formData.append('currency_code', activeCustodyCurrency);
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
                                    if (res.status === 422 && String(res.message || '').indexOf('دورة تصفية') !== -1) {
                                        self.$store.ui.settlementCycle = null;
                                        self.$store.ui.persistOptimisticSnapshot();
                                        self.$store.ui.refreshData(true);
                                    }
                                    self.errorMessage = res.message;
                                    window.scrollTo({ top: 0, behavior: 'smooth' });
                                    return;
                                }

                                window.jawasHaptic(15);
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
                                self.loadHistory(true);
                            });
                        },

                        formatCustodyItemUnits: function (item) {
                            var prod = this.$store.ui.productById(item.product_id);
                            var largeName = item.major_unit_name || item.large_unit_name || (prod && (prod.major_unit_name || prod.large_unit_name)) || 'كرتون';
                            var smallName = item.small_unit_name || (prod && prod.small_unit_name) || 'باكت';
                            var parts = [];
                            if (Number(item.cartons_qty) > 0) {
                                parts.push(item.cartons_qty + ' ' + largeName);
                            }
                            if (Number(item.small_units_qty) > 0) {
                                parts.push(item.small_units_qty + ' ' + smallName);
                            }
                            return parts.length > 0 ? parts.join(' و ') : ('0 ' + largeName);
                        },

                        toggleCustodyMenu: function (custodyId) {
                            this.openCustodyMenuId = (this.openCustodyMenuId === custodyId) ? null : custodyId;
                        },

                        closeCustodyMenu: function () {
                            this.openCustodyMenuId = null;
                        },

                        custodyHasPhoto: function (custody) {
                            if (!custody) {
                                return false;
                            }
                            return Boolean(custody.has_photo || custody.paper_photo_path || custody.paper_photo_data_url);
                        },

                        custodyVarianceAbs: function (custody) {
                            if (!custody) {
                                return 0;
                            }
                            var calc = Number(custody.calculated_total || 0);
                            var paper = Number(custody.paper_invoice_total || 0);
                            return Math.round(Math.abs(calc - paper) * 100) / 100;
                        },

                        revokeCustodyPhotoUrl: function () {
                            if (this._activePhotoObjectUrl) {
                                try {
                                    URL.revokeObjectURL(this._activePhotoObjectUrl);
                                } catch (err) {}
                                this._activePhotoObjectUrl = null;
                            }
                        },

                        openCustodyPhoto: function (custody) {
                            var self = this;
                            if (!custody || !this.custodyHasPhoto(custody)) {
                                return;
                            }
                            this.openCustodyMenuId = null;
                            this.revokeCustodyPhotoUrl();
                            var seq = (this._photoFetchSeq || 0) + 1;
                            this._photoFetchSeq = seq;
                            this.photoModalCustody = custody;
                            this.photoModalSrc = null;
                            this.photoModalError = '';
                            this.photoModalOpen = true;

                            if (custody.paper_photo_data_url) {
                                this.photoModalLoading = false;
                                this.photoModalSrc = custody.paper_photo_data_url;
                                return;
                            }

                            if ((typeof navigator !== 'undefined' && navigator.onLine === false) || !this.$store.ui.isOnline) {
                                this.photoModalLoading = false;
                                this.photoModalError = 'تعذر تحميل الصورة في وضع عدم الاتصال — يرجى الاتصال بالإنترنت والمحاولة مجدداً';
                                return;
                            }

                            if (!window.JawasApi || typeof window.JawasApi.getCustodyPhotoBlob !== 'function') {
                                this.photoModalLoading = false;
                                this.photoModalError = 'تعذر تحميل صورة السند.';
                                return;
                            }

                            this.photoModalLoading = true;
                            window.JawasApi.getCustodyPhotoBlob(custody.id).then(function (blob) {
                                if (self._photoFetchSeq !== seq || !self.photoModalOpen) {
                                    return;
                                }
                                var objUrl = URL.createObjectURL(blob);
                                self._activePhotoObjectUrl = objUrl;
                                self.photoModalSrc = objUrl;
                                self.photoModalLoading = false;
                            }).catch(function (err) {
                                if (self._photoFetchSeq !== seq || !self.photoModalOpen) {
                                    return;
                                }
                                self.photoModalLoading = false;
                                if (err && err.isNetworkError) {
                                    self.photoModalError = 'تعذر تحميل الصورة في وضع عدم الاتصال — يرجى الاتصال بالإنترنت والمحاولة مجدداً';
                                    return;
                                }
                                self.photoModalError = (err && err.message) ? err.message : 'صورة السند غير متوفرة حالياً.';
                            });
                        },

                        closeCustodyPhoto: function () {
                            this._photoFetchSeq = (this._photoFetchSeq || 0) + 1;
                            this.photoModalOpen = false;
                            this.photoModalLoading = false;
                            this.photoModalSrc = null;
                            this.photoModalError = '';
                            this.photoModalCustody = null;
                            this.revokeCustodyPhotoUrl();
                        },

                        openCustodyDetails: function (custody) {
                            if (!custody) {
                                return;
                            }
                            this.openCustodyMenuId = null;
                            this.detailModalCustody = custody;
                            this.detailModalOpen = true;
                        },

                        closeCustodyDetails: function () {
                            this.detailModalOpen = false;
                        },

                        switchToPhotoFromDetails: function () {
                            var target = this.detailModalCustody;
                            if (!target || !this.custodyHasPhoto(target)) {
                                return;
                            }
                            this.detailModalOpen = false;
                            this.openCustodyPhoto(target);
                        },

                        confirmResetCustodyForm: function () {
                            var self = this;
                            if (this.submitting) {
                                return;
                            }
                            this.$store.ui.openConfirm({
                                title: 'مسح مسودة العهدة الحالية',
                                message: 'سيتم تصفير جميع الكميات وبيانات الفاتورة الورقية المدخلة.',
                                targetLabel: this.enteredCount > 0 ? ('عدد الأصناف المُدخلة: ' + this.enteredCount) : '',
                                confirmText: 'مسح المسودة',
                                variant: 'warning',
                                onConfirm: function () {
                                    self.resetCustodyForm();
                                    self.$store.ui.notify('تم مسح مسودة العهدة.', 'info');
                                }
                            });
                        },

                        formatDateLabel: formatReceiptDateTime,
                        formatMoney: formatMoney,
                        formatExchangeRate: formatExchangeRate
                    };
                });

                Alpine.data('inventoryScreen', function (config) {
                    return {
                        activeTab: (config && config.activeTab) || 'stock',
                        serverInvoices: [],
                        serverReturns: [],
                        loadingInvoices: false,
                        loadingReturns: false,

                        init: function () {
                            var self = this;

                            window.addEventListener('jawas:outbox-synced', function () {
                                self.fetchCycleInvoices();
                                self.fetchCycleReturns();
                            });

                            window.addEventListener('jawas:sales-return-saved', function (e) {
                                var d = (e && e.detail) || {};
                                if (d.invoice_id && Array.isArray(d.lines)) {
                                    var deltaByItem = {};
                                    d.lines.forEach(function (ln) {
                                        if (ln.invoice_item_id) {
                                            deltaByItem[Number(ln.invoice_item_id)] = Number(ln.total_base_units) || 0;
                                        }
                                    });
                                    self.serverInvoices = self.serverInvoices.map(function (inv) {
                                        if (Number(inv.id) !== Number(d.invoice_id) || !Array.isArray(inv.items)) {
                                            return inv;
                                        }
                                        return Object.assign({}, inv, {
                                            items: inv.items.map(function (it) {
                                                var delta = deltaByItem[Number(it.invoice_item_id || it.id)] || 0;
                                                if (delta <= 0) {
                                                    return it;
                                                }
                                                return Object.assign({}, it, {
                                                    returned_base_units: (Number(it.returned_base_units) || 0) + delta,
                                                    remaining_returnable_base_units: Math.max(0, (Number(it.remaining_returnable_base_units) || 0) - delta)
                                                });
                                            })
                                        });
                                    });
                                }
                                if (d.return_record && !d.is_offline) {
                                    var rec = d.return_record;
                                    self.serverReturns = [rec].concat(self.serverReturns.filter(function (ex) {
                                        return String(ex.client_uuid || '') !== String(rec.client_uuid || '') && Number(ex.id) !== Number(rec.id);
                                    }));
                                }
                            });

                            window.addEventListener('jawas:receipt-printed', function (e) {
                                var d = (e && e.detail) || {};
                                if (d.type === 'invoice' && d.server_id) {
                                    self.serverInvoices = self.serverInvoices.map(function (inv) {
                                        if (Number(inv.id) === Number(d.server_id)) {
                                            return Object.assign({}, inv, { print_count: d.print_count });
                                        }
                                        return inv;
                                    });
                                }
                            });

                            if (Array.isArray(this.$store.ui.salesReturns) && this.$store.ui.salesReturns.length > 0) {
                                this.serverReturns = this.$store.ui.salesReturns.slice();
                            }

                            if (window.JawasApi && window.JawasApi.getToken()) {
                                this.fetchCycleInvoices();
                                this.fetchCycleReturns();
                            }
                        },

                        fetchCycleInvoices: function () {
                            var self = this;
                            if (!window.JawasApi || !window.JawasApi.getToken()) {
                                return Promise.resolve();
                            }
                            if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                                return Promise.resolve();
                            }
                            this.loadingInvoices = true;
                            return window.JawasApi.getInvoices({ current_cycle_only: true }).then(function (res) {
                                self.loadingInvoices = false;
                                if (res.ok && Array.isArray(res.data)) {
                                    self.serverInvoices = res.data;
                                }
                            });
                        },

                        fetchCycleReturns: function () {
                            var self = this;
                            if (!window.JawasApi || !window.JawasApi.getToken() || typeof window.JawasApi.getReturns !== 'function') {
                                return Promise.resolve();
                            }
                            if (typeof navigator !== 'undefined' && navigator.onLine === false) {
                                return Promise.resolve();
                            }
                            this.loadingReturns = true;
                            return window.JawasApi.getReturns({ current_cycle_only: true }).then(function (res) {
                                self.loadingReturns = false;
                                if (res && res.ok && Array.isArray(res.data)) {
                                    self.serverReturns = res.data;
                                }
                            });
                        },

                        get offlineReturns() {
                            var syncedUuids = {};
                            this.serverReturns.forEach(function (ret) {
                                if (ret && ret.client_uuid) {
                                    syncedUuids[String(ret.client_uuid).toLowerCase()] = true;
                                }
                            });
                            return (this.$store.ui.outboxItems || [])
                                .filter(function (item) {
                                    return item.entity_type === 'return' && !syncedUuids[String(item.client_uuid).toLowerCase()];
                                })
                                .map(function (item) {
                                    var meta = item.meta || {};
                                    var rec = meta.return_record || {};
                                    return Object.assign({}, rec, {
                                        id: 'offline_' + item.client_uuid,
                                        client_uuid: item.client_uuid,
                                        return_number: rec.return_number || shortOfflineRef('OFF-RET', item.client_uuid),
                                        invoice_number: rec.invoice_number || meta.invoice_number || '',
                                        customer_name: rec.customer_name || meta.customer_name || 'عميل',
                                        settlement_type: rec.settlement_type || meta.settlement_type || 'credit',
                                        currency_code: rec.currency_code || meta.currency_code || 'SAR',
                                        total_amount: rec.total_amount != null ? rec.total_amount : (Number(meta.total_amount || 0).toFixed(2)),
                                        notes: rec.notes || meta.notes || null,
                                        items: Array.isArray(rec.items) ? rec.items : (Array.isArray(meta.display_items) ? meta.display_items : []),
                                        returned_at: rec.returned_at || meta.device_created_at || item.created_at,
                                        pending_sync: item.status === 'pending',
                                        sync_failed: item.status === 'failed',
                                        sync_error: item.error_message || null
                                    });
                                });
                        },

                        get combinedReturns() {
                            var base = this.serverReturns.length > 0 ? this.serverReturns : (this.$store.ui.salesReturns || []);
                            var activeCycleId = this.$store.ui.settlementCycle ? Number(this.$store.ui.settlementCycle.id) : null;
                            var filteredServer = activeCycleId
                                ? base.filter(function (ret) { return !ret.cycle_id || Number(ret.cycle_id) === activeCycleId; })
                                : base;
                            return this.offlineReturns.concat(filteredServer);
                        },

                        get offlineInvoices() {
                            var syncedUuids = {};
                            this.serverInvoices.forEach(function (inv) {
                                if (inv && inv.client_uuid) {
                                    syncedUuids[String(inv.client_uuid).toLowerCase()] = true;
                                }
                            });

                            return (this.$store.ui.outboxItems || [])
                                .filter(function (item) {
                                    return item.entity_type === 'invoice' && !syncedUuids[String(item.client_uuid).toLowerCase()];
                                })
                                .map(function (item) {
                                    var meta = item.meta || {};
                                    var rec = meta.receipt || {};
                                    return Object.assign({}, rec, {
                                        id: 'offline_' + item.client_uuid,
                                        client_uuid: item.client_uuid,
                                        invoice_number: rec.invoice_number || shortOfflineRef('OFF-INV', item.client_uuid),
                                        customer_name: meta.customer_name || rec.customer_name || 'عميل',
                                        grand_total_base: meta.grand_total_base || rec.grand_total_base || 0,
                                        payment_type: meta.payment_type || 'credit',
                                        device_created_at: meta.device_created_at || item.created_at,
                                        pending_sync: item.status === 'pending',
                                        sync_failed: item.status === 'failed',
                                        sync_error: item.error_message || null
                                    });
                                });
                        },

                        get combinedInvoices() {
                            return this.offlineInvoices.concat(this.serverInvoices);
                        },

                        openInvoiceForReprint: function (invoice) {
                            this.$store.ui.openInvoiceReceipt(invoice);
                        },

                        paymentBadgeLabel: function (paymentType) {
                            if (paymentType === 'cash' || paymentType === 'paid') {
                                return 'كاش';
                            }
                            if (paymentType === 'partial') {
                                return 'جزئي';
                            }
                            return 'آجل';
                        },

                        isCartonOnlyStock: function (stock) {
                            if (!stock) {
                                return false;
                            }
                            var prod = this.$store.ui.productById(stock.product_id);
                            var flag = stock.is_carton_only !== undefined
                                ? Boolean(stock.is_carton_only)
                                : (prod && prod.is_carton_only !== undefined ? Boolean(prod.is_carton_only) : false);
                            var upc = stock.units_per_carton != null
                                ? Number(stock.units_per_carton)
                                : (prod && prod.units_per_carton != null ? Number(prod.units_per_carton) : 12);
                            return flag || upc === 1;
                        },

                        unitBreakdownLabel: function (stock) {
                            var prod = this.$store.ui.productById(stock.product_id);
                            var largeName = stock.major_unit_name || stock.large_unit_name || (prod && (prod.major_unit_name || prod.large_unit_name)) || 'كرتون';
                            var smallName = (prod && prod.small_unit_name) || 'باكت';
                            var upc = Math.max(1, Number(stock.units_per_carton != null ? stock.units_per_carton : (prod && prod.units_per_carton != null ? prod.units_per_carton : 12)));
                            var base = stock.quantity_base_units != null ? Math.max(0, Number(stock.quantity_base_units) || 0) : null;
                            var cartons = base !== null ? Math.floor(base / upc) : (Number(stock.cartons) || 0);
                            var packets = base !== null ? (base % upc) : (Number(stock.packets) || 0);
                            if (packets === 0) {
                                return cartons + ' ' + largeName;
                            }
                            return cartons + ' ' + largeName + ' • ' + packets + ' ' + smallName;
                        },

                        formatDateLabel: formatReceiptDateTime,
                        formatMoney: formatMoney,
                        formatExchangeRate: formatExchangeRate
                    };
                });

                Alpine.data('statementScreen', function (config) {
                    var pathParts = window.location.pathname.split('/');
                    var urlCustomerParam = decodeURIComponent(pathParts[pathParts.length - 1] || '');
                    if (urlCustomerParam === 'statement') {
                        urlCustomerParam = '';
                    }

                    return {
                        fallbackStore: config.store || {},
                        requestedCustomerKey: urlCustomerParam || String((config.store && config.store.id) || 1),
                        selectedAccountId: null,
                        selectedAccountCurrency: '',
                        filterType: '',
                        loadingStatement: false,
                        loadingEntryId: null,
                        apiStatement: null,
                        pendingOutboxEntries: [],
                        pendingOutboxLoaded: false,
                        cachedPaymentsMap: {},
                        returnableInvoicesOpen: false,
                        returnableInvoices: [],
                        returnableMeta: { current_page: 1, last_page: 1, per_page: 25, total: 0, has_more: false },
                        loadingReturnableInvoices: false,
                        loadingMoreReturnableInvoices: false,
                        returnableSearchQuery: '',
                        returnableFilterOnlyReturnable: true,
                        returnableFilterDays: '',
                        returnableFilterCurrency: '',
                        returnableSearchTimer: null,
                        returnableRequestSeq: 0,
                        returnableCurrenciesSeen: {},
                        editModalOpen: false,
                        editForm: {
                            name: '',
                            phone_local: '',
                            region_id: '',
                            address: '',
                            submitting: false,
                            errorMessage: ''
                        },

                        init: function () {
                            var self = this;

                            var queryAccount = '';
                            try {
                                queryAccount = new URLSearchParams(window.location.search).get('account') || '';
                            } catch (e) {}

                            var initialAcc = null;
                            var availTabs = this.visibleAccountTabs;
                            if (queryAccount) {
                                initialAcc = availTabs.find(function (t) {
                                    return String(t.currency_code).toUpperCase() === String(queryAccount).toUpperCase() || String(t.id) === String(queryAccount);
                                }) || null;
                            }
                            if (!initialAcc && availTabs.length > 0) {
                                initialAcc = availTabs.find(function (t) { return (Number(t.balance) || 0) > 0.009; })
                                    || availTabs.find(function (t) { return t.currency_code === 'SAR'; })
                                    || availTabs[0];
                            }
                            if (initialAcc) {
                                this.selectedAccountId = initialAcc.id;
                                this.selectedAccountCurrency = initialAcc.currency_code;
                            }

                            var initialServerId = this.resolvedServerCustomerId;
                            if (initialServerId && window.JawasApi && typeof window.JawasApi.getCachedCustomerStatement === 'function') {
                                var cacheAccKey = this.selectedAccountId || this.selectedAccountCurrency || null;
                                var cachedInit = window.JawasApi.getCachedCustomerStatement(initialServerId, cacheAccKey);
                                if (cachedInit) {
                                    this.apiStatement = cachedInit;
                                }
                            }

                            this.refreshPendingOutboxEntries();

                            window.addEventListener('jawas:outbox-changed', function () {
                                self.refreshPendingOutboxEntries();
                            });

                            window.addEventListener('jawas:payment-saved', function () {
                                self.refreshPendingOutboxEntries();
                                self.loadStatement();
                            });

                            window.addEventListener('jawas:sales-return-saved', function (e) {
                                var d = (e && e.detail) || {};
                                if (d.invoice_id && Array.isArray(d.lines)) {
                                    var deltaByItem = {};
                                    d.lines.forEach(function (ln) {
                                        if (ln.invoice_item_id) {
                                            deltaByItem[Number(ln.invoice_item_id)] = Number(ln.total_base_units) || 0;
                                        }
                                    });
                                    self.returnableInvoices = self.returnableInvoices.map(function (inv) {
                                        if (Number(inv.id) !== Number(d.invoice_id) || !Array.isArray(inv.items)) {
                                            return inv;
                                        }
                                        var nextItems = inv.items.map(function (it) {
                                            var delta = deltaByItem[Number(it.invoice_item_id || it.id)] || 0;
                                            if (delta <= 0) { return it; }
                                            return Object.assign({}, it, {
                                                returned_base_units: (Number(it.returned_base_units) || 0) + delta,
                                                remaining_returnable_base_units: Math.max(0, (Number(it.remaining_returnable_base_units) || 0) - delta)
                                            });
                                        });
                                        var remSum = nextItems.reduce(function (s, it) { return s + (Number(it.remaining_returnable_base_units) || 0); }, 0);
                                        return Object.assign({}, inv, {
                                            items: nextItems,
                                            has_returnable_items: remSum > 0
                                        });
                                    });
                                }
                                self.refreshPendingOutboxEntries();
                                self.loadStatement();
                            });

                            window.addEventListener('jawas:outbox-synced', function () {
                                self.refreshPendingOutboxEntries();
                                self.loadStatement();
                            });

                            window.addEventListener('jawas:customer-updated', function (e) {
                                if (e.detail && self.apiStatement && self.apiStatement.customer) {
                                    var d = e.detail;
                                    var sameId = d.id && self.apiStatement.customer.id && Number(d.id) === Number(self.apiStatement.customer.id);
                                    var sameUuid = d.client_uuid && self.apiStatement.customer.client_uuid && String(d.client_uuid).toLowerCase() === String(self.apiStatement.customer.client_uuid).toLowerCase();
                                    if (sameId || sameUuid) {
                                        self.apiStatement.customer = Object.assign({}, self.apiStatement.customer, {
                                            name: d.name,
                                            phone: d.phone,
                                            phone_local: d.phone_local || self.$store.ui.localPhone(d),
                                            region_id: d.region_id,
                                            region: self.$store.ui.regionNameById(d.region_id),
                                            address: d.address
                                        });
                                    }
                                }
                            });

                            if (window.JawasApi && window.JawasApi.getToken()) {
                                this.loadStatement();
                            }
                        },

                        refreshPendingOutboxEntries: function () {
                            var self = this;
                            if (!window.JawasOffline || typeof window.JawasOffline.getPendingCustomerEntries !== 'function') {
                                return Promise.resolve([]);
                            }
                            var serverId = this.resolvedServerCustomerId;
                            var targetUuid = (this.liveCustomer && this.liveCustomer.client_uuid)
                                ? String(this.liveCustomer.client_uuid).toLowerCase()
                                : (window.JawasOffline.isOfflineId(this.requestedCustomerKey)
                                    ? window.JawasOffline.extractClientUuid(this.requestedCustomerKey)
                                    : '');

                            return window.JawasOffline.getPendingCustomerEntries(serverId, targetUuid, {
                                customer_account_id: this.selectedAccountId,
                                currency_code: this.selectedAccountCurrency
                            }).then(function (entries) {
                                self.pendingOutboxEntries = Array.isArray(entries) ? entries : [];
                                self.pendingOutboxLoaded = true;
                                return self.pendingOutboxEntries;
                            });
                        },

                        get customerAccounts() {
                            if (this.apiStatement && Array.isArray(this.apiStatement.accounts) && this.apiStatement.accounts.length > 0) {
                                return this.apiStatement.accounts;
                            }
                            if (this.liveCustomer && Array.isArray(this.liveCustomer.accounts) && this.liveCustomer.accounts.length > 0) {
                                return this.liveCustomer.accounts;
                            }
                            if (this.fallbackStore && Array.isArray(this.fallbackStore.accounts) && this.fallbackStore.accounts.length > 0) {
                                return this.fallbackStore.accounts;
                            }
                            return [];
                        },

                        get visibleAccountTabs() {
                            var accs = this.customerAccounts;
                            if (!Array.isArray(accs) || accs.length === 0) {
                                return [{ id: null, currency_code: 'SAR', label: 'دفتر السعودي', symbol: 'ر.س', balance: 0 }];
                            }
                            var tabs = [];
                            ['SAR', 'YER', 'USD'].forEach(function (code) {
                                var found = accs.find(function (a) {
                                    return a && String(a.currency_code || '').toUpperCase() === code;
                                });
                                if (!found) {
                                    return;
                                }
                                var lbl = code === 'SAR' ? 'دفتر السعودي' : (code === 'YER' ? 'دفتر اليمني' : 'دفتر الدولار');
                                tabs.push({
                                    id: found.id || null,
                                    currency_code: code,
                                    label: lbl,
                                    symbol: window.currencySymbol(code),
                                    balance: Number(found.current_balance) || 0,
                                    is_active: found.is_active !== false
                                });
                            });
                            accs.forEach(function (a) {
                                var code = String(a && a.currency_code || '').toUpperCase();
                                if (code && ['SAR', 'YER', 'USD'].indexOf(code) === -1) {
                                    tabs.push({
                                        id: a.id || null,
                                        currency_code: code,
                                        label: 'دفتر ' + code,
                                        symbol: window.currencySymbol(code),
                                        balance: Number(a.current_balance) || 0,
                                        is_active: a.is_active !== false
                                    });
                                }
                            });
                            return tabs;
                        },

                        get activeAccountTab() {
                            var self = this;
                            var tabs = this.visibleAccountTabs;
                            return tabs.find(function (t) {
                                if (self.selectedAccountId && t.id && Number(t.id) === Number(self.selectedAccountId)) {
                                    return true;
                                }
                                if (self.selectedAccountCurrency && String(t.currency_code).toUpperCase() === String(self.selectedAccountCurrency).toUpperCase()) {
                                    return true;
                                }
                                return false;
                            }) || tabs[0] || null;
                        },

                        get currentAccountCurrencyCode() {
                            var tab = this.activeAccountTab;
                            if (tab && tab.currency_code) {
                                return tab.currency_code;
                            }
                            if (this.apiStatement && this.apiStatement.selected_account && this.apiStatement.selected_account.currency_code) {
                                return String(this.apiStatement.selected_account.currency_code).toUpperCase();
                            }
                            return 'SAR';
                        },

                        get currentCurrencySymbol() {
                            return window.currencySymbol(this.currentAccountCurrencyCode);
                        },

                        selectAccountTab: function (tab) {
                            if (!tab) {
                                return;
                            }
                            this.selectedAccountId = tab.id || null;
                            this.selectedAccountCurrency = String(tab.currency_code || 'SAR').toUpperCase();
                            this.pendingOutboxLoaded = false;
                            this.refreshPendingOutboxEntries();
                            var serverId = this.resolvedServerCustomerId;
                            if (serverId && window.JawasApi && typeof window.JawasApi.getCachedCustomerStatement === 'function') {
                                var cached = window.JawasApi.getCachedCustomerStatement(serverId, tab.id || tab.currency_code);
                                if (cached) {
                                    this.apiStatement = cached;
                                }
                            }
                            this.loadStatement();
                        },

                        get liveCustomer() {
                            return this.$store.ui.customerByAnyId(this.requestedCustomerKey) || null;
                        },

                        get isOfflineOnlyCustomer() {
                            if (window.JawasOffline && window.JawasOffline.isOfflineId(this.requestedCustomerKey)) {
                                return true;
                            }
                            return Boolean(this.liveCustomer && window.JawasOffline && window.JawasOffline.isOfflineId(this.liveCustomer.id));
                        },

                        get resolvedServerCustomerId() {
                            if (!window.JawasOffline.isOfflineId(this.requestedCustomerKey)) {
                                return Number(this.requestedCustomerKey);
                            }
                            if (this.liveCustomer && !window.JawasOffline.isOfflineId(this.liveCustomer.id)) {
                                return Number(this.liveCustomer.id);
                            }
                            return null;
                        },

                        get customerName() {
                            if (this.apiStatement && this.apiStatement.customer) {
                                return this.apiStatement.customer.name;
                            }
                            return this.liveCustomer ? this.liveCustomer.name : (this.fallbackStore.name || 'عميل');
                        },

                        get customerPhoneLocal() {
                            if (this.apiStatement && this.apiStatement.customer) {
                                if (this.apiStatement.customer.phone_local) {
                                    return this.apiStatement.customer.phone_local;
                                }
                                if (this.apiStatement.customer.phone) {
                                    return this.$store.ui.localPhone(this.apiStatement.customer) || '';
                                }
                                return '';
                            }
                            var target = this.liveCustomer || this.fallbackStore;
                            return this.$store.ui.localPhone(target) || '';
                        },

                        get customerWhatsappPhone() {
                            var raw = (this.apiStatement && this.apiStatement.customer && this.apiStatement.customer.phone) ||
                                (this.liveCustomer && this.liveCustomer.phone) ||
                                this.fallbackStore.phone || '';
                            if (!raw) {
                                return '';
                            }
                            return (window.JawasApi ? window.JawasApi.normalizeYemeniPhone(raw) : raw) || '';
                        },

                        get customerRegionLabel() {
                            if (this.apiStatement && this.apiStatement.customer && this.apiStatement.customer.region) {
                                return this.apiStatement.customer.region;
                            }
                            if (this.liveCustomer) {
                                return this.$store.ui.regionNameById(this.liveCustomer.region_id);
                            }
                            return this.fallbackStore.region || '';
                        },

                        get customerAddress() {
                            if (this.apiStatement && this.apiStatement.customer && this.apiStatement.customer.address) {
                                return this.apiStatement.customer.address;
                            }
                            if (this.liveCustomer) {
                                return this.liveCustomer.address || '';
                            }
                            return this.fallbackStore.address || '';
                        },

                        get allPendingCustomerEntries() {
                            if (this.pendingOutboxLoaded) {
                                return this.pendingOutboxEntries;
                            }
                            var serverId = this.resolvedServerCustomerId;
                            var targetUuid = (this.liveCustomer && this.liveCustomer.client_uuid)
                                ? String(this.liveCustomer.client_uuid).toLowerCase()
                                : (window.JawasOffline.isOfflineId(this.requestedCustomerKey)
                                    ? window.JawasOffline.extractClientUuid(this.requestedCustomerKey)
                                    : '');

                            var list = [];

                            (this.$store.ui.outboxItems || []).forEach(function (item) {
                                if (item.entity_type !== 'invoice' && item.entity_type !== 'payment' && item.entity_type !== 'return') {
                                    return;
                                }
                                var p = item.payload || {};
                                var meta = item.meta || {};
                                var matchesId = serverId && Number(p.customer_id || meta.customer_id) === Number(serverId);
                                var matchesUuid = targetUuid && String(p.customer_client_uuid || meta.customer_client_uuid || '').toLowerCase() === targetUuid;

                                if (!matchesId && !matchesUuid) {
                                    return;
                                }

                                if (item.entity_type === 'invoice') {
                                    var invCurr = String(meta.invoice_currency_code || (meta.receipt && meta.receipt.currency_code) || 'SAR').toUpperCase();
                                    var grand = Number(meta.grand_total_original != null ? meta.grand_total_original : meta.grand_total_base) || 0;
                                    var paid = Number(meta.paid_amount_account != null ? meta.paid_amount_account : meta.paid_amount_base) || 0;
                                    list.push({
                                        id: 'offline_inv_' + item.client_uuid,
                                        entry_type: 'invoice',
                                        type_label: 'فاتورة مبيعات (محلية)',
                                        currency_code: invCurr,
                                        account_currency_code: invCurr,
                                        reference_id: null,
                                        reference_number: shortOfflineRef('OFF-INV', item.client_uuid),
                                        debit: grand,
                                        credit: paid,
                                        running_balance: null,
                                        note: paid > 0 ? ('مدفوع فوري: ' + formatMoney(paid) + ' ' + window.currencySymbol(invCurr)) : 'فاتورة آجلة',
                                        created_at: meta.device_created_at || item.created_at,
                                        pending_sync: item.status === 'pending',
                                        sync_failed: item.status === 'failed',
                                        sync_error: item.error_message || null,
                                        offline_receipt: meta.receipt || null
                                    });
                                } else if (item.entity_type === 'payment') {
                                    var payCurr = String(p.account_currency_code || meta.account_currency_code || meta.currency_code || 'SAR').toUpperCase();
                                    var amtAcc = Number(meta.account_amount != null ? meta.account_amount : meta.amount_base) || 0;
                                    list.push({
                                        id: 'offline_pay_' + item.client_uuid,
                                        entry_type: 'payment',
                                        type_label: 'سند قبض (محلي)',
                                        currency_code: payCurr,
                                        account_currency_code: payCurr,
                                        reference_id: null,
                                        reference_number: shortOfflineRef('OFF-PAY', item.client_uuid),
                                        debit: 0,
                                        credit: amtAcc,
                                        running_balance: null,
                                        note: meta.note || '',
                                        created_at: meta.device_created_at || item.created_at,
                                        pending_sync: item.status === 'pending',
                                        sync_failed: item.status === 'failed',
                                        sync_error: item.error_message || null,
                                        offline_receipt: meta.receipt || null
                                    });
                                } else if (item.entity_type === 'return') {
                                    var retCurr = String(meta.currency_code || 'SAR').toUpperCase();
                                    var retType = String(p.settlement_type || meta.settlement_type || 'credit').toLowerCase();
                                    var retTot = Number(meta.total_amount || 0) || 0;
                                    list.push({
                                        id: 'offline_ret_' + item.client_uuid,
                                        entry_type: 'return',
                                        type_label: 'مرتجع مبيعات (محلي)',
                                        currency_code: retCurr,
                                        account_currency_code: retCurr,
                                        customer_account_id: meta.customer_account_id || null,
                                        reference_id: null,
                                        reference_number: shortOfflineRef('OFF-RET', item.client_uuid),
                                        amount_original: retTot.toFixed(2),
                                        debit: 0,
                                        credit: retType === 'credit' ? retTot : 0,
                                        running_balance: null,
                                        note: (retType === 'cash' ? 'رد نقدي (كاش)' : 'خصم من المديونية')
                                            + (meta.invoice_number ? (' — فاتورة ' + meta.invoice_number) : '')
                                            + (meta.notes ? (' • ' + meta.notes) : ''),
                                        created_at: meta.device_created_at || item.created_at,
                                        pending_sync: item.status === 'pending',
                                        sync_failed: item.status === 'failed',
                                        sync_error: item.error_message || null,
                                        sales_return: meta.return_record || null
                                    });
                                }
                            });

                            return list;
                        },

                        get pendingCustomerEntries() {
                            var self = this;
                            var activeCurr = String(this.currentAccountCurrencyCode || '').toUpperCase();
                            var activeAccId = this.selectedAccountId ? Number(this.selectedAccountId) : null;
                            return this.allPendingCustomerEntries.filter(function (entry) {
                                if (activeCurr) {
                                    var entryAccId = entry.customer_account_id ? Number(entry.customer_account_id) : null;
                                    var entryAccCurr = String(entry.account_currency_code || entry.currency_code || '').toUpperCase();
                                    if (activeAccId && entryAccId) {
                                        if (entryAccId !== activeAccId) {
                                            return false;
                                        }
                                    } else if (entryAccCurr && entryAccCurr !== activeCurr) {
                                        return false;
                                    }
                                }
                                if (self.filterType === 'invoice') {
                                    return entry.entry_type === 'invoice';
                                }
                                if (self.filterType === 'payment') {
                                    return entry.entry_type === 'payment';
                                }
                                if (self.filterType === 'return') {
                                    return entry.entry_type === 'return';
                                }
                                return true;
                            });
                        },

                        get serverEntries() {
                            return (this.apiStatement && Array.isArray(this.apiStatement.entries))
                                ? this.apiStatement.entries
                                : [];
                        },

                        get balance() {
                            var activeTab = this.activeAccountTab;
                            if (this.liveCustomer && activeTab) {
                                return this.$store.ui.customerBalanceInCurrency(this.liveCustomer, activeTab.currency_code);
                            }
                            if (this.apiStatement && this.apiStatement.selected_account) {
                                return Number(this.apiStatement.selected_account.current_balance) || 0;
                            }
                            if (this.apiStatement && this.apiStatement.summary) {
                                return Number(this.apiStatement.summary.current_balance) || 0;
                            }
                            if (this.liveCustomer) {
                                return Number(this.liveCustomer.current_balance) || 0;
                            }
                            return 0;
                        },

                        get totalDebit() {
                            var base = (this.apiStatement && this.apiStatement.summary)
                                ? (Number(this.apiStatement.summary.total_debit) || 0)
                                : 0;
                            var activeCurr = String(this.currentAccountCurrencyCode || '').toUpperCase();
                            var activeAccId = this.selectedAccountId ? Number(this.selectedAccountId) : null;
                            var pendingAdd = this.allPendingCustomerEntries.reduce(function (s, e) {
                                if (activeCurr) {
                                    var eAccId = e.customer_account_id ? Number(e.customer_account_id) : null;
                                    var eAccCurr = String(e.account_currency_code || e.currency_code || '').toUpperCase();
                                    if (activeAccId && eAccId) {
                                        if (eAccId !== activeAccId) {
                                            return s;
                                        }
                                    } else if (eAccCurr && eAccCurr !== activeCurr) {
                                        return s;
                                    }
                                }
                                return s + (Number(e.debit) || 0);
                            }, 0);
                            return Math.round((base + pendingAdd) * 100) / 100;
                        },

                        get totalCredit() {
                            var base = (this.apiStatement && this.apiStatement.summary)
                                ? (Number(this.apiStatement.summary.total_credit) || 0)
                                : 0;
                            var activeCurr = String(this.currentAccountCurrencyCode || '').toUpperCase();
                            var activeAccId = this.selectedAccountId ? Number(this.selectedAccountId) : null;
                            var pendingAdd = this.allPendingCustomerEntries.reduce(function (s, e) {
                                if (activeCurr) {
                                    var eAccId = e.customer_account_id ? Number(e.customer_account_id) : null;
                                    var eAccCurr = String(e.account_currency_code || e.currency_code || '').toUpperCase();
                                    if (activeAccId && eAccId) {
                                        if (eAccId !== activeAccId) {
                                            return s;
                                        }
                                    } else if (eAccCurr && eAccCurr !== activeCurr) {
                                        return s;
                                    }
                                }
                                return s + (Number(e.credit) || 0);
                            }, 0);
                            return Math.round((base + pendingAdd) * 100) / 100;
                        },

                        isEntryPrintable: function (entry) {
                            if (!entry) {
                                return false;
                            }
                            if (entry.is_printable === false || entry.has_receipt === false) {
                                return false;
                            }
                            return entry.entry_type === 'invoice' || entry.entry_type === 'payment';
                        },

                        setFilter: function (type) {
                            this.filterType = type;
                            this.loadStatement();
                        },

                        loadStatement: function () {
                            var self = this;
                            var serverId = this.resolvedServerCustomerId;
                            if (!serverId || !window.JawasApi || !window.JawasApi.getToken()) {
                                return Promise.resolve();
                            }

                            var fetchFn = typeof window.JawasApi.fetchCustomerStatement === 'function'
                                ? window.JawasApi.fetchCustomerStatement
                                : window.JawasApi.getCustomerStatement;

                            if (!this.apiStatement) {
                                this.loadingStatement = true;
                            }

                            var statementFilters = {
                                type: this.filterType,
                                per_page: 100
                            };
                            if (this.selectedAccountId) {
                                statementFilters.customer_account_id = this.selectedAccountId;
                            }
                            if (this.selectedAccountCurrency) {
                                statementFilters.currency_code = this.selectedAccountCurrency;
                            }

                            return fetchFn(serverId, statementFilters).then(function (res) {
                                self.loadingStatement = false;
                                if (res && res.ok && res.data) {
                                    self.apiStatement = res.data;
                                    if (res.data.selected_account) {
                                        self.selectedAccountId = res.data.selected_account.id || self.selectedAccountId;
                                        self.selectedAccountCurrency = String(res.data.selected_account.currency_code || self.selectedAccountCurrency || 'SAR').toUpperCase();
                                    }
                                    if (res.data.customer) {
                                        self.$store.ui.syncCustomerRecord(res.data.customer);
                                    }
                                }
                            });
                        },

                        openEntryReceipt: function (entry) {
                            var self = this;
                            if (!entry || !this.isEntryPrintable(entry)) {
                                return;
                            }

                            var custSnapshot = {
                                id: this.resolvedServerCustomerId || this.requestedCustomerKey,
                                name: this.customerName,
                                region: this.customerRegionLabel,
                                address: this.customerAddress,
                                phone_local: this.customerPhoneLocal,
                                current_balance: this.balance
                            };

                            if (entry.entry_type === 'invoice' && entry.invoice && Array.isArray(entry.invoice.items) && entry.invoice.items.length > 0) {
                                this.$store.ui.openInvoiceReceipt(entry.invoice, custSnapshot);
                                return;
                            }

                            if (entry.entry_type === 'payment' && entry.payment) {
                                this.$store.ui.openPaymentReceipt(entry.payment, custSnapshot);
                                return;
                            }

                            if (entry.offline_receipt) {
                                if (entry.entry_type === 'payment') {
                                    this.$store.ui.openPaymentReceipt(entry.offline_receipt, custSnapshot);
                                } else {
                                    this.$store.ui.openInvoiceReceipt(entry.offline_receipt, custSnapshot);
                                }
                                return;
                            }

                            if (entry.entry_type === 'invoice' && entry.reference_id) {
                                if (!this.$store.ui.isOnline) {
                                    if (entry.invoice) {
                                        this.$store.ui.openInvoiceReceipt(entry.invoice, custSnapshot);
                                        return;
                                    }
                                    this.$store.ui.openInvoiceReceipt({
                                        id: entry.reference_id,
                                        invoice_number: entry.reference_number || ('#' + entry.reference_id),
                                        customer_id: this.resolvedServerCustomerId,
                                        customer_name: this.customerName,
                                        payment_type: 'credit',
                                        currency_code: entry.currency_code || 'YER',
                                        exchange_rate: entry.exchange_rate || 1,
                                        grand_total_base: entry.debit || entry.amount_original || 0,
                                        paid_amount_original: 0,
                                        paid_amount_base: 0,
                                        remaining_credit_base: entry.debit || entry.amount_original || 0,
                                        customer_balance: entry.running_balance != null ? entry.running_balance : this.balance,
                                        device_created_at: entry.device_created_at || entry.created_at,
                                        items: []
                                    }, custSnapshot);
                                    return;
                                }
                                this.loadingEntryId = entry.id;
                                window.JawasApi.getInvoice(entry.reference_id).then(function (res) {
                                    self.loadingEntryId = null;
                                    if (res.ok && res.data) {
                                        self.$store.ui.openInvoiceReceipt(res.data, custSnapshot);
                                    } else if (entry.invoice) {
                                        self.$store.ui.openInvoiceReceipt(entry.invoice, custSnapshot);
                                    } else {
                                        self.$store.ui.notify(res.message || 'تعذر جلب تفاصيل الفاتورة.', 'warning');
                                    }
                                });
                                return;
                            }

                            if (entry.entry_type === 'payment' && entry.reference_id) {
                                if (this.cachedPaymentsMap[entry.reference_id]) {
                                    this.$store.ui.openPaymentReceipt(this.cachedPaymentsMap[entry.reference_id], custSnapshot);
                                    return;
                                }

                                if (this.$store.ui.isOnline && this.resolvedServerCustomerId) {
                                    this.loadingEntryId = entry.id;
                                    window.JawasApi.getPayments({ customer_id: this.resolvedServerCustomerId }).then(function (res) {
                                        self.loadingEntryId = null;
                                        if (res.ok && Array.isArray(res.data)) {
                                            res.data.forEach(function (p) {
                                                self.cachedPaymentsMap[p.id] = p;
                                            });
                                            if (self.cachedPaymentsMap[entry.reference_id]) {
                                                self.$store.ui.openPaymentReceipt(self.cachedPaymentsMap[entry.reference_id], custSnapshot);
                                                return;
                                            }
                                        }
                                        // Fallback direct print from ledger entry snapshot
                                        self.$store.ui.openPaymentReceipt({
                                            id: entry.reference_id,
                                            receipt_number: entry.reference_number || ('#' + entry.reference_id),
                                            customer_id: self.resolvedServerCustomerId,
                                            customer_name: self.customerName,
                                            currency_code: entry.currency_code || 'YER',
                                            exchange_rate: entry.exchange_rate || 1,
                                            amount_original: entry.amount_original || entry.credit,
                                            amount_base: entry.credit,
                                            note: entry.note,
                                            customer_balance: entry.running_balance,
                                            print_count: 1,
                                            created_at: entry.created_at
                                        }, custSnapshot);
                                    });
                                    return;
                                }

                                this.$store.ui.openPaymentReceipt({
                                    id: entry.reference_id,
                                    receipt_number: entry.reference_number || ('#' + entry.reference_id),
                                    customer_id: this.resolvedServerCustomerId,
                                    customer_name: this.customerName,
                                    currency_code: entry.currency_code || 'YER',
                                    exchange_rate: entry.exchange_rate || 1,
                                    amount_original: entry.amount_original || entry.credit,
                                    amount_base: entry.credit,
                                    note: entry.note,
                                    customer_balance: entry.running_balance,
                                    print_count: 1,
                                    created_at: entry.created_at
                                }, custSnapshot);
                            }
                        },

                        openNewSaleForCustomer: function () {
                            var key = this.resolvedServerCustomerId || this.requestedCustomerKey;
                            window.location.href = '/app/pos?store=' + encodeURIComponent(String(key));
                        },

                        openReturnEntryReceipt: function (entry) {
                            if (!entry) {
                                return;
                            }
                            var custSnapshot = {
                                id: this.resolvedServerCustomerId || this.requestedCustomerKey,
                                name: this.customerName,
                                region: this.customerRegionLabel,
                                address: this.customerAddress,
                                phone: (this.apiStatement && this.apiStatement.customer && this.apiStatement.customer.phone) || (this.liveCustomer && this.liveCustomer.phone) || '',
                                phone_local: this.customerPhoneLocal,
                                current_balance: this.balance
                            };
                            var retObj = entry.sales_return || {
                                id: entry.reference_id || null,
                                return_number: entry.reference_number || '',
                                customer_id: this.resolvedServerCustomerId,
                                customer_name: this.customerName,
                                currency_code: entry.currency_code || this.currentAccountCurrencyCode,
                                total_amount: entry.credit || entry.amount_original || 0,
                                settlement_type: Number(entry.credit) > 0 ? 'credit' : 'cash',
                                notes: entry.note || '',
                                returned_at: entry.device_created_at || entry.created_at,
                                items: []
                            };
                            this.$store.ui.openReturnReceipt(retObj, custSnapshot);
                        },

                        openPaymentForCustomer: function () {
                            var key = this.resolvedServerCustomerId || this.requestedCustomerKey;
                            this.$store.ui.openPaymentModal(key, this.currentAccountCurrencyCode);
                        },

                        isInvoiceEntryFullyReturned: function (entry) {
                            return Boolean(entry && entry.entry_type === 'invoice' && entry.invoice && this.$store.ui.isInvoiceFullyReturned(entry.invoice));
                        },

                        openReturnableInvoicesSheet: function () {
                            var serverId = this.resolvedServerCustomerId;
                            if (!serverId) {
                                this.$store.ui.notify('يمكن تسجيل المرتجع بعد مزامنة بيانات البقالة مع الخادم.', 'warning');
                                return;
                            }

                            this.returnableSearchQuery = '';
                            this.returnableFilterOnlyReturnable = true;
                            this.returnableFilterDays = '';
                            this.returnableFilterCurrency = '';
                            this.returnableInvoicesOpen = true;

                            // Seed immediately from cached statement/bootstrap entries for instant offline display
                            var localMap = {};
                            var seenCurrencies = {};
                            var addCandidate = function (inv) {
                                if (!inv || !inv.id || (window.JawasOffline && window.JawasOffline.isOfflineId(inv.id))) {
                                    return;
                                }
                                var cCode = String(inv.account_currency_code || inv.currency_code || '').toUpperCase();
                                if (cCode) {
                                    seenCurrencies[cCode] = true;
                                }
                                localMap[Number(inv.id)] = inv;
                            };
                            this.serverEntries.forEach(function (e) {
                                if (e && e.entry_type === 'invoice' && e.invoice) {
                                    addCandidate(e.invoice);
                                }
                            });
                            if (this.liveCustomer && Array.isArray(this.liveCustomer.recent_ledger_entries)) {
                                this.liveCustomer.recent_ledger_entries.forEach(function (e) {
                                    if (e && e.entry_type === 'invoice' && e.invoice) {
                                        addCandidate(e.invoice);
                                    }
                                });
                            }
                            this.customerAccounts.forEach(function (acc) {
                                var ac = String((acc && acc.currency_code) || '').toUpperCase();
                                if (ac) {
                                    seenCurrencies[ac] = true;
                                }
                            });

                            this.returnableCurrenciesSeen = seenCurrencies;
                            var seeded = Object.keys(localMap).map(function (k) { return localMap[k]; }).sort(function (a, b) {
                                return Number(b.id) - Number(a.id);
                            });
                            this.returnableInvoices = seeded;
                            this.returnableMeta = {
                                current_page: 1,
                                last_page: 1,
                                per_page: 25,
                                total: seeded.length,
                                has_more: false
                            };

                            if (this.$store.ui.isOnline && window.JawasApi && typeof window.JawasApi.getCustomerReturnableInvoices === 'function') {
                                this.fetchReturnableInvoices(1, false);
                            }
                        },

                        fetchReturnableInvoices: function (page, append) {
                            var self = this;
                            var serverId = this.resolvedServerCustomerId;
                            if (!serverId || !this.$store.ui.isOnline || !window.JawasApi || typeof window.JawasApi.getCustomerReturnableInvoices !== 'function') {
                                return Promise.resolve();
                            }

                            var targetPage = Math.max(1, Number(page) || 1);
                            var seq = ++this.returnableRequestSeq;

                            if (append) {
                                this.loadingMoreReturnableInvoices = true;
                            } else {
                                this.loadingReturnableInvoices = true;
                            }

                            var params = {
                                page: targetPage,
                                per_page: 25,
                                only_returnable: this.returnableFilterOnlyReturnable ? 1 : 0
                            };
                            var qClean = String(this.returnableSearchQuery || '').trim();
                            if (qClean !== '') {
                                params.q = qClean;
                            }
                            if (this.returnableFilterCurrency !== '') {
                                params.currency = this.returnableFilterCurrency;
                            }
                            if (this.returnableFilterDays !== '') {
                                params.days = Number(this.returnableFilterDays);
                            }

                            return window.JawasApi.getCustomerReturnableInvoices(serverId, params).then(function (res) {
                                if (seq !== self.returnableRequestSeq) {
                                    return;
                                }
                                self.loadingReturnableInvoices = false;
                                self.loadingMoreReturnableInvoices = false;

                                if (!res || !res.ok || !Array.isArray(res.data)) {
                                    return;
                                }

                                var seen = Object.assign({}, self.returnableCurrenciesSeen);
                                res.data.forEach(function (inv) {
                                    var cCode = String((inv && (inv.account_currency_code || inv.currency_code)) || '').toUpperCase();
                                    if (cCode) {
                                        seen[cCode] = true;
                                    }
                                });
                                self.returnableCurrenciesSeen = seen;

                                if (append) {
                                    var existingIds = {};
                                    var merged = self.returnableInvoices.slice();
                                    merged.forEach(function (inv) { existingIds[Number(inv.id)] = true; });
                                    res.data.forEach(function (inv) {
                                        if (!existingIds[Number(inv.id)]) {
                                            existingIds[Number(inv.id)] = true;
                                            merged.push(inv);
                                        }
                                    });
                                    self.returnableInvoices = merged;
                                } else {
                                    self.returnableInvoices = res.data;
                                }

                                if (res.meta) {
                                    self.returnableMeta = {
                                        current_page: Number(res.meta.current_page) || targetPage,
                                        last_page: Number(res.meta.last_page) || 1,
                                        per_page: Number(res.meta.per_page) || 25,
                                        total: Number(res.meta.total) || self.returnableInvoices.length,
                                        has_more: Boolean(res.meta.has_more)
                                    };
                                } else {
                                    self.returnableMeta = {
                                        current_page: 1,
                                        last_page: 1,
                                        per_page: 25,
                                        total: self.returnableInvoices.length,
                                        has_more: false
                                    };
                                }
                            });
                        },

                        loadMoreReturnableInvoices: function () {
                            if (this.loadingMoreReturnableInvoices || !this.returnableMeta.has_more || !this.$store.ui.isOnline) {
                                return;
                            }
                            this.fetchReturnableInvoices((Number(this.returnableMeta.current_page) || 1) + 1, true);
                        },

                        onReturnableSearchInput: function () {
                            var self = this;
                            if (this.returnableSearchTimer) {
                                clearTimeout(this.returnableSearchTimer);
                            }
                            if (!this.$store.ui.isOnline) {
                                return;
                            }
                            this.returnableSearchTimer = setTimeout(function () {
                                self.fetchReturnableInvoices(1, false);
                            }, 350);
                        },

                        clearReturnableSearch: function () {
                            if (this.returnableSearchTimer) {
                                clearTimeout(this.returnableSearchTimer);
                            }
                            this.returnableSearchQuery = '';
                            if (this.$store.ui.isOnline) {
                                this.fetchReturnableInvoices(1, false);
                            }
                        },

                        toggleReturnableOnly: function () {
                            this.returnableFilterOnlyReturnable = !this.returnableFilterOnlyReturnable;
                            if (this.$store.ui.isOnline) {
                                this.fetchReturnableInvoices(1, false);
                            }
                        },

                        setReturnableDays: function (days) {
                            this.returnableFilterDays = String(days || '');
                            if (this.$store.ui.isOnline) {
                                this.fetchReturnableInvoices(1, false);
                            }
                        },

                        setReturnableCurrency: function (code) {
                            this.returnableFilterCurrency = String(code || '').toUpperCase();
                            if (this.$store.ui.isOnline) {
                                this.fetchReturnableInvoices(1, false);
                            }
                        },

                        resetReturnableFilters: function () {
                            if (this.returnableSearchTimer) {
                                clearTimeout(this.returnableSearchTimer);
                            }
                            this.returnableSearchQuery = '';
                            this.returnableFilterOnlyReturnable = false;
                            this.returnableFilterDays = '';
                            this.returnableFilterCurrency = '';
                            if (this.$store.ui.isOnline) {
                                this.fetchReturnableInvoices(1, false);
                            }
                        },

                        get returnableCurrencyOptions() {
                            var order = { SAR: 0, YER: 1, USD: 2 };
                            var map = this.returnableCurrenciesSeen || {};
                            return Object.keys(map).filter(Boolean).sort(function (a, b) {
                                var ia = order.hasOwnProperty(a) ? order[a] : 99;
                                var ib = order.hasOwnProperty(b) ? order[b] : 99;
                                return ia !== ib ? ia - ib : a.localeCompare(b);
                            });
                        },

                        get hasActiveReturnableFilters() {
                            return Boolean(
                                String(this.returnableSearchQuery || '').trim() !== '' ||
                                this.returnableFilterDays !== '' ||
                                this.returnableFilterCurrency !== '' ||
                                this.returnableFilterOnlyReturnable
                            );
                        },

                        get filteredReturnableInvoices() {
                            var self = this;
                            var q = String(this.returnableSearchQuery || '').trim().toLowerCase();
                            var qNum = q !== '' ? Number(q.replace(/[, ]/g, '')) : NaN;
                            var hasNumericQ = q !== '' && !Number.isNaN(qNum);
                            var daysNum = this.returnableFilterDays !== '' ? Number(this.returnableFilterDays) : 0;
                            var cutoffMs = daysNum > 0 ? (Date.now() - (daysNum * 86400000)) : 0;
                            var currFilter = String(this.returnableFilterCurrency || '').toUpperCase();

                            return (this.returnableInvoices || []).filter(function (inv) {
                                if (!inv) {
                                    return false;
                                }
                                if (self.returnableFilterOnlyReturnable && self.$store.ui.isInvoiceFullyReturned(inv)) {
                                    return false;
                                }
                                if (currFilter !== '') {
                                    var invCurr = String(inv.account_currency_code || inv.currency_code || 'SAR').toUpperCase();
                                    if (invCurr !== currFilter) {
                                        return false;
                                    }
                                }
                                if (cutoffMs > 0) {
                                    var rawDate = inv.device_created_at || inv.created_at;
                                    var parsedMs = rawDate ? Date.parse(rawDate) : NaN;
                                    if (!Number.isNaN(parsedMs) && parsedMs < cutoffMs) {
                                        return false;
                                    }
                                }
                                if (q !== '') {
                                    var invNum = String(inv.invoice_number || '').toLowerCase();
                                    var refNum = String(inv.resolved_reference_number || '').toLowerCase();
                                    var uuid = String(inv.client_uuid || '').toLowerCase();
                                    var matchesHeader = invNum.indexOf(q) !== -1 || refNum.indexOf(q) !== -1 || uuid.indexOf(q) !== -1;
                                    var matchesAmount = false;
                                    if (hasNumericQ) {
                                        var totOrig = Number(inv.grand_total_original != null ? inv.grand_total_original : inv.grand_total_base);
                                        var totBase = Number(inv.grand_total_base != null ? inv.grand_total_base : totOrig);
                                        matchesAmount = Math.abs(totOrig - qNum) < 0.01 || Math.abs(totBase - qNum) < 0.01;
                                    }
                                    var matchesItem = Array.isArray(inv.items) && inv.items.some(function (it) {
                                        return String((it && (it.product_name || it.name)) || '').toLowerCase().indexOf(q) !== -1;
                                    });
                                    if (!matchesHeader && !matchesAmount && !matchesItem) {
                                        return false;
                                    }
                                }
                                return true;
                            });
                        },

                        get returnableResultSummaryText() {
                            var shown = this.filteredReturnableInvoices.length;
                            if (shown === 0) {
                                return 'لا توجد فواتير مطابقة';
                            }
                            if (this.$store.ui.isOnline && this.returnableMeta && Number(this.returnableMeta.total) > 0) {
                                return 'عرض ' + shown + ' من ' + Number(this.returnableMeta.total) + ' فاتورة';
                            }
                            return 'عرض ' + shown + ' فاتورة';
                        },

                        formatInvoiceProductPreview: function (inv) {
                            if (!inv || !Array.isArray(inv.items) || inv.items.length === 0) {
                                return { tokens: [], extraCount: 0 };
                            }
                            var q = String(this.returnableSearchQuery || '').trim().toLowerCase();
                            var seen = {};
                            var names = [];
                            inv.items.forEach(function (it) {
                                var name = String((it && (it.product_name || it.name)) || '').trim();
                                if (!name || seen[name]) {
                                    return;
                                }
                                seen[name] = true;
                                names.push({
                                    name: name,
                                    matched: q !== '' && name.toLowerCase().indexOf(q) !== -1
                                });
                            });
                            if (q !== '') {
                                names.sort(function (a, b) {
                                    return (b.matched ? 1 : 0) - (a.matched ? 1 : 0);
                                });
                            }
                            var maxShow = 3;
                            return {
                                tokens: names.slice(0, maxShow),
                                extraCount: Math.max(0, names.length - maxShow)
                            };
                        },

                        selectReturnableInvoiceForReturn: function (inv) {
                            this.returnableInvoicesOpen = false;
                            this.$store.ui.openSalesReturnModal(inv, {
                                id: this.resolvedServerCustomerId,
                                name: this.customerName
                            });
                        },

                        openEditModal: function () {
                            var src = (this.apiStatement && this.apiStatement.customer) || this.liveCustomer || this.fallbackStore || {};
                            var phLocal = src.phone_local || this.$store.ui.localPhone(src) || '';
                            var regId = src.region_id ? String(src.region_id) : '';
                            if (!regId && this.$store.ui.regions.length > 0) {
                                var regMatch = this.$store.ui.regions.find(function (r) {
                                    return r.name === (src.region || '');
                                });
                                regId = regMatch ? String(regMatch.id) : String(this.$store.ui.regions[0].id);
                            }
                            this.editForm.name = src.name || '';
                            this.editForm.phone_local = phLocal;
                            this.editForm.region_id = regId;
                            this.editForm.address = src.address || '';
                            this.editForm.errorMessage = '';
                            this.editForm.submitting = false;
                            this.editModalOpen = true;
                        },

                        onEditPhoneInput: function (event) {
                            var rawVal = event && event.target ? event.target.value : this.editForm.phone_local;
                            var sanitized = window.JawasApi
                                ? window.JawasApi.sanitizeLocalPhoneInput(rawVal)
                                : String(rawVal || '').replace(/[^0-9]/g, '').slice(0, 9);
                            this.editForm.phone_local = sanitized;
                            if (event && event.target && event.target.value !== sanitized) {
                                event.target.value = sanitized;
                            }
                        },

                        submitEditCustomer: function () {
                            var self = this;
                            this.editForm.errorMessage = '';

                            var cleanName = String(this.editForm.name || '').trim();
                            if (cleanName.length < 2) {
                                this.editForm.errorMessage = 'اسم البقالة / العميل مطلوب (حرفان على الأقل).';
                                return;
                            }

                            var cleanLocalPhone = window.JawasApi
                                ? window.JawasApi.sanitizeLocalPhoneInput(this.editForm.phone_local)
                                : String(this.editForm.phone_local || '').replace(/[^0-9]/g, '');
                            this.editForm.phone_local = cleanLocalPhone;

                            if (cleanLocalPhone !== '' && cleanLocalPhone.length !== 9) {
                                this.editForm.errorMessage = 'رقم الهاتف يجب أن يتكون من 9 أرقام صحيحة.';
                                return;
                            }

                            if (!this.editForm.region_id) {
                                this.editForm.errorMessage = 'يرجى اختيار المنطقة / خط السير.';
                                return;
                            }

                            var cleanAddress = String(this.editForm.address || '').trim() || null;
                            var normalizedPhone = cleanLocalPhone !== '' ? ('967' + cleanLocalPhone) : null;
                            var deviceCreatedAt = window.JawasApi.nowTimestamp();
                            var regionIdNum = Number(this.editForm.region_id);

                            var srcCustomer = this.liveCustomer || (this.apiStatement && this.apiStatement.customer) || this.fallbackStore || {};
                            var serverId = this.resolvedServerCustomerId;
                            var clientUuid = srcCustomer.client_uuid ||
                                (window.JawasOffline && window.JawasOffline.extractClientUuid(this.requestedCustomerKey)) ||
                                null;

                            var apiPayload = {
                                name: cleanName,
                                phone: normalizedPhone,
                                region_id: regionIdNum,
                                address: cleanAddress,
                                device_created_at: deviceCreatedAt
                            };

                            var applyLocalEdit = function (updatedData) {
                                if (self.apiStatement && self.apiStatement.customer) {
                                    self.apiStatement.customer = Object.assign({}, self.apiStatement.customer, {
                                        name: updatedData.name,
                                        phone: updatedData.phone,
                                        phone_local: updatedData.phone_local || '',
                                        region_id: updatedData.region_id,
                                        region: self.$store.ui.regionNameById(updatedData.region_id),
                                        address: updatedData.address
                                    });
                                } else if (self.fallbackStore) {
                                    self.fallbackStore.name = updatedData.name;
                                    self.fallbackStore.phone = updatedData.phone;
                                    self.fallbackStore.phone_local = updatedData.phone_local || '';
                                    self.fallbackStore.region_id = updatedData.region_id;
                                    self.fallbackStore.region = self.$store.ui.regionNameById(updatedData.region_id);
                                    self.fallbackStore.address = updatedData.address;
                                }

                                self.$store.ui.syncCustomerRecord({
                                    id: serverId || srcCustomer.id,
                                    client_uuid: clientUuid,
                                    name: updatedData.name,
                                    phone: updatedData.phone,
                                    phone_local: updatedData.phone_local || null,
                                    region_id: updatedData.region_id,
                                    address: updatedData.address
                                });
                            };

                            var queueUpdateOffline = function () {
                                var updateUuid = window.JawasApi.generateUuid();
                                var syncPayload = {
                                    update_uuid: updateUuid,
                                    name: cleanName,
                                    phone: normalizedPhone,
                                    region_id: regionIdNum,
                                    address: cleanAddress,
                                    device_created_at: deviceCreatedAt
                                };
                                if (serverId && !window.JawasOffline.isOfflineId(serverId)) {
                                    syncPayload.customer_id = serverId;
                                }
                                if (clientUuid) {
                                    syncPayload.customer_client_uuid = clientUuid;
                                }

                                var p = window.JawasOffline
                                    ? window.JawasOffline.enqueue('customer_update', updateUuid, syncPayload, {
                                        title: 'تعديل: ' + cleanName,
                                        phone_local: cleanLocalPhone,
                                        customer_id: serverId,
                                        customer_client_uuid: clientUuid
                                    })
                                    : Promise.resolve();

                                return p.then(function () {
                                    applyLocalEdit({
                                        name: cleanName,
                                        phone: normalizedPhone,
                                        phone_local: cleanLocalPhone || null,
                                        region_id: regionIdNum,
                                        address: cleanAddress
                                    });
                                    self.editForm.submitting = false;
                                    self.editModalOpen = false;
                                    self.$store.ui.reloadOutbox();
                                    self.$store.ui.notify('تم حفظ التعديل محلياً — ستتم المزامنة تلقائياً عند عودة الإنترنت', 'warning');
                                });
                            };

                            this.editForm.submitting = true;

                            if (!this.$store.ui.isOnline || this.isOfflineOnlyCustomer || !serverId) {
                                queueUpdateOffline();
                                return;
                            }

                            window.JawasApi.updateCustomer(serverId, apiPayload).then(function (res) {
                                if (!res.ok && res.isNetworkError) {
                                    queueUpdateOffline();
                                    return;
                                }

                                self.editForm.submitting = false;

                                if (!res.ok) {
                                    self.editForm.errorMessage = res.message || 'تعذر تحديث بيانات البقالة.';
                                    return;
                                }

                                applyLocalEdit(res.data);
                                self.editModalOpen = false;
                                self.$store.ui.notify(res.message || 'تم تحديث بيانات البقالة بنجاح ✓', 'success');
                            });
                        },

                        shareWhatsApp: function () {
                            var phone = String(this.customerWhatsappPhone || '').replace(/[^0-9]/g, '');
                            var curr = this.currentAccountCurrencyCode;
                            var msg =
                                'كشف حساب (' + curr + ') — شركة جواس\n' +
                                'العميل: ' + this.customerName + '\n' +
                                'الرصيد الحالي: ' + window.JawasBalance.text(this.balance, curr);
                            window.open('https://wa.me/' + phone + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
                        },

                        openStatementShareDocument: function () {
                            var self = this;
                            var serverId = this.resolvedServerCustomerId;
                            var accounts = (this.customerAccounts || []).map(function (a) {
                                return {
                                    id: a.id || null,
                                    currency_code: String(a.currency_code || 'SAR').toUpperCase(),
                                    current_balance: Number(a.current_balance) || 0
                                };
                            });
                            if (accounts.length === 0) {
                                accounts.push({
                                    id: null,
                                    currency_code: this.currentAccountCurrencyCode || 'SAR',
                                    current_balance: Number(this.balance) || 0
                                });
                            }

                            var seen = {};
                            var combined = [];
                            var pushEntry = function (entry) {
                                if (!entry) { return; }
                                var key = entry.id != null
                                    ? ('id_' + String(entry.id))
                                    : ((entry.client_uuid || '') + '_' + (entry.entry_type || '') + '_' + (entry.reference_number || ''));
                                if (seen[key]) { return; }
                                seen[key] = true;
                                combined.push(entry);
                            };

                            (this.allPendingCustomerEntries || []).forEach(pushEntry);
                            (this.serverEntries || []).forEach(pushEntry);

                            if (serverId && window.JawasApi && typeof window.JawasApi.getCachedCustomerStatement === 'function') {
                                accounts.forEach(function (acc) {
                                    var cached = window.JawasApi.getCachedCustomerStatement(serverId, acc.id || acc.currency_code);
                                    if (cached && Array.isArray(cached.entries)) {
                                        cached.entries.forEach(pushEntry);
                                    }
                                });
                                var cachedDefault = window.JawasApi.getCachedCustomerStatement(serverId);
                                if (cachedDefault && Array.isArray(cachedDefault.entries)) {
                                    cachedDefault.entries.forEach(pushEntry);
                                }
                            }

                            if (this.liveCustomer && Array.isArray(this.liveCustomer.recent_ledger_entries)) {
                                this.liveCustomer.recent_ledger_entries.forEach(pushEntry);
                            }

                            var locParts = [];
                            if (this.customerRegionLabel) { locParts.push(this.customerRegionLabel); }
                            if (this.customerAddress) { locParts.push(this.customerAddress); }
                            if (this.customerPhoneLocal) { locParts.push(this.customerPhoneLocal); }

                            this.$store.ui.openStatementShareModal({
                                customer_id: serverId || null,
                                customer_name: this.customerName,
                                customer_meta: locParts.join(' • '),
                                customer_whatsapp_phone: this.customerWhatsappPhone,
                                accounts: accounts,
                                entries: combined
                            });
                        },

                        formatDateLabel: formatReceiptDateTime,
                        formatMoney: formatMoney,
                        formatExchangeRate: formatExchangeRate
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
                                var fpCurr = String(fp.currency_code || 'SAR').trim().toUpperCase();
                                var fpUpc = Math.max(1, Number(fp.units_per_carton) || 12);
                                var fpIsCartonOnly = Boolean(fp.is_carton_only) || fpUpc === 1;
                                return {
                                    id: fp.id,
                                    sku: fp.sku || ('SKU-' + fp.id),
                                    name: fp.name,
                                    norm_search: normalizeArabicText((fp.name || '') + ' ' + (fp.sku || '')),
                                    category_id: String(fp.category || 'الكل'),
                                    category_name: fp.category || 'الكل',
                                    currency_code: fpCurr,
                                    currency_symbol: window.currencySymbol(fpCurr),
                                    available_base_units: availBase,
                                    units_per_carton: fpUpc,
                                    is_carton_only: fpIsCartonOnly,
                                    stock_badge: fp.stock_badge || 'متوفر',
                                    large_unit_name: fp.major_unit_name || fp.large_unit_name || 'كرتون',
                                    small_unit_name: fp.small_unit_name || 'باكت',
                                    carton_price: Number(fp.carton_price) || 0,
                                    small_unit_price: Number(fp.small_unit_price != null ? fp.small_unit_price : fp.packet_price) || 0,
                                    has_clearance: Boolean(fp.has_clearance),
                                    clearance_price: Number(fp.clearance_price) || 0,
                                    clearance_unit_price: Number(fp.clearance_unit_price) || 0,
                                    clearance_allows_small_units: Boolean(fp.clearance_allows_small_units) && !fpIsCartonOnly,
                                    clearance_remaining_base_units: fp.clearance_remaining_base_units != null ? Number(fp.clearance_remaining_base_units) : null,
                                    clearance_max_base_units: fp.clearance_max_base_units != null ? Number(fp.clearance_max_base_units) : null,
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
                            var largeName = p.major_unit_name || p.large_unit_name || 'كرتون';
                            var smallName = p.small_unit_name || 'باكت';

                            var isCartonOnly = Boolean(p.is_carton_only) || upc === 1;
                            var activeDiscounts = Array.isArray(p.clearance_discounts)
                                ? p.clearance_discounts.filter(function (d) {
                                    return d && (d.remaining_base_units === undefined || Number(d.remaining_base_units) > 0);
                                })
                                : [];
                            var discount = activeDiscounts.length > 0 ? activeDiscounts[0] : null;
                            var effectiveCartonPriceRaw = Number(p.effective_clearance_carton_price) || 0;
                            var effectiveUnitPriceRaw = Number(p.effective_clearance_unit_price) || 0;
                            var hasEffectiveClearance = Boolean(p.effective_is_clearance_active) && (effectiveCartonPriceRaw > 0 || effectiveUnitPriceRaw > 0);
                            var clearancePriceVal = hasEffectiveClearance
                                ? effectiveCartonPriceRaw
                                : (discount ? (Number(discount.clearance_carton_price) || 0) : 0);
                            var clearanceScope = hasEffectiveClearance ? (p.clearance_scope || 'global') : (discount ? 'global' : null);

                            var clearanceAllowsSmallUnits = hasEffectiveClearance
                                ? (p.clearance_allows_small_units !== undefined
                                    ? (Boolean(p.clearance_allows_small_units) && !isCartonOnly)
                                    : (clearanceScope === 'distributor' && !isCartonOnly && (p.effective_clearance_unit_price !== undefined || p.clearance_remaining_base_units !== undefined)))
                                : false;

                            var clearanceUnitPriceVal = 0;
                            if (hasEffectiveClearance && !isCartonOnly && clearanceAllowsSmallUnits) {
                                if (effectiveUnitPriceRaw > 0) {
                                    clearanceUnitPriceVal = effectiveUnitPriceRaw;
                                } else if (clearancePriceVal > 0) {
                                    clearanceUnitPriceVal = Math.round((clearancePriceVal / upc) * 100) / 100;
                                }
                            }

                            var clearanceRemBaseRaw = hasEffectiveClearance
                                ? (p.clearance_remaining_base_units !== undefined && p.clearance_remaining_base_units !== null
                                    ? Number(p.clearance_remaining_base_units)
                                    : (p.clearance_remaining_cartons !== undefined && p.clearance_remaining_cartons !== null
                                        ? Number(p.clearance_remaining_cartons) * upc
                                        : null))
                                : (discount && discount.remaining_base_units !== undefined && discount.remaining_base_units !== null
                                    ? Number(discount.remaining_base_units)
                                    : null);
                            var clearanceRemBase = (clearanceRemBaseRaw !== null && Number.isFinite(clearanceRemBaseRaw))
                                ? Math.max(0, Math.floor(clearanceRemBaseRaw))
                                : null;

                            var clearanceMaxBaseRaw = hasEffectiveClearance
                                ? (p.clearance_max_base_units !== undefined && p.clearance_max_base_units !== null
                                    ? Number(p.clearance_max_base_units)
                                    : (p.clearance_max_cartons !== undefined && p.clearance_max_cartons !== null
                                        ? Number(p.clearance_max_cartons) * upc
                                        : null))
                                : (discount && discount.max_base_units !== undefined && discount.max_base_units !== null
                                    ? Number(discount.max_base_units)
                                    : null);
                            var clearanceMaxBase = (clearanceMaxBaseRaw !== null && Number.isFinite(clearanceMaxBaseRaw))
                                ? Math.max(0, Math.floor(clearanceMaxBaseRaw))
                                : null;

                            var clearanceRemCartons = hasEffectiveClearance
                                ? (p.clearance_remaining_cartons !== undefined && p.clearance_remaining_cartons !== null
                                    ? Number(p.clearance_remaining_cartons)
                                    : (clearanceRemBase !== null ? Math.floor(clearanceRemBase / upc) : null))
                                : (discount && discount.remaining_base_units != null
                                    ? Math.floor(Number(discount.remaining_base_units) / upc)
                                    : null);

                            var clearanceMaxCartons = hasEffectiveClearance && p.clearance_max_cartons != null
                                ? Number(p.clearance_max_cartons)
                                : (clearanceMaxBase !== null ? Math.floor(clearanceMaxBase / upc) : null);

                            var hasValidClearancePrice = clearancePriceVal > 0 || (clearanceAllowsSmallUnits && clearanceUnitPriceVal > 0);
                            var hasClearance = (hasEffectiveClearance || Boolean(discount)) && hasValidClearancePrice && (
                                clearanceAllowsSmallUnits
                                    ? (clearanceRemBase === null || clearanceRemBase > 0)
                                    : (clearanceRemCartons === null || clearanceRemCartons > 0)
                            );

                            var prev = prevMap[p.id] || null;
                            var prevCartons = prev ? prev.cartons_qty : 0;
                            var prevSmalls = prev ? prev.small_units_qty : 0;
                            var prevTotalBase = (prevCartons * upc) + (isCartonOnly ? 0 : prevSmalls);
                            var prevCanKeepClearance = clearanceAllowsSmallUnits
                                ? (prevTotalBase > 0 && (clearanceRemBase === null || prevTotalBase <= clearanceRemBase))
                                : (prevCartons > 0 && (clearanceRemCartons === null || prevCartons <= clearanceRemCartons));

                            var prodCurr = String(p.currency_code || 'SAR').trim().toUpperCase();
                            var prodSym = window.currencySymbol(prodCurr);

                            var clearanceLabel = '';
                            if (hasClearance) {
                                var clrPriceParts = [];
                                var isPacketOnlyRemaining = clearanceAllowsSmallUnits && clearanceRemBase !== null && clearanceRemBase > 0 && clearanceRemBase < upc;
                                if (isPacketOnlyRemaining && clearanceUnitPriceVal > 0) {
                                    clrPriceParts.push(formatMoney(clearanceUnitPriceVal) + ' ' + prodSym + ' / ' + smallName);
                                } else {
                                    if (clearancePriceVal > 0) {
                                        clrPriceParts.push(formatMoney(clearancePriceVal) + ' ' + prodSym + '/' + largeName);
                                    }
                                    if (clearanceAllowsSmallUnits && clearanceUnitPriceVal > 0) {
                                        clrPriceParts.push(formatMoney(clearanceUnitPriceVal) + ' ' + prodSym + '/' + smallName);
                                    }
                                }
                                var clrRemText = clearanceRemBase !== null
                                    ? formatStockArabic(clearanceRemBase, upc, largeName, smallName)
                                    : (clearanceRemCartons !== null ? (clearanceRemCartons + ' ' + largeName) : '');
                                clearanceLabel = 'تطبيق سعر التصفية (' + clrPriceParts.join(' • ') + (clrRemText ? (' • متبقي ' + clrRemText) : '') + ')';
                            }

                            return {
                                id: p.id,
                                sku: p.sku || '',
                                name: p.name,
                                norm_search: normalizeArabicText((p.name || '') + ' ' + (p.sku || '')),
                                category_id: String(p.category_id || ''),
                                category_name: cat ? cat.name : 'أصناف عامة',
                                currency_code: prodCurr,
                                currency_symbol: prodSym,
                                available_base_units: availBase,
                                units_per_carton: upc,
                                is_carton_only: isCartonOnly,
                                stock_badge: availBase > 0
                                    ? (stock && stock.formatted ? stock.formatted : formatStockArabic(availBase, upc, largeName, smallName))
                                    : 'نفد (0)',
                                major_unit_name: largeName,
                                large_unit_name: largeName,
                                small_unit_name: smallName,
                                carton_price: Number(p.carton_price) || 0,
                                small_unit_price: Number(p.small_unit_price) || 0,
                                has_clearance: hasClearance,
                                clearance_price: clearancePriceVal,
                                clearance_unit_price: clearanceUnitPriceVal,
                                clearance_allows_small_units: clearanceAllowsSmallUnits,
                                clearance_scope: clearanceScope,
                                clearance_remaining_cartons: clearanceRemCartons,
                                clearance_max_cartons: clearanceMaxCartons,
                                clearance_reason: hasEffectiveClearance ? (p.clearance_reason || '') : '',
                                clearance_remaining_base_units: clearanceRemBase,
                                clearance_max_base_units: clearanceMaxBase,
                                clearance_label: clearanceLabel,
                                is_top_seller: Boolean(topSet[Number(p.id)]),
                                cartons_qty: prevCartons,
                                small_units_qty: prevSmalls,
                                use_clearance: Boolean(hasClearance && prev && prev.use_clearance && prevCanKeepClearance)
                            };
                        });
                    }

                    var snap = window.JawasApi ? window.JawasApi.getBootstrap() : null;
                    var queryStoreParam = '';
                    try {
                        var sp = new URLSearchParams(window.location.search);
                        queryStoreParam = sp.get('store') || '';
                    } catch (err) {}

                    return {
                        fallbackStores: config.stores || [],
                        selectedStoreId: String(queryStoreParam || config.activeStoreId || 1),
                        checkoutUuid: window.JawasApi ? window.JawasApi.generateUuid() : '',
                        submitting: false,
                        inVanOnly: true,
                        quickTab: 'all',
                        activeCategoryId: 'all',
                        searchQuery: '',
                        visibleLimit: 20,
                        expandedProductId: null,
                        splitDrawerExpanded: false,
                        categoryPills: buildPosCategories(snap ? snap.categories : [], config.categories),
                        products: buildPosProducts(
                            snap ? snap.products : [],
                            snap ? snap.van_stocks : [],
                            snap ? snap.categories : [],
                            config.products,
                            null
                        ),
                        groupPayments: {},

                        init: function () {
                            var self = this;

                            this.ensureValidSelectedStore();
                            this.syncAllGroupPayments();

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
                                    self.syncAllGroupPayments();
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
                            var source = Array.isArray(live) && live.length > 0 ? live : this.fallbackStores;
                            return window.sortCustomersArabic(source);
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
                            var region = store.region || this.$store.ui.regionNameById(store.region_id);
                            var locParts = [];
                            if (region && region !== 'غير محدد') {
                                locParts.push(region);
                            }
                            if (store.address && String(store.address).trim() !== '') {
                                locParts.push(String(store.address).trim());
                            }
                            var locSuffix = locParts.length > 0 ? (' — ' + locParts.join(' / ')) : '';
                            var localPh = this.$store.ui.localPhone(store);
                            var suffix = localPh ? (' (' + localPh + ')') : '';
                            var syncTag = store.pending_sync ? ' [بانتظار المزامنة]' : '';
                            return store.name + locSuffix + suffix + syncTag;
                        },

                        get selectedStoreCurrencyBadges() {
                            return this.$store.ui.customerCurrencyBadges(this.selectedStore);
                        },

                        ensureCustomerCanAddProduct: function (product) {
                            if (!product) {
                                return false;
                            }
                            var st = this.selectedStore;
                            var prodCurr = String(product.currency_code || 'SAR').toUpperCase();
                            if (st && !this.$store.ui.customerHasActiveAccount(st, prodCurr)) {
                                this.$store.ui.notify(
                                    'هذه البقالة لا تملك حساب بعملة ' + prodCurr + ' — يرجى فتح الحساب من الإدارة أولاً.',
                                    'warning'
                                );
                                return false;
                            }
                            return true;
                        },

                        ensureGroupPaymentSlot: function (groupCode) {
                            var code = String(groupCode || 'SAR').toUpperCase();
                            if (!this.groupPayments[code]) {
                                this.groupPayments[code] = {
                                    payment_mode: 'cash',
                                    paid_currency_code: code,
                                    paid_amount: 0,
                                    is_full_settlement: false
                                };
                            }
                            return this.groupPayments[code];
                        },

                        computeFullAmountInPaidCurrency: function (groupTotal, groupCode, paidCurr) {
                            var total = Math.max(0, Number(groupTotal) || 0);
                            if (total <= 0) {
                                return { amount: 0, isFullSettlement: false };
                            }
                            var gCode = String(groupCode || 'SAR').toUpperCase();
                            var pCode = String(paidCurr || gCode).toUpperCase();
                            if (gCode === pCode) {
                                return { amount: total, isFullSettlement: false };
                            }
                            if (pCode === 'YER' && gCode !== 'YER') {
                                var exactYer = Math.round(total * this.$store.ui.fxRate(gCode, 'YER') * 100) / 100;
                                return {
                                    amount: this.$store.ui.roundYerCashHalfDown(exactYer),
                                    isFullSettlement: true
                                };
                            }
                            var rate = this.$store.ui.fxRate(pCode, gCode);
                            var floored = Math.floor(((total / rate) + 0.000001) * 100) / 100;
                            return { amount: floored, isFullSettlement: false };
                        },

                        groupTotalForCurrency: function (groupCode) {
                            var code = String(groupCode || 'SAR').toUpperCase();
                            var self = this;
                            var sum = 0;
                            this.selectedProducts.forEach(function (p) {
                                if (String(p.currency_code || 'SAR').toUpperCase() === code) {
                                    sum = Math.round((sum + self.lineTotal(p)) * 100) / 100;
                                }
                            });
                            return sum;
                        },

                        syncGroupPaymentForCurrency: function (groupCode) {
                            var code = String(groupCode || 'SAR').toUpperCase();
                            var slot = this.ensureGroupPaymentSlot(code);
                            var total = this.groupTotalForCurrency(code);
                            if (slot.payment_mode === 'cash') {
                                var fullSpec = this.computeFullAmountInPaidCurrency(total, code, slot.paid_currency_code);
                                slot.paid_amount = fullSpec.amount;
                                slot.is_full_settlement = fullSpec.isFullSettlement;
                            } else if (slot.payment_mode === 'credit') {
                                slot.paid_amount = 0;
                                slot.is_full_settlement = false;
                            }
                        },

                        syncAllGroupPayments: function () {
                            var self = this;
                            var seen = {};
                            this.selectedProducts.forEach(function (p) {
                                var code = String(p.currency_code || 'SAR').toUpperCase();
                                if (!seen[code]) {
                                    seen[code] = true;
                                    self.syncGroupPaymentForCurrency(code);
                                }
                            });
                        },

                        setGroupPaymentMode: function (groupCode, mode) {
                            var code = String(groupCode || 'SAR').toUpperCase();
                            var slot = this.ensureGroupPaymentSlot(code);
                            slot.payment_mode = mode;
                            var total = this.groupTotalForCurrency(code);
                            if (mode === 'cash') {
                                var fullSpec = this.computeFullAmountInPaidCurrency(total, code, slot.paid_currency_code);
                                slot.paid_amount = fullSpec.amount;
                                slot.is_full_settlement = fullSpec.isFullSettlement;
                            } else if (mode === 'credit') {
                                slot.paid_amount = 0;
                                slot.is_full_settlement = false;
                            } else {
                                slot.is_full_settlement = false;
                            }
                        },

                        setGroupPaidCurrency: function (groupCode, paidCurrency) {
                            var code = String(groupCode || 'SAR').toUpperCase();
                            var paidCurr = String(paidCurrency || code).toUpperCase();
                            var slot = this.ensureGroupPaymentSlot(code);
                            slot.paid_currency_code = paidCurr;
                            if (slot.payment_mode === 'cash') {
                                var total = this.groupTotalForCurrency(code);
                                var fullSpec = this.computeFullAmountInPaidCurrency(total, code, paidCurr);
                                slot.paid_amount = fullSpec.amount;
                                slot.is_full_settlement = fullSpec.isFullSettlement;
                            } else {
                                slot.is_full_settlement = false;
                            }
                        },

                        onGroupPaidInput: function (groupCode, rawValue) {
                            var code = String(groupCode || 'SAR').toUpperCase();
                            var slot = this.ensureGroupPaymentSlot(code);
                            slot.paid_amount = rawValue;
                            var num = Math.max(0, Number(rawValue) || 0);
                            var total = this.groupTotalForCurrency(code);
                            if (num <= 0 && total > 0) {
                                slot.payment_mode = 'credit';
                                slot.is_full_settlement = false;
                                return;
                            }
                            if (slot.paid_currency_code === 'YER' && code !== 'YER') {
                                var fullSpec = this.computeFullAmountInPaidCurrency(total, code, 'YER');
                                if (fullSpec.amount > 0 && Math.abs(num - fullSpec.amount) <= 0.01) {
                                    slot.payment_mode = 'cash';
                                    slot.is_full_settlement = true;
                                    return;
                                }
                            }
                            var accEq = slot.paid_currency_code === code
                                ? num
                                : this.$store.ui.fxConvert(num, slot.paid_currency_code, code);
                            if (total > 0 && Math.abs(accEq - total) < 0.01) {
                                slot.payment_mode = 'cash';
                            } else {
                                slot.payment_mode = 'partial';
                            }
                            slot.is_full_settlement = false;
                        },

                        clearSearch: function () {
                            this.searchQuery = '';
                            this.visibleLimit = 20;
                        },

                        toggleInVanOnly: function () {
                            this.inVanOnly = !this.inVanOnly;
                            this.visibleLimit = 20;
                        },

                        selectQuickTab: function (tab) {
                            this.quickTab = tab;
                            if (tab !== 'all') {
                                this.activeCategoryId = 'all';
                            }
                            this.visibleLimit = 20;
                        },

                        selectCategory: function (catId) {
                            this.quickTab = 'all';
                            this.activeCategoryId = String(catId);
                            this.visibleLimit = 20;
                        },

                        loadMoreProducts: function () {
                            this.visibleLimit += 20;
                        },

                        toggleAccordion: function (productId) {
                            this.expandedProductId = this.expandedProductId === productId ? null : productId;
                        },

                        isCartonOnlyProduct: function (product) {
                            return Boolean(product && (product.is_carton_only || Number(product.units_per_carton) === 1));
                        },

                        cartonsQty: function (product) {
                            return Math.max(0, parseInt(product.cartons_qty, 10) || 0);
                        },

                        smallUnitsQty: function (product) {
                            if (this.isCartonOnlyProduct(product)) {
                                return 0;
                            }
                            return Math.max(0, parseInt(product.small_units_qty, 10) || 0);
                        },

                        isProductSelected: function (product) {
                            return (this.cartonsQty(product) + this.smallUnitsQty(product)) > 0;
                        },

                        requestedBaseUnits: function (product) {
                            return (this.cartonsQty(product) * (Number(product.units_per_carton) || 1)) + this.smallUnitsQty(product);
                        },

                        totalEnteredBaseUnits: function (product) {
                            return this.requestedBaseUnits(product);
                        },

                        formatClearanceRemainingText: function (product) {
                            if (!product) {
                                return '';
                            }
                            var upc = Math.max(1, Number(product.units_per_carton) || 1);
                            var lName = product.large_unit_name || 'كرتون';
                            var sName = product.small_unit_name || 'باكت';
                            if (product.clearance_remaining_base_units !== null && product.clearance_remaining_base_units !== undefined) {
                                return formatStockArabic(product.clearance_remaining_base_units, upc, lName, sName);
                            }
                            if (product.clearance_remaining_cartons !== null && product.clearance_remaining_cartons !== undefined) {
                                return product.clearance_remaining_cartons + ' ' + lName;
                            }
                            return '';
                        },

                        exceedsVanStock: function (product) {
                            return this.requestedBaseUnits(product) > (Number(product.available_base_units) || 0);
                        },

                        exceedsClearanceCap: function (product) {
                            if (!product || !product.has_clearance || !product.use_clearance) {
                                return false;
                            }
                            if (product.clearance_allows_small_units) {
                                if (product.clearance_remaining_base_units === null || product.clearance_remaining_base_units === undefined) {
                                    return false;
                                }
                                return this.totalEnteredBaseUnits(product) > Number(product.clearance_remaining_base_units);
                            }
                            if (product.clearance_remaining_cartons !== null && product.clearance_remaining_cartons !== undefined) {
                                return this.cartonsQty(product) > Number(product.clearance_remaining_cartons);
                            }
                            if (product.clearance_remaining_base_units !== null && product.clearance_remaining_base_units !== undefined) {
                                return this.totalEnteredBaseUnits(product) > Number(product.clearance_remaining_base_units);
                            }
                            return false;
                        },

                        canIncrementCarton: function (product) {
                            var upc = Math.max(1, Number(product.units_per_carton) || 1);
                            return (this.requestedBaseUnits(product) + upc) <= (Number(product.available_base_units) || 0);
                        },

                        canIncrementSmall: function (product) {
                            if (this.isCartonOnlyProduct(product)) {
                                return false;
                            }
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
                            if (product && product.has_clearance && product.use_clearance && this.cartonsQty(product) > 0 && Number(product.clearance_price) > 0) {
                                return Number(product.clearance_price) || 0;
                            }
                            return Number(product ? product.carton_price : 0) || 0;
                        },

                        effectiveSmallUnitPrice: function (product) {
                            if (
                                product &&
                                product.has_clearance &&
                                product.use_clearance &&
                                product.clearance_allows_small_units &&
                                !this.isCartonOnlyProduct(product) &&
                                this.smallUnitsQty(product) > 0 &&
                                Number(product.clearance_unit_price) > 0
                            ) {
                                return Number(product.clearance_unit_price) || 0;
                            }
                            return Number(product ? product.small_unit_price : 0) || 0;
                        },

                        lineStandardSubtotal: function (product) {
                            var cStd = this.cartonsQty(product) * (Number(product.carton_price) || 0);
                            var sStd = this.smallUnitsQty(product) * (Number(product.small_unit_price) || 0);
                            return Math.round((cStd + sStd) * 100) / 100;
                        },

                        lineDiscountAmount: function (product) {
                            if (!product || !product.has_clearance || !product.use_clearance || this.totalEnteredBaseUnits(product) <= 0) {
                                return 0;
                            }
                            var cartonSave = 0;
                            if (this.cartonsQty(product) > 0 && Number(product.clearance_price) > 0) {
                                var perCartonSave = Math.max(0, (Number(product.carton_price) || 0) - (Number(product.clearance_price) || 0));
                                cartonSave = this.cartonsQty(product) * perCartonSave;
                            }
                            var smallSave = 0;
                            if (
                                product.clearance_allows_small_units &&
                                !this.isCartonOnlyProduct(product) &&
                                this.smallUnitsQty(product) > 0 &&
                                Number(product.clearance_unit_price) > 0
                            ) {
                                var perSmallSave = Math.max(0, (Number(product.small_unit_price) || 0) - (Number(product.clearance_unit_price) || 0));
                                smallSave = this.smallUnitsQty(product) * perSmallSave;
                            }
                            return Math.round((cartonSave + smallSave) * 100) / 100;
                        },

                        lineTotal: function (product) {
                            var cTotal = this.cartonsQty(product) * this.effectiveCartonPrice(product);
                            var sTotal = this.smallUnitsQty(product) * this.effectiveSmallUnitPrice(product);
                            return Math.round((cTotal + sTotal) * 100) / 100;
                        },

                        incrementCarton: function (product) {
                            if (!this.ensureCustomerCanAddProduct(product)) {
                                return;
                            }
                            if (!this.canIncrementCarton(product)) {
                                this.$store.ui.notify('الكمية المطلوبة تتجاوز مخزون السيارة المتاح (' + product.stock_badge + ')', 'warning');
                                return;
                            }
                            product.cartons_qty = this.cartonsQty(product) + 1;
                            this.syncGroupPaymentForCurrency(product.currency_code);
                        },

                        decrementCarton: function (product) {
                            var next = Math.max(0, this.cartonsQty(product) - 1);
                            product.cartons_qty = next;
                            if (product.clearance_allows_small_units) {
                                if (this.totalEnteredBaseUnits(product) === 0) {
                                    product.use_clearance = false;
                                }
                            } else if (next === 0) {
                                product.use_clearance = false;
                            }
                            this.syncGroupPaymentForCurrency(product.currency_code);
                        },

                        onCartonInput: function (product) {
                            var parsed = Math.max(0, parseInt(toWesternDigits(product.cartons_qty), 10) || 0);
                            if (parsed > 0 && !this.ensureCustomerCanAddProduct(product)) {
                                product.cartons_qty = 0;
                                if (!product.clearance_allows_small_units || this.totalEnteredBaseUnits(product) === 0) {
                                    product.use_clearance = false;
                                }
                                return;
                            }
                            product.cartons_qty = parsed;
                            if (product.clearance_allows_small_units) {
                                if (this.totalEnteredBaseUnits(product) === 0) {
                                    product.use_clearance = false;
                                }
                            } else if (parsed === 0) {
                                product.use_clearance = false;
                            }
                            this.syncGroupPaymentForCurrency(product.currency_code);
                        },

                        incrementSmall: function (product) {
                            if (this.isCartonOnlyProduct(product)) {
                                product.small_units_qty = 0;
                                return;
                            }
                            if (!this.ensureCustomerCanAddProduct(product)) {
                                return;
                            }
                            if (!this.canIncrementSmall(product)) {
                                this.$store.ui.notify('الكمية المطلوبة تتجاوز مخزون السيارة المتاح (' + product.stock_badge + ')', 'warning');
                                return;
                            }
                            product.small_units_qty = this.smallUnitsQty(product) + 1;
                            this.syncGroupPaymentForCurrency(product.currency_code);
                        },

                        decrementSmall: function (product) {
                            if (this.isCartonOnlyProduct(product)) {
                                product.small_units_qty = 0;
                                return;
                            }
                            product.small_units_qty = Math.max(0, this.smallUnitsQty(product) - 1);
                            if (this.totalEnteredBaseUnits(product) === 0) {
                                product.use_clearance = false;
                            }
                            this.syncGroupPaymentForCurrency(product.currency_code);
                        },

                        onSmallInput: function (product) {
                            if (this.isCartonOnlyProduct(product)) {
                                product.small_units_qty = 0;
                                this.syncGroupPaymentForCurrency(product.currency_code);
                                return;
                            }
                            var parsed = Math.max(0, parseInt(toWesternDigits(product.small_units_qty), 10) || 0);
                            if (parsed > 0 && !this.ensureCustomerCanAddProduct(product)) {
                                product.small_units_qty = 0;
                                if (this.totalEnteredBaseUnits(product) === 0) {
                                    product.use_clearance = false;
                                }
                                return;
                            }
                            product.small_units_qty = parsed;
                            if (this.totalEnteredBaseUnits(product) === 0) {
                                product.use_clearance = false;
                            }
                            this.syncGroupPaymentForCurrency(product.currency_code);
                        },

                        clearProductSelection: function (product) {
                            product.cartons_qty = 0;
                            product.small_units_qty = 0;
                            product.use_clearance = false;
                            this.syncGroupPaymentForCurrency(product.currency_code);
                        },

                        confirmResetCart: function () {
                            var self = this;
                            if (this.selectedItemsCount === 0 || this.submitting) {
                                return;
                            }
                            this.$store.ui.openConfirm({
                                title: 'إفراغ سلة فاتورة المبيعات',
                                message: 'سيتم تصفير جميع الكميات المختارة في الفاتورة الحالية.',
                                targetLabel: 'عدد الأصناف المختارة: ' + this.selectedItemsCount,
                                confirmText: 'إفراغ السلة',
                                variant: 'warning',
                                onConfirm: function () {
                                    self.resetCart();
                                    self.$store.ui.notify('تم إفراغ سلة الفاتورة.', 'info');
                                }
                            });
                        },

                        resetCart: function () {
                            this.products.forEach(function (p) {
                                p.cartons_qty = 0;
                                p.small_units_qty = 0;
                                p.use_clearance = false;
                            });
                            this.expandedProductId = null;
                            this.splitDrawerExpanded = false;
                            if (this.quickTab === 'cart') {
                                this.quickTab = 'all';
                            }
                            this.checkoutUuid = window.JawasApi.generateUuid();
                            this.groupPayments = {};
                        },

                        toggleClearance: function (product) {
                            if (!product.has_clearance) {
                                return;
                            }
                            var totalBase = this.totalEnteredBaseUnits(product);
                            var qty = this.cartonsQty(product);
                            if (product.clearance_allows_small_units) {
                                if (totalBase <= 0) {
                                    product.use_clearance = false;
                                    this.$store.ui.notify('أضف كمية واحدة على الأقل (كرتون أو ' + (product.small_unit_name || 'باكت') + ') لتطبيق سعر التصفية.', 'warning');
                                    return;
                                }
                                if (!product.use_clearance && product.clearance_remaining_base_units != null && totalBase > Number(product.clearance_remaining_base_units)) {
                                    this.$store.ui.notify('الحد المتاح للتصفية هو ' + this.formatClearanceRemainingText(product) + ' فقط.', 'warning');
                                    return;
                                }
                            } else {
                                if (qty <= 0) {
                                    product.use_clearance = false;
                                    this.$store.ui.notify('سعر التصفية يطبق على الـ' + (product.large_unit_name || 'كرتون') + ' فقط — أضف وحدة واحدة على الأقل أولاً.', 'warning');
                                    return;
                                }
                                if (!product.use_clearance && product.clearance_remaining_cartons != null && qty > Number(product.clearance_remaining_cartons)) {
                                    this.$store.ui.notify('الحد المتاح للتصفية هو ' + product.clearance_remaining_cartons + ' ' + (product.large_unit_name || 'كرتون') + ' فقط.', 'warning');
                                    return;
                                }
                            }
                            product.use_clearance = !product.use_clearance;
                            this.syncGroupPaymentForCurrency(product.currency_code);
                        },

                        get selectedProducts() {
                            var self = this;
                            return this.products.filter(function (p) {
                                return self.isProductSelected(p);
                            });
                        },

                        get selectedItemsCount() {
                            return this.selectedProducts.length;
                        },

                        get hasAnyStockOverflow() {
                            var self = this;
                            return this.products.some(function (p) {
                                return self.exceedsVanStock(p);
                            });
                        },

                        get hasAnyClearanceCapOverflow() {
                            var self = this;
                            return this.products.some(function (p) {
                                return self.exceedsClearanceCap(p);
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

                        get displayedProducts() {
                            return this.filteredProducts.slice(0, this.visibleLimit);
                        },

                        get hasMoreProducts() {
                            return this.filteredProducts.length > this.visibleLimit;
                        },

                        get cartGroups() {
                            var self = this;
                            var grouped = {};
                            var st = this.selectedStore;

                            this.selectedProducts.forEach(function (product) {
                                var code = String(product.currency_code || 'SAR').toUpperCase();
                                if (!grouped[code]) {
                                    grouped[code] = {
                                        currency_code: code,
                                        symbol: window.currencySymbol(code),
                                        items: [],
                                        itemsCount: 0,
                                        subtotal: 0,
                                        discount_total: 0,
                                        total: 0
                                    };
                                }
                                var g = grouped[code];
                                g.items.push(product);
                                g.itemsCount += 1;
                                g.subtotal = Math.round((g.subtotal + self.lineStandardSubtotal(product)) * 100) / 100;
                                g.discount_total = Math.round((g.discount_total + self.lineDiscountAmount(product)) * 100) / 100;
                                g.total = Math.round((g.total + self.lineTotal(product)) * 100) / 100;
                            });

                            var order = ['SAR', 'YER', 'USD'];
                            var keys = Object.keys(grouped).sort(function (a, b) {
                                var ia = order.indexOf(a);
                                var ib = order.indexOf(b);
                                if (ia !== -1 && ib !== -1) {
                                    return ia - ib;
                                }
                                if (ia !== -1) {
                                    return -1;
                                }
                                if (ib !== -1) {
                                    return 1;
                                }
                                return a.localeCompare(b);
                            });

                            return keys.map(function (code) {
                                var g = grouped[code];
                                var gp = self.groupPayments[code] || {
                                    payment_mode: 'cash',
                                    paid_currency_code: code,
                                    paid_amount: g.total,
                                    is_full_settlement: false
                                };
                                var mode = gp.payment_mode || 'cash';
                                var paidCurr = String(gp.paid_currency_code || code).toUpperCase();
                                var paidOrig = mode === 'credit' ? 0 : Math.max(0, Math.round((Number(gp.paid_amount) || 0) * 100) / 100);
                                var isFullSettle = Boolean(gp.is_full_settlement) && mode === 'cash' && paidCurr === 'YER' && code !== 'YER';
                                var accountPaid = 0;

                                if (mode !== 'credit' && paidOrig > 0) {
                                    if (isFullSettle) {
                                        var exactYer = Math.round(g.total * self.$store.ui.fxRate(code, 'YER') * 100) / 100;
                                        var roundedYer = self.$store.ui.roundYerCashHalfDown(exactYer);
                                        if (Math.abs(paidOrig - roundedYer) <= 0.01) {
                                            accountPaid = g.total;
                                        } else {
                                            isFullSettle = false;
                                            accountPaid = self.$store.ui.fxConvert(paidOrig, paidCurr, code);
                                        }
                                    } else if (paidCurr === code) {
                                        accountPaid = paidOrig;
                                    } else {
                                        accountPaid = self.$store.ui.fxConvert(paidOrig, paidCurr, code);
                                    }
                                }

                                var exceedsTotal = !isFullSettle && (accountPaid - g.total) > 0.009;
                                var remainingCredit = exceedsTotal
                                    ? 0
                                    : (isFullSettle ? 0 : Math.max(0, Math.round((g.total - accountPaid) * 100) / 100));
                                if (remainingCredit < 0.01) {
                                    remainingCredit = 0;
                                }

                                var resolvedPayType = (mode === 'credit' || paidOrig <= 0)
                                    ? 'credit'
                                    : (remainingCredit < 0.01 ? 'cash' : 'partial');

                                var crossHint = '';
                                if (mode !== 'credit' && paidCurr !== code && g.total > 0) {
                                    var paidSym = window.currencySymbol(paidCurr);
                                    if (isFullSettle && paidCurr === 'YER') {
                                        crossHint = 'يعادل: ' + formatMoney(paidOrig) + ' ' + paidSym + ' (سداد كامل بتقريب 100 ريال) • يُقيّد ' + formatMoney(g.total) + ' ' + g.symbol;
                                    } else if (paidOrig > 0) {
                                        var snapRate = self.$store.ui.fxSnapshot(paidCurr, code);
                                        crossHint = 'صرف ' + formatExchangeRate(snapRate) + ' • يُقيّد في الحساب: ' + formatMoney(accountPaid) + ' ' + g.symbol;
                                    } else {
                                        var previewFull = self.computeFullAmountInPaidCurrency(g.total, code, paidCurr);
                                        crossHint = 'الكامل بعملة ' + paidCurr + ': ' + formatMoney(previewFull.amount) + ' ' + paidSym;
                                    }
                                }

                                var missingAcc = st ? !self.$store.ui.customerHasActiveAccount(st, code) : false;

                                return {
                                    currency_code: code,
                                    symbol: g.symbol,
                                    items: g.items,
                                    itemsCount: g.itemsCount,
                                    subtotal: g.subtotal,
                                    discount_total: g.discount_total,
                                    total: g.total,
                                    payment_mode: mode,
                                    resolved_payment_type: resolvedPayType,
                                    paid_currency_code: paidCurr,
                                    paid_currency_symbol: window.currencySymbol(paidCurr),
                                    paid_amount: paidOrig,
                                    account_paid: accountPaid,
                                    remaining_credit: remainingCredit,
                                    is_full_settlement: isFullSettle,
                                    exceeds_total: exceedsTotal,
                                    cross_currency_hint: crossHint,
                                    missing_account: missingAcc
                                };
                            });
                        },

                        get singleCartGroup() {
                            var grps = this.cartGroups;
                            return grps.length === 1 ? grps[0] : null;
                        },

                        get isSplitCheckout() {
                            return this.cartGroups.length > 1;
                        },

                        get missingAccountConflicts() {
                            return this.cartGroups.filter(function (g) {
                                return g.missing_account;
                            });
                        },

                        get hasAnyGroupOverflow() {
                            return this.cartGroups.some(function (g) {
                                return g.exceeds_total;
                            });
                        },

                        get cartSubtotal() {
                            var self = this;
                            return this.selectedProducts.reduce(function (sum, p) {
                                return Math.round((sum + self.lineStandardSubtotal(p)) * 100) / 100;
                            }, 0);
                        },

                        get cartDiscountTotal() {
                            var self = this;
                            return this.selectedProducts.reduce(function (sum, p) {
                                return Math.round((sum + self.lineDiscountAmount(p)) * 100) / 100;
                            }, 0);
                        },

                        get cartTotal() {
                            var self = this;
                            return this.selectedProducts.reduce(function (sum, product) {
                                return Math.round((sum + self.lineTotal(product)) * 100) / 100;
                            }, 0);
                        },

                        submitInvoice: function () {
                            var self = this;
                            if (this.submitting) {
                                return;
                            }

                            if (!this.$store.ui.hasOpenCycle) {
                                this.$store.ui.notify('لا توجد دورة تصفية مفتوحة للموزع حالياً — لا يمكن إصدار فاتورة مبيعات.', 'danger');
                                return;
                            }

                            var targetStore = this.selectedStore;
                            if (!targetStore) {
                                this.$store.ui.notify('يرجى اختيار البقالة / العميل أولاً.', 'warning');
                                return;
                            }

                            if (this.selectedItemsCount === 0 || this.cartGroups.length === 0) {
                                this.$store.ui.notify('السلة فارغة — يرجى تحديد كمية لصنف واحد على الأقل.', 'warning');
                                return;
                            }

                            if (this.missingAccountConflicts.length > 0) {
                                var missingCurr = this.missingAccountConflicts[0].currency_code;
                                this.$store.ui.notify('هذه البقالة لا تملك حساب بعملة ' + missingCurr + ' — يرجى فتح الحساب من الإدارة أولاً.', 'danger');
                                return;
                            }

                            if (this.hasAnyStockOverflow) {
                                this.$store.ui.notify('توجد أصناف تتجاوز الكمية المتوفرة في السيارة — يرجى تعديلها أولاً.', 'danger');
                                return;
                            }

                            if (this.hasAnyClearanceCapOverflow) {
                                this.$store.ui.notify('توجد أصناف تتجاوز الحد المتبقي المسموح به بسعر التصفية — يرجى تخفيض الكمية أو إلغاء التصفية.', 'danger');
                                return;
                            }

                            if (this.hasAnyGroupOverflow) {
                                this.$store.ui.notify('المبلغ المدفوع يتجاوز إجمالي الفاتورة — لتسجيل دفعة إضافية استخدم سند قبض مستقل.', 'danger');
                                return;
                            }

                            if (!this.checkoutUuid) {
                                this.checkoutUuid = window.JawasApi.generateUuid();
                            }

                            var currentUuid = this.checkoutUuid;
                            var deviceCreatedAt = window.JawasApi.nowTimestamp();
                            var custRef = window.JawasOffline.buildCustomerReference(targetStore);
                            var groups = this.cartGroups;

                            var apiItems = this.selectedProducts.map(function (p) {
                                var shouldApplyClearance = Boolean(
                                    p.has_clearance &&
                                    p.use_clearance &&
                                    (p.clearance_allows_small_units ? self.totalEnteredBaseUnits(p) > 0 : self.cartonsQty(p) > 0)
                                );
                                return {
                                    product_id: Number(p.id),
                                    cartons_qty: self.cartonsQty(p),
                                    small_units_qty: self.smallUnitsQty(p),
                                    apply_clearance: shouldApplyClearance,
                                    is_clearance: shouldApplyClearance
                                };
                            });

                            var effectLines = this.selectedProducts.map(function (p) {
                                var shouldApplyClearance = Boolean(
                                    p.has_clearance &&
                                    p.use_clearance &&
                                    (p.clearance_allows_small_units ? self.totalEnteredBaseUnits(p) > 0 : self.cartonsQty(p) > 0)
                                );
                                return {
                                    product_id: Number(p.id),
                                    product_name: p.name,
                                    currency_code: String(p.currency_code || 'SAR').toUpperCase(),
                                    major_unit_name: p.major_unit_name || p.large_unit_name,
                                    large_unit_name: p.large_unit_name,
                                    small_unit_name: p.small_unit_name,
                                    units_per_carton: Number(p.units_per_carton) || 1,
                                    is_carton_only: self.isCartonOnlyProduct(p),
                                    cartons_qty: self.cartonsQty(p),
                                    small_units_qty: self.smallUnitsQty(p),
                                    base_units_qty: self.requestedBaseUnits(p),
                                    carton_price_snapshot: self.effectiveCartonPrice(p),
                                    small_unit_price_snapshot: self.effectiveSmallUnitPrice(p),
                                    is_clearance: shouldApplyClearance,
                                    clearance_allows_small_units: Boolean(p.clearance_allows_small_units),
                                    discount_amount_original: self.lineDiscountAmount(p),
                                    discount_amount_base: self.lineDiscountAmount(p),
                                    line_total_original: self.lineTotal(p),
                                    line_total_base: self.lineTotal(p)
                                };
                            });

                            var paymentsByCurrency = {};
                            var accountChanges = [];
                            var cashBoxDeltas = [];
                            var totalPaidYerBase = 0;
                            var totalRemainingYerCredit = 0;
                            var totalGrandYerBase = 0;
                            var offlineReceipts = [];

                            groups.forEach(function (g, gIdx) {
                                var invCode = g.currency_code;
                                var paidCode = g.paid_currency_code;
                                var snapRate = self.$store.ui.fxSnapshot(paidCode, invCode);
                                paymentsByCurrency[invCode] = {
                                    paid_amount: g.paid_amount,
                                    paid_currency_code: paidCode,
                                    client_exchange_rate: snapRate,
                                    is_full_settlement: Boolean(g.is_full_settlement)
                                };

                                var targetAcc = self.$store.ui.customerAccountForCurrency(targetStore, invCode);
                                var currentAccBal = targetAcc ? (Number(targetAcc.current_balance) || 0) : (Number(targetStore.current_balance) || 0);
                                var projectedAccBal = Math.round((currentAccBal + g.remaining_credit) * 100) / 100;

                                var invRateToYer = self.$store.ui.fxRate(invCode, 'YER');
                                var paidYerBase = g.paid_amount > 0 ? self.$store.ui.fxConvert(g.paid_amount, paidCode, 'YER') : 0;
                                var remYerBase = g.remaining_credit > 0 ? Math.round(g.remaining_credit * invRateToYer * 100) / 100 : 0;
                                var grandYerBase = Math.round(g.total * invRateToYer * 100) / 100;

                                totalPaidYerBase = Math.round((totalPaidYerBase + paidYerBase) * 100) / 100;
                                totalRemainingYerCredit = Math.round((totalRemainingYerCredit + remYerBase) * 100) / 100;
                                totalGrandYerBase = Math.round((totalGrandYerBase + grandYerBase) * 100) / 100;

                                accountChanges.push({
                                    currency_code: invCode,
                                    remaining_delta: g.remaining_credit,
                                    exact_balance: projectedAccBal
                                });
                                if (g.paid_amount > 0) {
                                    cashBoxDeltas.push({ currency_code: paidCode, amount: g.paid_amount });
                                }

                                var grpLines = effectLines.filter(function (l) {
                                    return String(l.currency_code || 'SAR').toUpperCase() === invCode;
                                });
                                var grpReceiptSummary = '';
                                if (g.paid_amount > 0 && paidCode !== invCode) {
                                    grpReceiptSummary = 'تم استلام ' + formatMoney(g.paid_amount) + ' ' + g.paid_currency_symbol +
                                        ' وتقييدها بمبلغ ' + formatMoney(g.account_paid) + ' ' + g.symbol +
                                        ' في حساب ' + invCode + ' (بسعر صرف ' + formatExchangeRate(snapRate) + ')';
                                }

                                offlineReceipts.push({
                                    id: 'offline_' + currentUuid + (groups.length > 1 ? ('_' + invCode) : ''),
                                    client_uuid: currentUuid,
                                    checkout_group_uuid: groups.length > 1 ? currentUuid : null,
                                    is_offline: true,
                                    invoice_number: shortOfflineRef('OFF-INV' + (groups.length > 1 ? ('-' + (gIdx + 1)) : ''), currentUuid),
                                    customer_id: targetStore.id,
                                    customer_account_id: targetAcc && targetAcc.id ? Number(targetAcc.id) : null,
                                    account_currency_code: invCode,
                                    customer_client_uuid: custRef.customer_client_uuid,
                                    customer_name: targetStore.name,
                                    customer_meta: self.$store.ui.customerMetaString(targetStore),
                                    payment_type: g.resolved_payment_type,
                                    currency_code: invCode,
                                    paid_currency_code: paidCode,
                                    exchange_rate: snapRate,
                                    subtotal_original: g.subtotal,
                                    discount_total_original: g.discount_total,
                                    grand_total_original: g.total,
                                    paid_amount_original: g.paid_amount,
                                    paid_amount_account: g.account_paid,
                                    remaining_amount_original: g.remaining_credit,
                                    receipt_summary: grpReceiptSummary,
                                    subtotal_base: Math.round(g.subtotal * invRateToYer * 100) / 100,
                                    discount_total_base: Math.round(g.discount_total * invRateToYer * 100) / 100,
                                    grand_total_base: grandYerBase,
                                    paid_amount_base: paidYerBase,
                                    remaining_credit_base: remYerBase,
                                    customer_balance: projectedAccBal,
                                    print_count: 0,
                                    device_created_at: deviceCreatedAt,
                                    items: grpLines
                                });
                            });

                            var singleGrp = groups.length === 1 ? groups[0] : null;
                            var syncPayload = {
                                client_uuid: currentUuid,
                                items: apiItems,
                                payments_by_currency: paymentsByCurrency,
                                device_created_at: deviceCreatedAt
                            };
                            if (singleGrp) {
                                syncPayload.paid_amount = singleGrp.paid_amount;
                                syncPayload.currency_code = singleGrp.paid_currency_code;
                                syncPayload.client_exchange_rate = self.$store.ui.fxSnapshot(singleGrp.paid_currency_code, singleGrp.currency_code);
                                syncPayload.is_full_settlement = Boolean(singleGrp.is_full_settlement);
                            }
                            if (custRef.customer_id) {
                                syncPayload.customer_id = custRef.customer_id;
                            }
                            if (custRef.customer_client_uuid) {
                                syncPayload.customer_client_uuid = custRef.customer_client_uuid;
                            }

                            function queueInvoiceOffline(triggerImmediateBatchSync) {
                                if (!self.$store.ui.hasOpenCycle) {
                                    self.submitting = false;
                                    self.$store.ui.notify('لا توجد دورة تصفية مفتوحة للموزع حالياً — لا يمكن إصدار فاتورة مبيعات.', 'danger');
                                    return Promise.resolve();
                                }

                                var outboxTitle = groups.length > 1
                                    ? ('فواتير مبيعات مجزأة (' + groups.map(function (g) { return g.currency_code; }).join(' + ') + ') — ' + targetStore.name)
                                    : ('فاتورة مبيعات — ' + targetStore.name + ' (' + formatMoney(singleGrp.total) + ' ' + singleGrp.symbol + ')');

                                var outboxMeta = {
                                    title: outboxTitle,
                                    customer_id: custRef.customer_id,
                                    customer_client_uuid: custRef.customer_client_uuid,
                                    customer_name: targetStore.name,
                                    invoice_currency_code: singleGrp ? singleGrp.currency_code : null,
                                    paid_currency_code: singleGrp ? singleGrp.paid_currency_code : null,
                                    payment_type: singleGrp ? singleGrp.resolved_payment_type : 'split',
                                    grand_total_original: singleGrp ? singleGrp.total : totalGrandYerBase,
                                    grand_total_base: totalGrandYerBase,
                                    paid_amount_account: singleGrp ? singleGrp.account_paid : totalPaidYerBase,
                                    paid_amount_base: totalPaidYerBase,
                                    remaining_credit_base: totalRemainingYerCredit,
                                    device_created_at: deviceCreatedAt,
                                    receipt: offlineReceipts[0],
                                    split_receipts: offlineReceipts.length > 1 ? offlineReceipts : null
                                };

                                return window.JawasOffline.enqueue('invoice', currentUuid, syncPayload, outboxMeta).then(function () {
                                    self.submitting = false;
                                    self.$store.ui.applyLocalInvoiceEffects({
                                        customer_id: custRef.customer_id,
                                        paid_amount_base: totalPaidYerBase,
                                        remaining_credit_base: totalRemainingYerCredit,
                                        account_changes: accountChanges,
                                        cash_box_deltas: cashBoxDeltas,
                                        lines: effectLines
                                    });
                                    self.$store.ui.reloadOutbox();
                                    window.jawasHaptic(15);
                                    self.resetCart();
                                    if (offlineReceipts.length > 1) {
                                        self.$store.ui.openInvoiceReceipt({ is_split: true, invoices: offlineReceipts }, targetStore);
                                    } else {
                                        self.$store.ui.openInvoiceReceipt(offlineReceipts[0], targetStore);
                                    }

                                    if (triggerImmediateBatchSync && self.$store.ui.isOnline) {
                                        window.JawasOffline.syncOutbox();
                                        self.$store.ui.notify('تم حفظ الفاتورة ومزامنتها مع البقالة الجديدة ✓', 'success');
                                    } else {
                                        self.$store.ui.notify('تم حفظ الفاتورة محلياً — ستتم المزامنة تلقائياً عند عودة الإنترنت', 'warning');
                                    }
                                });
                            }

                            this.submitting = true;

                            if (!this.$store.ui.isOnline || custRef.is_offline_customer) {
                                queueInvoiceOffline(custRef.is_offline_customer && this.$store.ui.isOnline);
                                return;
                            }

                            var apiPayload = {
                                client_uuid: currentUuid,
                                customer_id: custRef.customer_id,
                                items: apiItems,
                                payments_by_currency: paymentsByCurrency,
                                device_created_at: deviceCreatedAt
                            };
                            if (singleGrp) {
                                apiPayload.paid_amount = singleGrp.paid_amount;
                                apiPayload.currency_code = singleGrp.paid_currency_code;
                                apiPayload.client_exchange_rate = self.$store.ui.fxSnapshot(singleGrp.paid_currency_code, singleGrp.currency_code);
                                apiPayload.is_full_settlement = Boolean(singleGrp.is_full_settlement);
                            }

                            window.JawasApi.createInvoice(apiPayload).then(function (res) {
                                if (!res.ok && res.isNetworkError) {
                                    queueInvoiceOffline(false);
                                    return;
                                }

                                self.submitting = false;

                                if (!res.ok) {
                                    if (res.status === 422 && String(res.message || '').indexOf('دورة تصفية') !== -1) {
                                        self.$store.ui.settlementCycle = null;
                                        self.$store.ui.persistOptimisticSnapshot();
                                        self.$store.ui.refreshData(true);
                                    }
                                    self.$store.ui.notify(res.message || 'تعذر إصدار الفاتورة.', 'danger');
                                    return;
                                }

                                var resData = res.data || {};
                                var isSplitRes = Boolean(resData.is_split && Array.isArray(resData.invoices));
                                var createdList = isSplitRes ? resData.invoices : [resData];
                                var serverPaidBase = 0;
                                var serverRemCreditBase = 0;
                                var serverAccountChanges = [];
                                var serverBoxDeltas = [];
                                var serverCustBal = null;

                                createdList.forEach(function (ci) {
                                    if (!ci) {
                                        return;
                                    }
                                    serverPaidBase = Math.round((serverPaidBase + (Number(ci.paid_amount_base) || 0)) * 100) / 100;
                                    serverRemCreditBase = Math.round((serverRemCreditBase + (Number(ci.remaining_credit_base) || 0)) * 100) / 100;
                                    if (ci.customer_balance !== undefined && ci.customer_balance !== null) {
                                        serverCustBal = ci.customer_balance;
                                    }
                                    var ciCurr = String(ci.account_currency_code || ci.currency_code || 'SAR').toUpperCase();
                                    var remOrig = Number(ci.remaining_amount_original != null ? ci.remaining_amount_original : 0) || 0;
                                    serverAccountChanges.push({
                                        currency_code: ciCurr,
                                        remaining_delta: remOrig
                                    });
                                    var ciPays = Array.isArray(ci.payments) ? ci.payments : [];
                                    ciPays.forEach(function (cp) {
                                        var pAmt = Number(cp.paid_amount != null ? cp.paid_amount : cp.amount_original) || 0;
                                        var pCurr = String(cp.paid_currency_code || cp.currency_code || ciCurr).toUpperCase();
                                        if (pAmt > 0) {
                                            serverBoxDeltas.push({ currency_code: pCurr, amount: pAmt });
                                        }
                                    });
                                });

                                self.$store.ui.applyLocalInvoiceEffects({
                                    customer_id: custRef.customer_id,
                                    paid_amount_base: serverPaidBase || totalPaidYerBase,
                                    remaining_credit_base: serverRemCreditBase || totalRemainingYerCredit,
                                    server_customer_balance: serverCustBal,
                                    account_changes: serverAccountChanges.length > 0 ? serverAccountChanges : accountChanges,
                                    cash_box_deltas: serverBoxDeltas.length > 0 ? serverBoxDeltas : cashBoxDeltas,
                                    lines: effectLines
                                });

                                self.resetCart();
                                window.jawasHaptic(15);
                                if (isSplitRes) {
                                    self.$store.ui.notify('تم إصدار ' + createdList.length + ' فواتير مبيعات منفصلة حسب العملة بنجاح ✓', 'success');
                                    self.$store.ui.openInvoiceReceipt(resData, targetStore);
                                } else {
                                    self.$store.ui.notify('تم إصدار فاتورة المبيعات #' + (resData.invoice_number || '') + ' بنجاح ✓', 'success');
                                    self.$store.ui.openInvoiceReceipt(resData, targetStore);
                                }
                                self.$store.ui.refreshData(true);
                            });
                        },

                        formatMoney: formatMoney,
                        formatExchangeRate: formatExchangeRate
                    };
                });
            });
        })();
    </script>
</body>
</html>
