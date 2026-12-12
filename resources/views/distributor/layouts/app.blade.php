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
        $jawasApiJsPath = public_path('js/jawas-api.js');
        $jawasOfflineJsPath = public_path('js/jawas-offline.js');
        $distributorCssVersion = is_file($distributorCssPath) ? filemtime($distributorCssPath) : time();
        $jawasApiJsVersion = is_file($jawasApiJsPath) ? filemtime($jawasApiJsPath) : time();
        $jawasOfflineJsVersion = is_file($jawasOfflineJsPath) ? filemtime($jawasOfflineJsPath) : time();
    @endphp
    <link rel="stylesheet" href="{{ asset('assets/css/distributor.css') }}?v={{ $distributorCssVersion }}">
    <link rel="stylesheet" href="{{ asset('assets/css/distributor-overrides.css') }}?v=21">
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

            window.JawasCurrencyMath = {
                rateModeFor: function (code, storedMode, isBase) {
                    var c = String(code || 'SAR').trim().toUpperCase();
                    if (isBase || c === 'SAR') {
                        return 'base';
                    }
                    if (storedMode === 'units_per_sar' || storedMode === 'sar_per_unit') {
                        return storedMode;
                    }
                    return c === 'YER' ? 'units_per_sar' : 'sar_per_unit';
                },
                roundYerHalfDownTo100: function (exactYer) {
                    var val = Number(exactYer) || 0;
                    if (val <= 0) {
                        return 0;
                    }
                    var exactRounded = Math.round(val * 100) / 100;
                    if (exactRounded < 100) {
                        return Math.round(exactRounded);
                    }
                    var base = Math.floor((exactRounded + 0.0001) / 100) * 100;
                    var rem = Math.round((exactRounded - base) * 100) / 100;
                    return rem > 50 ? (base + 100) : base;
                },
                toSar: function (amount, code, rate, rateMode) {
                    var amt = Math.max(0, Number(amount) || 0);
                    if (amt <= 0) {
                        return 0;
                    }
                    var mode = this.rateModeFor(code, rateMode, false);
                    if (mode === 'base') {
                        return Math.round(amt * 100) / 100;
                    }
                    var r = Math.max(0.0001, Number(rate) || 1);
                    if (mode === 'units_per_sar') {
                        return Math.round((amt / r) * 100) / 100;
                    }
                    return Math.round((amt * r) * 100) / 100;
                },
                fromSar: function (amountSar, code, rate, rateMode, roundYerTo100) {
                    var sar = Math.max(0, Number(amountSar) || 0);
                    if (sar <= 0) {
                        return 0;
                    }
                    var c = String(code || 'SAR').trim().toUpperCase();
                    var mode = this.rateModeFor(c, rateMode, false);
                    if (mode === 'base') {
                        return Math.round(sar * 100) / 100;
                    }
                    var r = Math.max(0.0001, Number(rate) || 1);
                    var conv = mode === 'units_per_sar'
                        ? (Math.round(sar * r * 100) / 100)
                        : (Math.round((sar / r) * 100) / 100);
                    if (roundYerTo100 && c === 'YER') {
                        return this.roundYerHalfDownTo100(conv);
                    }
                    return conv;
                },
                yerSettlement: function (amountSar, yerRate) {
                    var r = Math.max(0.0001, Number(yerRate) || 530);
                    var exactYer = Math.round(Math.max(0, Number(amountSar) || 0) * r * 100) / 100;
                    var payableYer = this.roundYerHalfDownTo100(exactYer);
                    var roundingDiffYer = Math.round((payableYer - exactYer) * 100) / 100;
                    return {
                        exact_yer: exactYer,
                        payable_yer: payableYer,
                        rounding_diff_yer: roundingDiffYer
                    };
                },
                symbolFor: function (code) {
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
                },
                formatRateRelation: function (code, rate, rateMode) {
                    var c = String(code || 'SAR').trim().toUpperCase();
                    var mode = this.rateModeFor(c, rateMode, c === 'SAR');
                    var r = Number(rate) || 1;
                    var formatted = formatExchangeRate(r);
                    if (mode === 'base') {
                        return '1 ر.س = 1.00 ر.س';
                    }
                    if (mode === 'units_per_sar') {
                        return '1 ر.س = ' + formatted + ' ' + this.symbolFor(c);
                    }
                    return '1 ' + this.symbolFor(c) + ' = ' + formatted + ' ر.س';
                },
                convertBetween: function (amount, fromCode, toCode, yerRate, yerMode) {
                    var val = Number(amount) || 0;
                    var from = String(fromCode || 'SAR').trim().toUpperCase();
                    var to = String(toCode || 'SAR').trim().toUpperCase();
                    if (from === to) {
                        return Math.round(val * 100) / 100;
                    }
                    var r = Math.max(0.0001, Number(yerRate) || 530);
                    var mode = yerMode || 'units_per_sar';
                    if (from === 'SAR' && to === 'YER') {
                        return this.fromSar(val, 'YER', r, mode, false);
                    }
                    if (from === 'YER' && to === 'SAR') {
                        return this.toSar(val, 'YER', r, mode);
                    }
                    return Math.round(val * 100) / 100;
                }
            };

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
                    return this.textForCurrency(rawBalance, currencyCode || 'SAR');
                },
                textForCurrency: function (rawBalance, currencyCode) {
                    var code = String(currencyCode || 'SAR').trim().toUpperCase();
                    var sym = code === 'YER' ? 'ر.ي' : (code === 'USD' ? '$' : 'ر.س');
                    var st = this.state(rawBalance);
                    var amt = this.absFormatted(rawBalance);
                    if (st === 'debit') {
                        return 'عليه ' + amt + ' ' + sym;
                    }
                    if (st === 'credit') {
                        return 'له ' + amt + ' ' + sym;
                    }
                    return 'خالص 0 ' + sym;
                },
                receiptLine: function (rawBalance, currencyCode) {
                    var code = String(currencyCode || 'SAR').trim().toUpperCase();
                    var sym = code === 'YER' ? 'ر.ي' : (code === 'USD' ? '$' : 'ر.س');
                    var st = this.state(rawBalance);
                    var amt = this.absFormatted(rawBalance);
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
                    '#thermal-receipt-paper, .tr-paper { width: 100%; max-width: 76mm; margin: 0 auto; background: #ffffff; color: #111827; border: 1px solid #111827; padding: 10px 8px; font-size: 12px; line-height: 1.5; font-variant-numeric: tabular-nums; direction: rtl; }',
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
                    printingReceipt: false,
                    activeReceipt: null,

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
                        currency_code: 'YER',
                        target_currency_code: 'SAR',
                        amount: '',
                        notes: '',
                        submitting: false,
                        errorMessage: ''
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

                        if (this.regions.length > 0 && !this.newStore.region_id) {
                            this.newStore.region_id = String(
                                (this.distributor && this.distributor.region_id) || this.regions[0].id
                            );
                        }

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
                            { code: 'SAR', name_ar: 'ريال سعودي', symbol: 'ر.س', is_base: true, rate_mode: 'base', exchange_rate: '1.0000' },
                            { code: 'YER', name_ar: 'ريال يمني', symbol: 'ر.ي', is_base: false, rate_mode: 'units_per_sar', exchange_rate: '530.0000' }
                        ];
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

                    rateModeForCurrency: function (code) {
                        var curr = this.currencyByCode(code);
                        return window.JawasCurrencyMath.rateModeFor(
                            curr ? curr.code : code,
                            curr ? curr.rate_mode : null,
                            Boolean(curr && curr.is_base)
                        );
                    },

                    formatRateRelation: function (curr) {
                        if (!curr) {
                            return '1 ر.س = 1.00 ر.س';
                        }
                        return window.JawasCurrencyMath.formatRateRelation(
                            curr.code,
                            curr.exchange_rate,
                            curr.rate_mode
                        );
                    },

                    get offlineCustomers() {
                        var existingUuids = {};
                        this.customers.forEach(function (c) {
                            if (c && c.client_uuid && !c.pending_sync && !c.sync_failed) {
                                existingUuids[String(c.client_uuid).toLowerCase()] = true;
                            }
                        });

                        // Compute net local balance adjustments from pending offline invoices/payments targeting offline customers
                        var offlineBalanceMap = {};
                        var offlineBalanceYerMap = {};
                        this.outboxItems.forEach(function (item) {
                            var p = item.payload || {};
                            var meta = item.meta || {};
                            var cUuid = String(p.customer_client_uuid || '').toLowerCase();
                            if (!cUuid) {
                                return;
                            }
                            if (item.entity_type === 'invoice') {
                                var invCurr = String(p.invoice_currency_code || p.currency_code || meta.currency_code || 'SAR').toUpperCase();
                                if (invCurr === 'YER') {
                                    offlineBalanceYerMap[cUuid] = (offlineBalanceYerMap[cUuid] || 0) + (Number(meta.remaining_credit_base) || 0);
                                } else {
                                    offlineBalanceMap[cUuid] = (offlineBalanceMap[cUuid] || 0) + (Number(meta.remaining_credit_base) || 0);
                                }
                            } else if (item.entity_type === 'payment') {
                                var tCurr = String(p.target_currency_code || meta.target_currency_code || 'SAR').toUpperCase();
                                var tAmt = Number(meta.target_amount != null ? meta.target_amount : meta.amount_base) || 0;
                                if (tCurr === 'YER') {
                                    offlineBalanceYerMap[cUuid] = (offlineBalanceYerMap[cUuid] || 0) - tAmt;
                                } else {
                                    offlineBalanceMap[cUuid] = (offlineBalanceMap[cUuid] || 0) - tAmt;
                                }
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
                                var calcBalYer = Math.round((offlineBalanceYerMap[cUuid] || 0) * 100) / 100;
                                return {
                                    id: 'offline_' + item.client_uuid,
                                    client_uuid: item.client_uuid,
                                    name: p.name || 'بقالة جديدة',
                                    phone: p.phone || null,
                                    phone_local: localPh || null,
                                    region_id: p.region_id,
                                    address: p.address || null,
                                    current_balance: calcBal.toFixed(2),
                                    balance_yer: calcBalYer.toFixed(2),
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
                            print: 'توثيق طباعة إيصال'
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
                        this.lastSyncTime = window.JawasApi ? window.JawasApi.getLastSyncLabel() : 'الآن';

                        if (this.regions.length === 1) {
                            this.newStore.region_id = String(this.regions[0].id);
                        } else if (this.regions.length > 0) {
                            var regionExists = this.regions.some(function (r) {
                                return String(r.id) === String(this.newStore.region_id);
                            }, this);
                            if (!this.newStore.region_id || !regionExists) {
                                var distRegId = this.distributor && this.distributor.region_id ? String(this.distributor.region_id) : '';
                                var distRegAllowed = this.regions.some(function (r) {
                                    return String(r.id) === distRegId;
                                });
                                this.newStore.region_id = distRegAllowed ? distRegId : String(this.regions[0].id);
                            }
                        } else {
                            this.newStore.region_id = '';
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

                        // Update clearance quota locally if any major-unit clearance was applied
                        this.products = this.products.map(function (prod) {
                            var clrLine = deductedLines.find(function (l) {
                                return Number(l.product_id) === Number(prod.id) && l.is_clearance && Number(l.cartons_qty) > 0;
                            });
                            if (!clrLine) {
                                return prod;
                            }
                            var nextProd = Object.assign({}, prod);
                            var usedCartons = Number(clrLine.cartons_qty) || 0;

                            if (prod.effective_is_clearance_active && prod.clearance_remaining_cartons != null) {
                                var nextRemCartons = Math.max(0, Number(prod.clearance_remaining_cartons) - usedCartons);
                                nextProd.clearance_remaining_cartons = nextRemCartons;
                                if (nextRemCartons <= 0) {
                                    nextProd.effective_is_clearance_active = false;
                                }
                            }

                            if (Array.isArray(prod.clearance_discounts) && prod.clearance_discounts.length > 0) {
                                var upc = Math.max(1, Number(prod.units_per_carton) || 1);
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

                        // Update customer balance (SAR or YER independently) if numeric server customer
                        var invCurr = String(effect.currency_code || 'SAR').toUpperCase();
                        var isYerInv = invCurr === 'YER';
                        var remainingCredit = Number(effect.remaining_credit_base) || 0;
                        var exactNewBalance = isYerInv ? effect.server_customer_balance_yer : effect.server_customer_balance;
                        if (effect.customer_id && !window.JawasOffline.isOfflineId(effect.customer_id)) {
                            this.customers = this.customers.map(function (c) {
                                if (Number(c.id) !== Number(effect.customer_id)) {
                                    return c;
                                }
                                if (isYerInv) {
                                    var nextBalYer = exactNewBalance !== undefined && exactNewBalance !== null
                                        ? Number(exactNewBalance)
                                        : (Math.round(((Number(c.balance_yer) || 0) + remainingCredit) * 100) / 100);
                                    return Object.assign({}, c, {
                                        balance_yer: nextBalYer.toFixed(2),
                                        last_transaction_at: new Date().toISOString()
                                    });
                                }
                                var nextBal = exactNewBalance !== undefined && exactNewBalance !== null
                                    ? Number(exactNewBalance)
                                    : (Math.round(((Number(c.current_balance) || 0) + remainingCredit) * 100) / 100);
                                return Object.assign({}, c, {
                                    current_balance: nextBal.toFixed(2),
                                    last_transaction_at: new Date().toISOString()
                                });
                            });
                        }

                        // Increment open settlement cycle expected_cash (SAR) & dual currency cash box & sales_by_currency
                        var paidBase = Number(effect.paid_amount_base) || 0;
                        var paidCashSar = effect.paid_cash_sar !== undefined && effect.paid_cash_sar !== null
                            ? (Number(effect.paid_cash_sar) || 0)
                            : paidBase;
                        var grandBase = Number(effect.grand_total_base) || 0;
                        if (this.settlementCycle) {
                            var cycleUpdates = {};
                            if (grandBase > 0) {
                                var nextSales = Object.assign({ SAR: 0, YER: 0 }, this.settlementCycle.sales_by_currency || {});
                                nextSales[invCurr] = Math.round(((Number(nextSales[invCurr]) || 0) + grandBase) * 100) / 100;
                                cycleUpdates.sales_by_currency = nextSales;
                            }
                            if (paidCashSar > 0) {
                                var nextCash = Math.round(((Number(this.settlementCycle.expected_cash) || 0) + paidCashSar) * 100) / 100;
                                var nextBoxes = Object.assign({ YER: 0, SAR: 0, USD: 0 }, this.settlementCycle.expected_cash_by_currency || {});
                                var pCode = String(effect.payment_currency_code || invCurr).toUpperCase();
                                var pOrig = Number(effect.paid_amount_original) || paidBase;
                                nextBoxes[pCode] = Math.round(((Number(nextBoxes[pCode]) || 0) + pOrig) * 100) / 100;
                                cycleUpdates.expected_cash = nextCash.toFixed(2);
                                cycleUpdates.expected_cash_by_currency = nextBoxes;
                            }
                            if (Object.keys(cycleUpdates).length > 0) {
                                this.settlementCycle = Object.assign({}, this.settlementCycle, cycleUpdates);
                            }
                        }

                        this.persistOptimisticSnapshot();
                    },

                    /**
                     * Optimistically decrement target customer balance (SAR or YER) & increment expected_cash after a standalone payment.
                     */
                    applyLocalPaymentEffects: function (effect) {
                        var amountBase = Number(effect.amount_base) || 0;
                        var targetCurr = String(effect.target_currency_code || 'SAR').toUpperCase();
                        var isYerTarget = targetCurr === 'YER';
                        var targetAmt = Number(effect.target_amount != null ? effect.target_amount : amountBase) || 0;
                        var exactNewBalance = isYerTarget ? effect.server_customer_balance_yer : effect.server_customer_balance;

                        if (effect.customer_id && !window.JawasOffline.isOfflineId(effect.customer_id)) {
                            this.customers = this.customers.map(function (c) {
                                if (Number(c.id) !== Number(effect.customer_id)) {
                                    return c;
                                }
                                if (isYerTarget) {
                                    var nextBalYer = exactNewBalance !== undefined && exactNewBalance !== null
                                        ? Number(exactNewBalance)
                                        : (Math.round(((Number(c.balance_yer) || 0) - targetAmt) * 100) / 100);
                                    return Object.assign({}, c, {
                                        balance_yer: nextBalYer.toFixed(2),
                                        last_transaction_at: new Date().toISOString()
                                    });
                                }
                                var nextBal = exactNewBalance !== undefined && exactNewBalance !== null
                                    ? Number(exactNewBalance)
                                    : (Math.round(((Number(c.current_balance) || 0) - targetAmt) * 100) / 100);
                                return Object.assign({}, c, {
                                    current_balance: nextBal.toFixed(2),
                                    last_transaction_at: new Date().toISOString()
                                });
                            });
                        }

                        if (amountBase > 0 && this.settlementCycle) {
                            var nextCash = Math.round(((Number(this.settlementCycle.expected_cash) || 0) + amountBase) * 100) / 100;
                            var nextBoxes = Object.assign({ YER: 0, SAR: 0, USD: 0 }, this.settlementCycle.expected_cash_by_currency || {});
                            var pCode = String(effect.currency_code || 'SAR').toUpperCase();
                            var pOrig = Number(effect.amount_original) || amountBase;
                            nextBoxes[pCode] = Math.round(((Number(nextBoxes[pCode]) || 0) + pOrig) * 100) / 100;
                            this.settlementCycle = Object.assign({}, this.settlementCycle, {
                                expected_cash: nextCash.toFixed(2),
                                expected_cash_by_currency: nextBoxes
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

                    formatReceiptItemBreakdown: function (cartons, smalls, largeName, smallName, cPrice, sPrice, unitsPerCarton) {
                        var upc = Math.max(1, Number(unitsPerCarton) || 12);
                        var parts = [];
                        if (cartons > 0) {
                            parts.push(cartons + ' ' + largeName + ' × ' + formatMoney(cPrice) + ' ر.س');
                        }
                        if (smalls > 0 && upc !== 1) {
                            parts.push(smalls + ' ' + smallName + ' × ' + formatMoney(sPrice) + ' ر.س');
                        }
                        return parts.join(' + ');
                    },

                    openInvoiceReceipt: function (invoiceData, customerFallback) {
                        var self = this;
                        if (!invoiceData) {
                            return;
                        }
                        var cust = this.customerByAnyId(invoiceData.customer_id || invoiceData.customer_client_uuid) || customerFallback || null;
                        var isOffline = Boolean(invoiceData.is_offline || invoiceData.pending_sync || !invoiceData.id || window.JawasOffline.isOfflineId(invoiceData.id));
                        var payTypeRaw = String(invoiceData.payment_type || invoiceData.payment_status || 'credit').toLowerCase();
                        var paidBaseVal = Number(invoiceData.paid_amount_base != null ? invoiceData.paid_amount_base : invoiceData.paid_amount) || 0;
                        var paidOrigVal = Number(invoiceData.paid_amount_original != null ? invoiceData.paid_amount_original : invoiceData.paid_amount) || 0;
                        var invCurr = String(invoiceData.currency_code || 'SAR').toUpperCase();
                        if (invCurr !== 'SAR' && invCurr !== 'YER') {
                            invCurr = 'SAR';
                        }
                        var invSymbol = window.JawasCurrencyMath.symbolFor(invCurr);
                        var resolvedPayCurr = invoiceData.payment_currency_code !== undefined
                            ? invoiceData.payment_currency_code
                            : ((payTypeRaw === 'credit' || paidBaseVal <= 0) ? null : invCurr);
                        var payCurrCode = String(resolvedPayCurr || invCurr).toUpperCase();
                        var effRate = Number(invoiceData.exchange_rate_used != null ? invoiceData.exchange_rate_used : invoiceData.exchange_rate) || 1;
                        var showCurrBox = Boolean(resolvedPayCurr && payCurrCode !== invCurr && paidOrigVal > 0 && paidBaseVal > 0);
                        var rateLabelCurr = (invCurr === 'YER' && payCurrCode === 'SAR') ? 'YER' : payCurrCode;
                        var rateMode = window.JawasCurrencyMath.rateModeFor(rateLabelCurr, null, rateLabelCurr === 'SAR');

                        var mappedItems = (invoiceData.items || []).map(function (item) {
                            var prod = self.productById(item.product_id);
                            var upc = Math.max(1, Number(item.units_per_carton != null ? item.units_per_carton : (prod && prod.units_per_carton != null ? prod.units_per_carton : 12)) || 12);
                            var largeName = item.major_unit_name || item.large_unit_name || (prod && (prod.major_unit_name || prod.large_unit_name)) || 'كرتون';
                            var smallName = item.small_unit_name || (prod && prod.small_unit_name) || 'حبة';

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

                            var breakdownText = self.formatReceiptItemBreakdown(cartons, smalls, largeName, smallName, cPrice, sPrice, upc);

                            return {
                                name: item.product_name || item.name || (prod && prod.name) || ('صنف #' + item.product_id),
                                cartons_qty: cartons,
                                small_units_qty: smalls,
                                carton_price: cPrice,
                                small_unit_price: sPrice,
                                small_unit_name: smallName,
                                breakdown_text: breakdownText,
                                is_clearance: Boolean(item.is_clearance || item.clearance_discount_applied),
                                discount_amount: Number(item.discount_amount_base != null ? item.discount_amount_base : item.discount_amount) || 0,
                                line_total: Number(item.line_total_base != null ? item.line_total_base : item.line_total) || 0
                            };
                        });

                        var resolvedBalance = invCurr === 'YER'
                            ? (invoiceData.customer_balance_yer !== undefined && invoiceData.customer_balance_yer !== null
                                ? Number(invoiceData.customer_balance_yer)
                                : (cust && cust.balance_yer !== undefined ? Number(cust.balance_yer) : null))
                            : (invoiceData.customer_balance !== undefined && invoiceData.customer_balance !== null
                                ? Number(invoiceData.customer_balance)
                                : (cust ? Number(cust.current_balance) : null));

                        this.activeReceipt = {
                            type: 'invoice',
                            server_id: isOffline ? null : Number(invoiceData.id),
                            client_uuid: invoiceData.client_uuid || null,
                            is_offline: isOffline,
                            number: invoiceData.invoice_number || shortOfflineRef('OFF-INV', invoiceData.client_uuid),
                            timestamp_label: formatReceiptDateTime(invoiceData.device_created_at || invoiceData.created_at),
                            distributor_name: this.distributorName,
                            customer_name: invoiceData.customer_name || (cust ? cust.name : 'عميل نقدي'),
                            customer_meta: invoiceData.customer_meta || this.customerMetaString(cust, invoiceData),
                            payment_type_label: paymentTypeArabicLabel(invoiceData.payment_type || invoiceData.payment_status),
                            currency_code: invCurr,
                            currency_symbol: invSymbol,
                            payment_currency_code: resolvedPayCurr,
                            payment_currency_symbol: window.JawasCurrencyMath.symbolFor(payCurrCode),
                            exchange_rate: effRate,
                            show_currency_box: showCurrBox,
                            is_foreign_currency: showCurrBox,
                            rate_relation_label: window.JawasCurrencyMath.formatRateRelation(rateLabelCurr, effRate, rateMode),
                            rounding_diff_yer: Number(invoiceData.rounding_diff_yer) || 0,
                            subtotal_base: Number(invoiceData.subtotal_base != null ? invoiceData.subtotal_base : invoiceData.subtotal) || 0,
                            discount_total_base: Number(invoiceData.discount_total_base != null ? invoiceData.discount_total_base : invoiceData.discount_total) || 0,
                            grand_total_base: Number(invoiceData.grand_total_base != null ? invoiceData.grand_total_base : invoiceData.grand_total) || 0,
                            paid_amount_original: paidOrigVal,
                            paid_amount_base: paidBaseVal,
                            remaining_credit_base: Number(invoiceData.remaining_credit_base != null ? invoiceData.remaining_credit_base : invoiceData.remaining_amount) || 0,
                            customer_balance: resolvedBalance,
                            balance_currency_code: invCurr,
                            print_count: Number(invoiceData.print_count) || 0,
                            items: mappedItems
                        };

                        this.receiptModalOpen = true;
                    },

                    openPaymentReceipt: function (paymentData, customerFallback) {
                        if (!paymentData) {
                            return;
                        }
                        var cust = this.customerByAnyId(paymentData.customer_id || paymentData.customer_client_uuid) || customerFallback || null;
                        var isOffline = Boolean(paymentData.is_offline || paymentData.pending_sync || !paymentData.id || window.JawasOffline.isOfflineId(paymentData.id));
                        var currCode = String(paymentData.currency_code || 'SAR').toUpperCase();
                        var targetCurr = String(paymentData.target_currency_code || 'SAR').toUpperCase();
                        if (targetCurr !== 'SAR' && targetCurr !== 'YER') {
                            targetCurr = 'SAR';
                        }
                        var effRate = Number(paymentData.exchange_rate || paymentData.exchange_rate_snapshot) || 1;
                        var rateLabelCurr = (currCode === 'SAR' && targetCurr === 'YER') ? 'YER' : currCode;
                        var rateMode = window.JawasCurrencyMath.rateModeFor(rateLabelCurr, null, rateLabelCurr === 'SAR');

                        var resolvedBalance = targetCurr === 'YER'
                            ? (paymentData.customer_balance_yer !== undefined && paymentData.customer_balance_yer !== null
                                ? Number(paymentData.customer_balance_yer)
                                : (cust && cust.balance_yer !== undefined ? Number(cust.balance_yer) : null))
                            : (paymentData.customer_balance !== undefined && paymentData.customer_balance !== null
                                ? Number(paymentData.customer_balance)
                                : (cust ? Number(cust.current_balance) : null));

                        var targetAmt = Number(paymentData.target_amount != null ? paymentData.target_amount : (paymentData.amount_base != null ? paymentData.amount_base : paymentData.base_amount)) || 0;

                        this.activeReceipt = {
                            type: 'payment',
                            server_id: isOffline ? null : Number(paymentData.id),
                            client_uuid: paymentData.client_uuid || null,
                            is_offline: isOffline,
                            number: paymentData.receipt_number || shortOfflineRef('OFF-PAY', paymentData.client_uuid),
                            timestamp_label: formatReceiptDateTime(paymentData.device_created_at || paymentData.created_at),
                            distributor_name: this.distributorName,
                            customer_name: paymentData.customer_name || (cust ? cust.name : 'عميل'),
                            customer_meta: paymentData.customer_meta || this.customerMetaString(cust, paymentData),
                            currency_code: currCode,
                            currency_symbol: window.JawasCurrencyMath.symbolFor(currCode),
                            target_currency_code: targetCurr,
                            target_currency_symbol: window.JawasCurrencyMath.symbolFor(targetCurr),
                            exchange_rate: effRate,
                            show_currency_box: currCode !== targetCurr,
                            is_foreign_currency: currCode !== targetCurr,
                            rate_relation_label: window.JawasCurrencyMath.formatRateRelation(rateLabelCurr, effRate, rateMode),
                            amount_original: Number(paymentData.amount_original != null ? paymentData.amount_original : paymentData.amount) || 0,
                            amount_base: Number(paymentData.amount_base != null ? paymentData.amount_base : paymentData.base_amount) || 0,
                            target_amount: targetAmt,
                            invoice_number: paymentData.invoice_number || null,
                            note: paymentData.note || paymentData.notes || '',
                            customer_balance: resolvedBalance,
                            balance_currency_code: targetCurr,
                            print_count: Number(paymentData.print_count) || 0
                        };

                        this.receiptModalOpen = true;
                    },

                    closeReceiptModal: function () {
                        this.receiptModalOpen = false;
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

                    get paymentFormExchangeRate() {
                        var payCurr = String(this.paymentForm.currency_code || 'SAR').toUpperCase();
                        var targetCurr = String(this.paymentForm.target_currency_code || 'SAR').toUpperCase();
                        if (payCurr === 'SAR' && targetCurr === 'YER') {
                            return this.rateForCurrency('YER');
                        }
                        return this.rateForCurrency(payCurr);
                    },

                    get paymentFormBaseAmount() {
                        var amt = Number(this.paymentForm.amount) || 0;
                        if (amt <= 0) {
                            return 0;
                        }
                        var currCode = String(this.paymentForm.currency_code || 'SAR').toUpperCase();
                        return window.JawasCurrencyMath.toSar(
                            amt,
                            currCode,
                            this.rateForCurrency(currCode),
                            this.rateModeForCurrency(currCode)
                        );
                    },

                    get paymentFormTargetAmount() {
                        var amt = Number(this.paymentForm.amount) || 0;
                        if (amt <= 0) {
                            return 0;
                        }
                        var payCurr = String(this.paymentForm.currency_code || 'SAR').toUpperCase();
                        var targetCurr = String(this.paymentForm.target_currency_code || 'SAR').toUpperCase();
                        if (payCurr === targetCurr) {
                            return Math.round(amt * 100) / 100;
                        }
                        var sarAmt = this.paymentFormBaseAmount;
                        if (targetCurr === 'SAR') {
                            return sarAmt;
                        }
                        return window.JawasCurrencyMath.fromSar(
                            sarAmt,
                            'YER',
                            this.rateForCurrency('YER'),
                            this.rateModeForCurrency('YER'),
                            false
                        );
                    },

                    get paymentFormTargetCurrencySymbol() {
                        return window.JawasCurrencyMath.symbolFor(this.paymentForm.target_currency_code || 'SAR');
                    },

                    get paymentFormShowConversionBox() {
                        var payCurr = String(this.paymentForm.currency_code || 'SAR').toUpperCase();
                        var targetCurr = String(this.paymentForm.target_currency_code || 'SAR').toUpperCase();
                        return payCurr !== targetCurr;
                    },

                    get paymentFormRateRelationLabel() {
                        var payCurr = String(this.paymentForm.currency_code || 'SAR').toUpperCase();
                        var targetCurr = String(this.paymentForm.target_currency_code || 'SAR').toUpperCase();
                        var subjectCurr = (payCurr === 'SAR' && targetCurr === 'YER') ? 'YER' : payCurr;
                        return this.formatRateRelation(this.currencyByCode(subjectCurr));
                    },

                    syncPaymentDefaultTarget: function (cust) {
                        var c = cust || this.selectedPaymentCustomer;
                        if (!c) {
                            this.paymentForm.target_currency_code = 'SAR';
                            return;
                        }
                        var balSar = Number(c.current_balance) || 0;
                        var balYer = Number(c.balance_yer) || 0;
                        if (balYer > 0.009 && balSar <= 0.009) {
                            this.paymentForm.target_currency_code = 'YER';
                        } else {
                            this.paymentForm.target_currency_code = 'SAR';
                        }
                    },

                    fillFullPaymentBalance: function () {
                        var cust = this.selectedPaymentCustomer;
                        if (!cust) {
                            return;
                        }
                        var targetCurr = String(this.paymentForm.target_currency_code || 'SAR').toUpperCase();
                        var targetBal = targetCurr === 'YER'
                            ? Math.max(0, Number(cust.balance_yer) || 0)
                            : Math.max(0, Number(cust.current_balance) || 0);
                        if (targetBal <= 0) {
                            this.paymentForm.amount = '';
                            return;
                        }
                        var currCode = String(this.paymentForm.currency_code || 'SAR').toUpperCase();
                        if (currCode === targetCurr) {
                            this.paymentForm.amount = Math.round(targetBal * 100) / 100;
                            return;
                        }
                        var rate = this.rateForCurrency(currCode);
                        var mode = this.rateModeForCurrency(currCode);
                        if (targetCurr === 'YER') {
                            var balAsSar = window.JawasCurrencyMath.toSar(
                                targetBal,
                                'YER',
                                this.rateForCurrency('YER'),
                                this.rateModeForCurrency('YER')
                            );
                            this.paymentForm.amount = currCode === 'SAR'
                                ? balAsSar
                                : window.JawasCurrencyMath.fromSar(balAsSar, currCode, rate, mode, false);
                            return;
                        }
                        this.paymentForm.amount = window.JawasCurrencyMath.fromSar(
                            targetBal,
                            currCode,
                            rate,
                            mode,
                            currCode === 'YER'
                        );
                    },

                    openPaymentModal: function (preselectedCustomerId, preferredTargetCurrency) {
                        if (!this.paymentForm.client_uuid && window.JawasApi) {
                            this.paymentForm.client_uuid = window.JawasApi.generateUuid();
                        }

                        if (preselectedCustomerId !== undefined && preselectedCustomerId !== null && preselectedCustomerId !== '') {
                            this.paymentForm.customer_id = String(preselectedCustomerId);
                        } else if (!this.paymentForm.customer_id || !this.customerByAnyId(this.paymentForm.customer_id)) {
                            var withDebt = this.mergedCustomers.find(function (c) {
                                return (Number(c.current_balance) || 0) > 0 || (Number(c.balance_yer) || 0) > 0;
                            });
                            var fallbackCust = withDebt || this.mergedCustomers[0] || null;
                            this.paymentForm.customer_id = fallbackCust ? String(fallbackCust.id) : '';
                        }

                        if (preferredTargetCurrency === 'SAR' || preferredTargetCurrency === 'YER') {
                            this.paymentForm.target_currency_code = preferredTargetCurrency;
                        } else {
                            this.syncPaymentDefaultTarget();
                        }

                        this.paymentForm.currency_code = this.paymentForm.target_currency_code === 'YER' ? 'YER' : 'YER';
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

                        var amountNum = Math.round((Number(this.paymentForm.amount) || 0) * 100) / 100;
                        if (amountNum <= 0) {
                            this.paymentForm.errorMessage = 'يرجى إدخال مبلغ تحصيل أكبر من صفر.';
                            return;
                        }

                        if (!this.paymentForm.client_uuid) {
                            this.paymentForm.client_uuid = window.JawasApi.generateUuid();
                        }

                        var currCode = String(this.paymentForm.currency_code || 'YER').toUpperCase();
                        var targetCurr = String(this.paymentForm.target_currency_code || 'SAR').toUpperCase();
                        if (targetCurr !== 'SAR' && targetCurr !== 'YER') {
                            targetCurr = 'SAR';
                        }
                        var rate = this.paymentFormExchangeRate;
                        var payRate = this.rateForCurrency(currCode);
                        var mode = this.rateModeForCurrency(currCode);
                        var baseAmount = window.JawasCurrencyMath.toSar(amountNum, currCode, payRate, mode);
                        var targetAmount = this.paymentFormTargetAmount;
                        var cleanNote = String(this.paymentForm.notes || '').trim() || null;
                        var deviceCreatedAt = window.JawasApi.nowTimestamp();
                        var custRef = window.JawasOffline.buildCustomerReference(targetCustomer);
                        var prevTargetBal = targetCurr === 'YER'
                            ? (Number(targetCustomer.balance_yer) || 0)
                            : (Number(targetCustomer.current_balance) || 0);
                        var projectedBalance = Math.round((prevTargetBal - targetAmount) * 100) / 100;

                        var syncPayload = {
                            client_uuid: this.paymentForm.client_uuid,
                            amount: amountNum,
                            paid_amount_original: amountNum,
                            currency_code: currCode,
                            payment_currency_code: currCode,
                            target_currency_code: targetCurr,
                            client_exchange_rate: rate,
                            exchange_rate_used: rate,
                            note: cleanNote,
                            device_created_at: deviceCreatedAt
                        };
                        if (custRef.customer_id) {
                            syncPayload.customer_id = custRef.customer_id;
                        }
                        if (custRef.customer_client_uuid) {
                            syncPayload.customer_client_uuid = custRef.customer_client_uuid;
                        }

                        function finalizePaymentModalReset() {
                            self.paymentForm.client_uuid = window.JawasApi.generateUuid();
                            self.paymentForm.amount = '';
                            self.paymentForm.notes = '';
                            self.paymentForm.currency_code = 'YER';
                            self.paymentForm.target_currency_code = 'SAR';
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

                            var targetSym = window.JawasCurrencyMath.symbolFor(targetCurr);
                            var offlineReceipt = {
                                id: 'offline_' + syncPayload.client_uuid,
                                client_uuid: syncPayload.client_uuid,
                                is_offline: true,
                                receipt_number: shortOfflineRef('OFF-PAY', syncPayload.client_uuid),
                                customer_id: targetCustomer.id,
                                customer_client_uuid: custRef.customer_client_uuid,
                                customer_name: targetCustomer.name,
                                customer_meta: self.customerMetaString(targetCustomer),
                                currency_code: currCode,
                                target_currency_code: targetCurr,
                                exchange_rate: rate,
                                amount_original: amountNum,
                                amount_base: baseAmount,
                                amount_sar: baseAmount,
                                target_amount: targetAmount,
                                note: cleanNote,
                                customer_balance: targetCurr === 'SAR' ? projectedBalance : targetCustomer.current_balance,
                                customer_balance_yer: targetCurr === 'YER' ? projectedBalance : (targetCustomer.balance_yer || 0),
                                print_count: 0,
                                device_created_at: deviceCreatedAt
                            };

                            return window.JawasOffline.enqueue('payment', syncPayload.client_uuid, syncPayload, {
                                title: 'سند قبض — ' + targetCustomer.name + ' (' + formatMoney(targetAmount) + ' ' + targetSym + ')',
                                customer_id: custRef.customer_id,
                                customer_client_uuid: custRef.customer_client_uuid,
                                amount_original: amountNum,
                                currency_code: currCode,
                                target_currency_code: targetCurr,
                                exchange_rate: rate,
                                amount_base: baseAmount,
                                target_amount: targetAmount,
                                note: cleanNote,
                                device_created_at: deviceCreatedAt,
                                receipt: offlineReceipt
                            }).then(function () {
                                self.applyLocalPaymentEffects({
                                    customer_id: custRef.customer_id,
                                    currency_code: currCode,
                                    target_currency_code: targetCurr,
                                    amount_original: amountNum,
                                    amount_base: baseAmount,
                                    target_amount: targetAmount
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
                            amount: amountNum,
                            paid_amount_original: amountNum,
                            currency_code: currCode,
                            payment_currency_code: currCode,
                            target_currency_code: targetCurr,
                            client_exchange_rate: rate,
                            exchange_rate_used: rate,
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

                            self.applyLocalPaymentEffects({
                                customer_id: custRef.customer_id,
                                currency_code: res.data.currency_code || currCode,
                                target_currency_code: res.data.target_currency_code || targetCurr,
                                amount_original: Number(res.data.amount_original) || amountNum,
                                amount_base: Number(res.data.amount_base) || baseAmount,
                                target_amount: Number(res.data.target_amount) || targetAmount,
                                server_customer_balance: res.data.customer_balance_sar != null ? res.data.customer_balance_sar : res.data.customer_balance,
                                server_customer_balance_yer: res.data.customer_balance_yer
                            });

                            finalizePaymentModalReset();
                            window.jawasHaptic(15);
                            window.dispatchEvent(new CustomEvent('jawas:payment-saved', { detail: res.data }));
                            self.notify('تم إصدار سند القبض #' + res.data.receipt_number + ' بنجاح ✓', 'success');
                            self.openPaymentReceipt(res.data, targetCustomer);
                        });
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

                    get totalMarketCreditYer() {
                        return this.mergedCustomers.reduce(function (sum, customer) {
                            var balYer = Number(customer.balance_yer) || 0;
                            return sum + (balYer > 0 ? balYer : 0);
                        }, 0);
                    },

                    get expectedCash() {
                        return this.settlementCycle ? (Number(this.settlementCycle.expected_cash) || 0) : 0;
                    },

                    get expectedCashByCurrency() {
                        var raw = (this.settlementCycle && this.settlementCycle.expected_cash_by_currency) || {};
                        return {
                            YER: Number(raw.YER) || 0,
                            SAR: Number(raw.SAR) || 0,
                            USD: Number(raw.USD) || 0
                        };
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

                    openAddStore: function () {
                        if (!this.newStore.client_uuid && window.JawasApi) {
                            this.newStore.client_uuid = window.JawasApi.generateUuid();
                        }
                        if (this.regions.length === 1) {
                            this.newStore.region_id = String(this.regions[0].id);
                        } else if (this.regions.length > 0) {
                            var selectedValid = this.regions.some(function (r) {
                                return String(r.id) === String(this.newStore.region_id);
                            }, this);
                            if (!this.newStore.region_id || !selectedValid) {
                                var distRegId = this.distributor && this.distributor.region_id ? String(this.distributor.region_id) : '';
                                var distRegAllowed = this.regions.some(function (r) {
                                    return String(r.id) === distRegId;
                                });
                                this.newStore.region_id = distRegAllowed ? distRegId : String(this.regions[0].id);
                            }
                        } else {
                            this.newStore.region_id = '';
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
                                storeBalanceById[Number(sc.id)] = sc;
                            });

                            var hydratedServer = this.apiCustomers
                                .filter(function (c) { return !c.pending_sync; })
                                .map(function (c) {
                                    var matchSc = storeBalanceById[Number(c.id)];
                                    if (matchSc) {
                                        return Object.assign({}, c, {
                                            current_balance: matchSc.current_balance,
                                            balance_yer: matchSc.balance_yer != null ? matchSc.balance_yer : (c.balance_yer || '0.00')
                                        });
                                    }
                                    return c;
                                });

                            return pendingOnly.concat(hydratedServer);
                        },

                        get filteredApiCustomers() {
                            var self = this;
                            var normQ = normalizeArabicText(this.searchQuery || '');

                            return window.sortCustomersArabic(this.combinedCustomers.filter(function (c) {
                                if (self.hasDebtOnly && (Number(c.current_balance) || 0) <= 0 && (Number(c.balance_yer) || 0) <= 0) {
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

                                return {
                                    product_id: p.id,
                                    name: p.name,
                                    sku: skuVal,
                                    code: String(p.code || p.sku || '').trim(),
                                    category_id: categoryId,
                                    category_name: categoryName,
                                    large_unit_name: p.major_unit_name || p.large_unit_name || 'كرتون',
                                    small_unit_name: smallName,
                                    units_per_carton: Number(p.units_per_carton) || 12,
                                    is_carton_only: Boolean(p.is_carton_only) || Number(p.units_per_carton) === 1,
                                    currency_code: String(p.currency_code || 'SAR').toUpperCase(),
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

                            return {
                                product_id: item.id,
                                name: item.name,
                                sku: skuVal,
                                code: String(item.code || item.sku || '').trim(),
                                category_id: categoryId,
                                category_name: categoryName,
                                large_unit_name: 'كرتون',
                                small_unit_name: 'باكت',
                                units_per_carton: Number(item.units_per_carton) || 12,
                                is_carton_only: Boolean(item.is_carton_only) || Number(item.units_per_carton) === 1,
                                currency_code: String(item.currency_code || 'SAR').toUpperCase(),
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
                        invoiceNumber: '',
                        paperTotal: '',
                        productSearch: '',
                        qtyFilter: 'all',
                        selectedCategoryId: 'all',
                        toolbarStickyTop: 108,
                        lines: mapProductsToLines(
                            snap ? snap.products : [],
                            config ? config.items : [],
                            snap ? snap.categories : []
                        ),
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

                        get enteredCount() {
                            var count = 0;
                            for (var i = 0; i < this.lines.length; i++) {
                                if (this.isLineActive(this.lines[i])) {
                                    count++;
                                }
                            }
                            return count;
                        },

                        get custodyCategories() {
                            var seen = {};
                            var cats = [];
                            for (var i = 0; i < this.lines.length; i++) {
                                var l = this.lines[i];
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

                            return this.lines.filter(function (line) {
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

                        clearSearch: function () {
                            this.productSearch = '';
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

                        get custodyCurrencyCode() {
                            var sel = this.selectedLines;
                            if (sel.length === 0) {
                                return 'SAR';
                            }
                            var allYer = sel.every(function (l) {
                                return String(l.currency_code || 'SAR').toUpperCase() === 'YER';
                            });
                            return allYer ? 'YER' : 'SAR';
                        },

                        get custodyCurrencySymbol() {
                            return window.JawasCurrencyMath.symbolFor(this.custodyCurrencyCode);
                        },

                        lineInCustodyCurrency: function (amount, line) {
                            var pCurr = String((line && line.currency_code) || 'SAR').toUpperCase();
                            var cCurr = this.custodyCurrencyCode;
                            if (pCurr === cCurr) {
                                return Number(amount) || 0;
                            }
                            var yerRate = this.$store && this.$store.ui ? this.$store.ui.rateForCurrency('YER') : 530;
                            var yerMode = this.$store && this.$store.ui ? this.$store.ui.rateModeForCurrency('YER') : 'units_per_sar';
                            return window.JawasCurrencyMath.convertBetween(amount, pCurr, cCurr, yerRate, yerMode);
                        },

                        lineTotal: function (line) {
                            var cartons = Math.max(0, parseInt(line.cartons_qty, 10) || 0);
                            var smallUnits = this.isCartonOnlyLine(line) ? 0 : Math.max(0, parseInt(line.small_units_qty, 10) || 0);
                            var cPrice = this.lineInCustodyCurrency(line.carton_price, line);
                            var sPrice = this.lineInCustodyCurrency(line.small_unit_price, line);
                            return Math.round(((cartons * cPrice) + (smallUnits * sPrice)) * 100) / 100;
                        },

                        get selectedLines() {
                            var self = this;
                            return this.lines.filter(function (line) {
                                var cartons = Math.max(0, parseInt(line.cartons_qty, 10) || 0);
                                var smallUnits = self.isCartonOnlyLine(line) ? 0 : Math.max(0, parseInt(line.small_units_qty, 10) || 0);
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
                            this.photoFile = null;
                            this.photoPreview = null;
                            this.photoName = '';
                        },

                        submitCustody: function () {
                            var self = this;
                            this.errorMessage = '';
                            this.lastSubmittedCustody = null;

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

                            var displayItems = this.selectedLines.map(function (line, idx) {
                                var cartons = Math.max(0, parseInt(line.cartons_qty, 10) || 0);
                                var upc = Math.max(1, Number(line.units_per_carton) || 1);
                                var smallUnits = self.isCartonOnlyLine(line) ? 0 : Math.max(0, parseInt(line.small_units_qty, 10) || 0);
                                return {
                                    id: 'offline_citem_' + idx + '_' + line.product_id,
                                    product_id: Number(line.product_id),
                                    product_name: line.name,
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
                                paper_invoice_number: normalizedPaperNumber,
                                currency_code: this.custodyCurrencyCode,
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
                                            paper_invoice_number: normalizedPaperNumber,
                                            currency_code: self.custodyCurrencyCode,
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
                            formData.append('paper_invoice_number', normalizedPaperNumber);
                            formData.append('currency_code', this.custodyCurrencyCode);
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
                                self.loadHistory();
                            });
                        },

                        formatCustodyItemUnits: function (item) {
                            var prod = this.$store.ui.productById(item.product_id);
                            var largeName = (prod && (prod.major_unit_name || prod.large_unit_name)) || 'كرتون';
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
                        loadingInvoices: false,

                        init: function () {
                            var self = this;

                            window.addEventListener('jawas:outbox-synced', function () {
                                self.fetchCycleInvoices();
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

                            if (window.JawasApi && window.JawasApi.getToken()) {
                                this.fetchCycleInvoices();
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
                        selectedCurrency: 'SAR',
                        filterType: '',
                        loadingStatement: false,
                        loadingEntryId: null,
                        apiStatement: null,
                        pendingOutboxEntries: [],
                        pendingOutboxLoaded: false,
                        cachedPaymentsMap: {},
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

                            var initialServerId = this.resolvedServerCustomerId;
                            if (initialServerId && window.JawasApi && typeof window.JawasApi.getCachedCustomerStatement === 'function') {
                                var cachedInit = window.JawasApi.getCachedCustomerStatement(initialServerId);
                                if (cachedInit) {
                                    this.apiStatement = cachedInit;
                                }
                            }

                            var initSarBal = this.balance;
                            var initYerBal = this.balanceYer;
                            var hasYerEntries = Number(this.apiStatement && this.apiStatement.ledgers && this.apiStatement.ledgers.YER && this.apiStatement.ledgers.YER.summary && this.apiStatement.ledgers.YER.summary.entries_count || 0) > 0;
                            if (Math.abs(initSarBal) <= 0.009 && (Math.abs(initYerBal) > 0.009 || hasYerEntries)) {
                                this.selectedCurrency = 'YER';
                            }

                            this.refreshPendingOutboxEntries();

                            window.addEventListener('jawas:outbox-changed', function () {
                                self.refreshPendingOutboxEntries();
                            });

                            window.addEventListener('jawas:payment-saved', function () {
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

                            return window.JawasOffline.getPendingCustomerEntries(serverId, targetUuid).then(function (entries) {
                                self.pendingOutboxEntries = Array.isArray(entries) ? entries : [];
                                self.pendingOutboxLoaded = true;
                                return self.pendingOutboxEntries;
                            });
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
                                if (item.entity_type !== 'invoice' && item.entity_type !== 'payment') {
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
                                    var grand = Number(meta.grand_total_base) || 0;
                                    var paid = Number(meta.paid_amount_base) || 0;
                                    var invCurr = String(p.invoice_currency_code || p.currency_code || meta.currency_code || 'SAR').toUpperCase();
                                    if (invCurr !== 'SAR' && invCurr !== 'YER') {
                                        invCurr = 'SAR';
                                    }
                                    var invSym = invCurr === 'YER' ? 'ر.ي' : 'ر.س';
                                    list.push({
                                        id: 'offline_inv_' + item.client_uuid,
                                        entry_type: 'invoice',
                                        type_label: 'فاتورة مبيعات (محلية)',
                                        reference_id: null,
                                        reference_number: shortOfflineRef('OFF-INV', item.client_uuid),
                                        currency_code: invCurr,
                                        account_currency_code: invCurr,
                                        debit: grand,
                                        credit: paid,
                                        running_balance: null,
                                        note: paid > 0 ? ('مدفوع فوري: ' + formatMoney(paid) + ' ' + invSym) : 'فاتورة آجلة',
                                        created_at: meta.device_created_at || item.created_at,
                                        pending_sync: item.status === 'pending',
                                        sync_failed: item.status === 'failed',
                                        sync_error: item.error_message || null,
                                        offline_receipt: meta.receipt || null
                                    });
                                } else if (item.entity_type === 'payment') {
                                    var amtBase = Number(meta.amount_base) || 0;
                                    var targetCurr = String(p.target_currency_code || meta.target_currency_code || 'SAR').toUpperCase();
                                    if (targetCurr !== 'SAR' && targetCurr !== 'YER') {
                                        targetCurr = 'SAR';
                                    }
                                    var targetAmt = Number(meta.target_amount != null ? meta.target_amount : amtBase) || 0;
                                    list.push({
                                        id: 'offline_pay_' + item.client_uuid,
                                        entry_type: 'payment',
                                        type_label: 'سند قبض (محلي)',
                                        reference_id: null,
                                        reference_number: shortOfflineRef('OFF-PAY', item.client_uuid),
                                        currency_code: p.currency_code || meta.currency_code || 'SAR',
                                        account_currency_code: targetCurr,
                                        debit: 0,
                                        credit: targetAmt,
                                        running_balance: null,
                                        note: meta.note || '',
                                        created_at: meta.device_created_at || item.created_at,
                                        pending_sync: item.status === 'pending',
                                        sync_failed: item.status === 'failed',
                                        sync_error: item.error_message || null,
                                        offline_receipt: meta.receipt || null
                                    });
                                }
                            });

                            return list;
                        },

                        get allPendingInSelectedCurrency() {
                            var targetCurr = this.selectedCurrency;
                            return this.allPendingCustomerEntries.filter(function (entry) {
                                var eCurr = String(entry.account_currency_code || 'SAR').toUpperCase();
                                return eCurr === targetCurr;
                            });
                        },

                        get pendingCustomerEntries() {
                            var self = this;
                            return this.allPendingInSelectedCurrency.filter(function (entry) {
                                if (self.filterType === 'invoice') {
                                    return entry.entry_type === 'invoice';
                                }
                                if (self.filterType === 'payment') {
                                    return entry.entry_type === 'payment';
                                }
                                return true;
                            });
                        },

                        get serverEntries() {
                            var self = this;
                            var ledgerEntries = null;
                            if (this.apiStatement && this.apiStatement.ledgers && this.apiStatement.ledgers[this.selectedCurrency] && Array.isArray(this.apiStatement.ledgers[this.selectedCurrency].entries)) {
                                ledgerEntries = this.apiStatement.ledgers[this.selectedCurrency].entries;
                            } else if (this.apiStatement && Array.isArray(this.apiStatement.entries)) {
                                var summaryCurr = (this.apiStatement.summary && this.apiStatement.summary.currency_code) || 'SAR';
                                ledgerEntries = summaryCurr === this.selectedCurrency ? this.apiStatement.entries : [];
                            } else {
                                ledgerEntries = [];
                            }
                            if (!this.filterType) {
                                return ledgerEntries;
                            }
                            return ledgerEntries.filter(function (e) {
                                return e.entry_type === self.filterType;
                            });
                        },

                        get balance() {
                            if (this.liveCustomer) {
                                return Number(this.liveCustomer.current_balance) || 0;
                            }
                            if (this.apiStatement && this.apiStatement.customer && this.apiStatement.customer.balance_sar != null) {
                                return Number(this.apiStatement.customer.balance_sar) || 0;
                            }
                            if (this.apiStatement && this.apiStatement.summary && (this.apiStatement.summary.currency_code || 'SAR') === 'SAR') {
                                return Number(this.apiStatement.summary.current_balance) || 0;
                            }
                            return 0;
                        },

                        get balanceYer() {
                            if (this.liveCustomer && this.liveCustomer.balance_yer != null) {
                                return Number(this.liveCustomer.balance_yer) || 0;
                            }
                            if (this.apiStatement && this.apiStatement.customer && this.apiStatement.customer.balance_yer != null) {
                                return Number(this.apiStatement.customer.balance_yer) || 0;
                            }
                            if (this.apiStatement && this.apiStatement.ledgers && this.apiStatement.ledgers.YER && this.apiStatement.ledgers.YER.summary) {
                                return Number(this.apiStatement.ledgers.YER.summary.current_balance) || 0;
                            }
                            return 0;
                        },

                        get activeBalance() {
                            return this.selectedCurrency === 'YER' ? this.balanceYer : this.balance;
                        },

                        get activeCurrencySymbol() {
                            return this.selectedCurrency === 'YER' ? 'ر.ي' : 'ر.س';
                        },

                        get showCurrencyTabs() {
                            if (Math.abs(this.balanceYer) > 0.009) {
                                return true;
                            }
                            if (this.apiStatement && this.apiStatement.ledgers && this.apiStatement.ledgers.YER && Number(this.apiStatement.ledgers.YER.summary && this.apiStatement.ledgers.YER.summary.entries_count || 0) > 0) {
                                return true;
                            }
                            return this.allPendingCustomerEntries.some(function (e) {
                                return String(e.account_currency_code || 'SAR').toUpperCase() === 'YER';
                            });
                        },

                        get activeLedgerSummary() {
                            if (this.apiStatement && this.apiStatement.ledgers && this.apiStatement.ledgers[this.selectedCurrency] && this.apiStatement.ledgers[this.selectedCurrency].summary) {
                                return this.apiStatement.ledgers[this.selectedCurrency].summary;
                            }
                            if (this.apiStatement && this.apiStatement.summary && (this.apiStatement.summary.currency_code || 'SAR') === this.selectedCurrency) {
                                return this.apiStatement.summary;
                            }
                            return { total_debit: 0, total_credit: 0, current_balance: 0 };
                        },

                        get totalDebit() {
                            var base = Number(this.activeLedgerSummary.total_debit) || 0;
                            var pendingAdd = this.allPendingInSelectedCurrency.reduce(function (s, e) {
                                return s + (Number(e.debit) || 0);
                            }, 0);
                            return Math.round((base + pendingAdd) * 100) / 100;
                        },

                        get totalCredit() {
                            var base = Number(this.activeLedgerSummary.total_credit) || 0;
                            var pendingAdd = this.allPendingInSelectedCurrency.reduce(function (s, e) {
                                return s + (Number(e.credit) || 0);
                            }, 0);
                            return Math.round((base + pendingAdd) * 100) / 100;
                        },

                        setCurrencyTab: function (currCode) {
                            this.selectedCurrency = currCode === 'YER' ? 'YER' : 'SAR';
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

                            return fetchFn(serverId, {
                                type: this.filterType,
                                per_page: 100
                            }).then(function (res) {
                                self.loadingStatement = false;
                                if (res && res.ok && res.data) {
                                    self.apiStatement = res.data;
                                    if (res.data.customer) {
                                        self.$store.ui.syncCustomerRecord(res.data.customer);
                                    }
                                    var sarCnt = Number(res.data.ledgers && res.data.ledgers.SAR && res.data.ledgers.SAR.summary && res.data.ledgers.SAR.summary.entries_count || 0);
                                    var yerCnt = Number(res.data.ledgers && res.data.ledgers.YER && res.data.ledgers.YER.summary && res.data.ledgers.YER.summary.entries_count || 0);
                                    if (sarCnt === 0 && yerCnt > 0 && Math.abs(self.balance) <= 0.009) {
                                        self.selectedCurrency = 'YER';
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
                                current_balance: this.balance,
                                balance_yer: this.balanceYer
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
                                        currency_code: entry.account_currency_code || entry.currency_code || this.selectedCurrency || 'SAR',
                                        payment_currency_code: null,
                                        exchange_rate: entry.exchange_rate || 1,
                                        grand_total_base: entry.debit || entry.amount_original || 0,
                                        paid_amount_original: 0,
                                        paid_amount_base: 0,
                                        remaining_credit_base: entry.debit || entry.amount_original || 0,
                                        customer_balance: this.selectedCurrency === 'SAR' && entry.running_balance != null ? entry.running_balance : this.balance,
                                        customer_balance_yer: this.selectedCurrency === 'YER' && entry.running_balance != null ? entry.running_balance : this.balanceYer,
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
                                            currency_code: entry.currency_code || 'SAR',
                                            target_currency_code: entry.account_currency_code || self.selectedCurrency || 'SAR',
                                            exchange_rate: entry.exchange_rate || 1,
                                            amount_original: entry.amount_original || entry.credit,
                                            amount_base: entry.credit,
                                            target_amount: entry.credit,
                                            note: entry.note,
                                            customer_balance: self.selectedCurrency === 'SAR' ? entry.running_balance : self.balance,
                                            customer_balance_yer: self.selectedCurrency === 'YER' ? entry.running_balance : self.balanceYer,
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
                                    currency_code: entry.currency_code || 'SAR',
                                    target_currency_code: entry.account_currency_code || this.selectedCurrency || 'SAR',
                                    exchange_rate: entry.exchange_rate || 1,
                                    amount_original: entry.amount_original || entry.credit,
                                    amount_base: entry.credit,
                                    target_amount: entry.credit,
                                    note: entry.note,
                                    customer_balance: this.selectedCurrency === 'SAR' ? entry.running_balance : this.balance,
                                    customer_balance_yer: this.selectedCurrency === 'YER' ? entry.running_balance : this.balanceYer,
                                    print_count: 1,
                                    created_at: entry.created_at
                                }, custSnapshot);
                            }
                        },

                        openNewSaleForCustomer: function () {
                            var key = this.resolvedServerCustomerId || this.requestedCustomerKey;
                            window.location.href = '/app/pos?store=' + encodeURIComponent(String(key));
                        },

                        openPaymentForCustomer: function () {
                            var key = this.resolvedServerCustomerId || this.requestedCustomerKey;
                            this.$store.ui.openPaymentModal(key, this.selectedCurrency);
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
                            var msg =
                                'كشف حساب — شركة جواس\n' +
                                'العميل: ' + this.customerName + '\n' +
                                'الرصيد السعودي: ' + window.JawasBalance.textForCurrency(this.balance, 'SAR');
                            if (Math.abs(this.balanceYer) > 0.009) {
                                msg += '\nالرصيد اليمني: ' + window.JawasBalance.textForCurrency(this.balanceYer, 'YER');
                            }
                            window.open('https://wa.me/' + phone + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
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
                                return {
                                    id: fp.id,
                                    sku: fp.sku || ('SKU-' + fp.id),
                                    name: fp.name,
                                    norm_search: normalizeArabicText((fp.name || '') + ' ' + (fp.sku || '')),
                                    category_id: String(fp.category || 'الكل'),
                                    category_name: fp.category || 'الكل',
                                    available_base_units: availBase,
                                    units_per_carton: Math.max(1, Number(fp.units_per_carton) || 12),
                                    is_carton_only: Boolean(fp.is_carton_only) || Number(fp.units_per_carton) === 1,
                                    currency_code: String(fp.currency_code || 'SAR').toUpperCase(),
                                    stock_badge: fp.stock_badge || 'متوفر',
                                    large_unit_name: fp.major_unit_name || fp.large_unit_name || 'كرتون',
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

                            var activeDiscounts = Array.isArray(p.clearance_discounts)
                                ? p.clearance_discounts.filter(function (d) {
                                    return d && (d.remaining_base_units === undefined || Number(d.remaining_base_units) > 0);
                                })
                                : [];
                            var discount = activeDiscounts.length > 0 ? activeDiscounts[0] : null;
                            var hasEffectiveClearance = Boolean(p.effective_is_clearance_active) && Number(p.effective_clearance_carton_price) > 0;
                            var clearancePriceVal = hasEffectiveClearance
                                ? Number(p.effective_clearance_carton_price)
                                : (discount ? (Number(discount.clearance_carton_price) || 0) : 0);
                            var clearanceScope = hasEffectiveClearance ? (p.clearance_scope || 'global') : (discount ? 'global' : null);
                            var clearanceRemCartons = hasEffectiveClearance
                                ? (p.clearance_remaining_cartons != null ? Number(p.clearance_remaining_cartons) : null)
                                : (discount && discount.remaining_base_units != null ? Math.floor(Number(discount.remaining_base_units) / upc) : null);
                            var hasClearance = (hasEffectiveClearance || Boolean(discount)) && clearancePriceVal > 0 && (clearanceRemCartons === null || clearanceRemCartons > 0);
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
                                is_carton_only: Boolean(p.is_carton_only) || upc === 1,
                                currency_code: String(p.currency_code || 'SAR').toUpperCase(),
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
                                clearance_scope: clearanceScope,
                                clearance_remaining_cartons: clearanceRemCartons,
                                clearance_max_cartons: hasEffectiveClearance && p.clearance_max_cartons != null ? Number(p.clearance_max_cartons) : null,
                                clearance_reason: hasEffectiveClearance ? (p.clearance_reason || '') : '',
                                clearance_remaining_base_units: clearanceRemCartons !== null ? (clearanceRemCartons * upc) : 0,
                                clearance_label: hasClearance
                                    ? ('تطبيق سعر التصفية (' + formatMoney(clearancePriceVal) + ' ر.س / ' + largeName + (clearanceRemCartons !== null ? (' • متبقي ' + clearanceRemCartons) : '') + ')')
                                    : '',
                                is_top_seller: Boolean(topSet[Number(p.id)]),
                                cartons_qty: prevCartons,
                                small_units_qty: prev ? prev.small_units_qty : 0,
                                use_clearance: Boolean(hasClearance && prev && prev.use_clearance && prevCartons > 0 && (clearanceRemCartons === null || prevCartons <= clearanceRemCartons))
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
                        expandedProductId: null,
                        categoryPills: buildPosCategories(snap ? snap.categories : [], config.categories),
                        products: buildPosProducts(
                            snap ? snap.products : [],
                            snap ? snap.van_stocks : [],
                            snap ? snap.categories : [],
                            config.products,
                            null
                        ),
                        invoiceCurrencyCode: 'SAR',
                        currencyCode: 'YER',
                        paymentMode: 'cash',
                        paidAmount: 0,

                        init: function () {
                            var self = this;

                            this.ensureValidSelectedStore();
                            this.syncPaidWithMode();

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

                        get currencyBySelectedCode() {
                            return this.$store.ui.currencyByCode(this.currencyCode);
                        },

                        get selectedCurrencyRate() {
                            return this.$store.ui.rateForCurrency(this.currencyCode);
                        },

                        get selectedCurrencyRateMode() {
                            return this.$store.ui.rateModeForCurrency(this.currencyCode);
                        },

                        get isNonSarCurrency() {
                            return String(this.currencyCode || 'SAR').toUpperCase() !== 'SAR';
                        },

                        get isForeignCurrency() {
                            return this.isNonSarCurrency;
                        },

                        get invoiceCurrencySymbol() {
                            return window.JawasCurrencyMath.symbolFor(this.invoiceCurrencyCode || 'SAR');
                        },

                        get yerConversionRate() {
                            var yerCurr = this.$store.ui.currencyByCode('YER');
                            return yerCurr ? Math.max(0.0001, Number(yerCurr.exchange_rate) || 530) : 530;
                        },

                        get yerConversionRateMode() {
                            var yerCurr = this.$store.ui.currencyByCode('YER');
                            return (yerCurr && yerCurr.rate_mode) ? yerCurr.rate_mode : 'units_per_sar';
                        },

                        get yerSettlementInfo() {
                            if (this.invoiceCurrencyCode === 'YER') {
                                return {
                                    exact_yer: this.cartTotal,
                                    payable_yer: this.cartTotal,
                                    rounding_diff_yer: 0
                                };
                            }
                            return window.JawasCurrencyMath.yerSettlement(this.cartTotal, this.yerConversionRate);
                        },

                        get fullCartInSelectedCurrency() {
                            var payCode = String(this.currencyCode || 'SAR').toUpperCase();
                            var invCode = String(this.invoiceCurrencyCode || 'SAR').toUpperCase();
                            if (payCode === invCode) {
                                return this.cartTotal;
                            }
                            if (invCode === 'SAR') {
                                if (payCode === 'YER') {
                                    return this.yerSettlementInfo.payable_yer;
                                }
                                return window.JawasCurrencyMath.fromSar(
                                    this.cartTotal,
                                    payCode,
                                    this.selectedCurrencyRate,
                                    this.selectedCurrencyRateMode,
                                    false
                                );
                            }
                            // YER invoice being settled in SAR or USD
                            var totalSar = window.JawasCurrencyMath.toSar(
                                this.cartTotal,
                                'YER',
                                this.yerConversionRate,
                                this.yerConversionRateMode
                            );
                            if (payCode === 'SAR') {
                                return totalSar;
                            }
                            return window.JawasCurrencyMath.fromSar(
                                totalSar,
                                payCode,
                                this.selectedCurrencyRate,
                                this.selectedCurrencyRateMode,
                                false
                            );
                        },

                        setInvoiceCurrency: function (invCode) {
                            var nextInv = invCode === 'YER' ? 'YER' : 'SAR';
                            this.invoiceCurrencyCode = nextInv;
                            if (nextInv === 'YER') {
                                this.currencyCode = 'YER';
                            } else if (String(this.currencyCode || 'SAR').toUpperCase() === 'SAR') {
                                this.currencyCode = 'SAR';
                            }
                            this.syncPaidWithMode();
                        },

                        setCurrency: function (code) {
                            this.currencyCode = String(code || 'SAR').toUpperCase();
                            this.syncPaidWithMode();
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

                        exceedsVanStock: function (product) {
                            return this.requestedBaseUnits(product) > (Number(product.available_base_units) || 0);
                        },

                        exceedsClearanceCap: function (product) {
                            if (!product || !product.has_clearance || !product.use_clearance) {
                                return false;
                            }
                            if (product.clearance_remaining_cartons === null || product.clearance_remaining_cartons === undefined) {
                                return false;
                            }
                            return this.cartonsQty(product) > Number(product.clearance_remaining_cartons);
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

                        productPriceInInvoiceCurrency: function (rawAmount, product) {
                            var pCurr = String((product && product.currency_code) || 'SAR').toUpperCase();
                            var iCurr = String(this.invoiceCurrencyCode || 'SAR').toUpperCase();
                            if (pCurr === iCurr) {
                                return Math.round((Number(rawAmount) || 0) * 100) / 100;
                            }
                            return window.JawasCurrencyMath.convertBetween(
                                rawAmount,
                                pCurr,
                                iCurr,
                                this.yerConversionRate,
                                this.yerConversionRateMode
                            );
                        },

                        standardCartonPrice: function (product) {
                            return this.productPriceInInvoiceCurrency(product ? product.carton_price : 0, product);
                        },

                        effectiveCartonPrice: function (product) {
                            if (product && product.has_clearance && product.use_clearance && this.cartonsQty(product) > 0) {
                                return this.productPriceInInvoiceCurrency(product.clearance_price, product);
                            }
                            return this.standardCartonPrice(product);
                        },

                        effectiveSmallUnitPrice: function (product) {
                            return this.productPriceInInvoiceCurrency(product ? product.small_unit_price : 0, product);
                        },

                        effectiveClearanceDisplayPrice: function (product) {
                            return this.productPriceInInvoiceCurrency(product ? product.clearance_price : 0, product);
                        },

                        lineStandardSubtotal: function (product) {
                            var cStd = this.cartonsQty(product) * this.standardCartonPrice(product);
                            var sStd = this.smallUnitsQty(product) * this.effectiveSmallUnitPrice(product);
                            return Math.round((cStd + sStd) * 100) / 100;
                        },

                        lineDiscountAmount: function (product) {
                            if (!product.has_clearance || !product.use_clearance || this.cartonsQty(product) <= 0) {
                                return 0;
                            }
                            var perCartonSave = Math.max(0, this.standardCartonPrice(product) - this.effectiveCartonPrice(product));
                            return Math.round((this.cartonsQty(product) * perCartonSave) * 100) / 100;
                        },

                        lineTotal: function (product) {
                            var cTotal = this.cartonsQty(product) * this.effectiveCartonPrice(product);
                            var sTotal = this.smallUnitsQty(product) * this.effectiveSmallUnitPrice(product);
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
                            if (this.isCartonOnlyProduct(product)) {
                                product.small_units_qty = 0;
                                return;
                            }
                            if (!this.canIncrementSmall(product)) {
                                this.$store.ui.notify('الكمية المطلوبة تتجاوز مخزون السيارة المتاح (' + product.stock_badge + ')', 'warning');
                                return;
                            }
                            product.small_units_qty = this.smallUnitsQty(product) + 1;
                            this.syncPaidWithMode();
                        },

                        decrementSmall: function (product) {
                            if (this.isCartonOnlyProduct(product)) {
                                product.small_units_qty = 0;
                                return;
                            }
                            product.small_units_qty = Math.max(0, this.smallUnitsQty(product) - 1);
                            this.syncPaidWithMode();
                        },

                        onSmallInput: function (product) {
                            if (this.isCartonOnlyProduct(product)) {
                                product.small_units_qty = 0;
                                this.syncPaidWithMode();
                                return;
                            }
                            product.small_units_qty = Math.max(0, parseInt(toWesternDigits(product.small_units_qty), 10) || 0);
                            this.syncPaidWithMode();
                        },

                        clearProductSelection: function (product) {
                            product.cartons_qty = 0;
                            product.small_units_qty = 0;
                            product.use_clearance = false;
                            this.syncPaidWithMode();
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
                            if (this.quickTab === 'cart') {
                                this.quickTab = 'all';
                            }
                            this.checkoutUuid = window.JawasApi.generateUuid();
                            this.paymentMode = 'cash';
                            this.currencyCode = 'YER';
                            this.paidAmount = 0;
                        },

                        toggleClearance: function (product) {
                            if (!product.has_clearance) {
                                return;
                            }
                            var qty = this.cartonsQty(product);
                            if (qty <= 0) {
                                product.use_clearance = false;
                                this.$store.ui.notify('سعر التصفية يطبق على الـ' + (product.large_unit_name || 'كرتون') + ' فقط — أضف وحدة واحدة على الأقل أولاً.', 'warning');
                                return;
                            }
                            if (!product.use_clearance && product.clearance_remaining_cartons != null && qty > Number(product.clearance_remaining_cartons)) {
                                this.$store.ui.notify('الحد المتاح للتصفية هو ' + product.clearance_remaining_cartons + ' ' + (product.large_unit_name || 'كرتون') + ' فقط.', 'warning');
                                return;
                            }
                            product.use_clearance = !product.use_clearance;
                            this.syncPaidWithMode();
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

                        get cartSubtotal() {
                            var self = this;
                            return this.products.reduce(function (sum, p) {
                                return Math.round((sum + self.lineStandardSubtotal(p)) * 100) / 100;
                            }, 0);
                        },

                        get cartDiscountTotal() {
                            var self = this;
                            return this.products.reduce(function (sum, p) {
                                return Math.round((sum + self.lineDiscountAmount(p)) * 100) / 100;
                            }, 0);
                        },

                        get cartHasConvertedSarItems() {
                            if (this.invoiceCurrencyCode !== 'YER') {
                                return false;
                            }
                            return this.selectedProducts.some(function (p) {
                                return String((p && p.currency_code) || 'SAR').toUpperCase() === 'SAR';
                            });
                        },

                        get cartRawTotal() {
                            var self = this;
                            return this.products.reduce(function (sum, product) {
                                return Math.round((sum + self.lineTotal(product)) * 100) / 100;
                            }, 0);
                        },

                        get cartTotal() {
                            if (this.cartHasConvertedSarItems) {
                                return window.JawasCurrencyMath.roundYerHalfDownTo100(this.cartRawTotal);
                            }
                            return this.cartRawTotal;
                        },

                        get cartConversionRoundingDiffYer() {
                            if (!this.cartHasConvertedSarItems) {
                                return 0;
                            }
                            return Math.round((this.cartTotal - this.cartRawTotal) * 100) / 100;
                        },

                        get paidCashSar() {
                            var rawPaid = Math.max(0, Number(this.paidAmount) || 0);
                            if (rawPaid <= 0) {
                                return 0;
                            }
                            var code = String(this.currencyCode || 'SAR').toUpperCase();
                            if (this.invoiceCurrencyCode === 'SAR' && code === 'YER' && this.cartTotal > 0 && Math.abs(rawPaid - this.yerSettlementInfo.payable_yer) <= 0.01) {
                                return this.cartTotal;
                            }
                            return window.JawasCurrencyMath.toSar(
                                rawPaid,
                                code,
                                this.selectedCurrencyRate,
                                this.selectedCurrencyRateMode
                            );
                        },

                        get paidBaseAmount() {
                            var rawPaid = Math.max(0, Number(this.paidAmount) || 0);
                            if (rawPaid <= 0) {
                                return 0;
                            }
                            var code = String(this.currencyCode || 'SAR').toUpperCase();
                            var invCode = String(this.invoiceCurrencyCode || 'SAR').toUpperCase();
                            if (code === invCode) {
                                return Math.round(rawPaid * 100) / 100;
                            }
                            if (invCode === 'SAR') {
                                return this.paidCashSar;
                            }
                            // YER invoice paid in SAR/USD
                            var sarPaid = this.paidCashSar;
                            var yerPaid = window.JawasCurrencyMath.fromSar(
                                sarPaid,
                                'YER',
                                this.yerConversionRate,
                                this.yerConversionRateMode,
                                false
                            );
                            if (this.cartTotal > 0 && (Math.abs(yerPaid - this.cartTotal) <= 0.01 || Math.abs(rawPaid - this.fullCartInSelectedCurrency) <= 0.01)) {
                                return this.cartTotal;
                            }
                            return yerPaid;
                        },

                        get exceedsGrandTotal() {
                            return (this.paidBaseAmount - this.cartTotal) > 0.01;
                        },

                        get selectedPayDiffersFromInvoice() {
                            return String(this.currencyCode || 'SAR').toUpperCase() !== String(this.invoiceCurrencyCode || 'SAR').toUpperCase();
                        },

                        get effectiveRateRelationLabel() {
                            var payCode = String(this.currencyCode || 'SAR').toUpperCase();
                            var invCode = String(this.invoiceCurrencyCode || 'SAR').toUpperCase();
                            var subjectCode = (invCode === 'YER' && payCode === 'SAR') ? 'YER' : payCode;
                            return this.$store.ui.formatRateRelation(this.$store.ui.currencyByCode(subjectCode));
                        },

                        syncPaidWithMode: function () {
                            if (this.paymentMode === 'cash') {
                                this.paidAmount = this.fullCartInSelectedCurrency;
                            } else if (this.paymentMode === 'credit') {
                                this.paidAmount = 0;
                            }
                        },

                        setPaymentMode: function (mode) {
                            this.paymentMode = mode;
                            if (mode === 'cash') {
                                this.paidAmount = this.fullCartInSelectedCurrency;
                            } else if (mode === 'credit') {
                                this.paidAmount = 0;
                            }
                        },

                        onPaidInput: function () {
                            var rawPaid = Math.max(0, Number(this.paidAmount) || 0);
                            var code = String(this.currencyCode || 'SAR').toUpperCase();
                            var invCode = String(this.invoiceCurrencyCode || 'SAR').toUpperCase();
                            var paidBase = this.paidBaseAmount;
                            if (paidBase <= 0 && this.cartTotal > 0) {
                                this.paymentMode = 'credit';
                            } else if (
                                this.cartTotal > 0
                                && ((invCode === 'SAR' && code === 'YER' && Math.abs(rawPaid - this.yerSettlementInfo.payable_yer) <= 0.01) || Math.abs(paidBase - this.cartTotal) < 0.01)
                            ) {
                                this.paymentMode = 'cash';
                            } else {
                                this.paymentMode = 'partial';
                            }
                        },

                        get remainingCredit() {
                            var rem = Math.round((this.cartTotal - this.paidBaseAmount) * 100) / 100;
                            return rem < 0.01 ? 0 : rem;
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

                            if (this.selectedItemsCount === 0 || this.cartTotal <= 0) {
                                this.$store.ui.notify('السلة فارغة — يرجى تحديد كمية لصنف واحد على الأقل.', 'warning');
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

                            if (this.exceedsGrandTotal) {
                                this.$store.ui.notify('المبلغ المدفوع يتجاوز إجمالي الفاتورة — لتسجيل دفعة إضافية استخدم سند قبض مستقل.', 'danger');
                                return;
                            }

                            if (!this.checkoutUuid) {
                                this.checkoutUuid = window.JawasApi.generateUuid();
                            }

                            var currentUuid = this.checkoutUuid;
                            var deviceCreatedAt = window.JawasApi.nowTimestamp();
                            var custRef = window.JawasOffline.buildCustomerReference(targetStore);
                            var invCurr = String(this.invoiceCurrencyCode || 'SAR').toUpperCase();
                            if (invCurr !== 'SAR' && invCurr !== 'YER') {
                                invCurr = 'SAR';
                            }
                            var invSym = window.JawasCurrencyMath.symbolFor(invCurr);
                            var currCode = String(this.currencyCode || invCurr).toUpperCase();
                            var rate = (invCurr === 'YER' && currCode === 'SAR') ? this.yerConversionRate : this.selectedCurrencyRate;
                            var paidOrig = Math.max(0, Math.round((Number(this.paidAmount) || 0) * 100) / 100);
                            var paidBase = this.paidBaseAmount;
                            var paidCashSarVal = this.paidCashSar;
                            var grandBase = this.cartTotal;
                            var subtotalBase = this.cartSubtotal;
                            var discountBase = this.cartDiscountTotal;
                            var remainingBase = this.remainingCredit;
                            var resolvedPaymentType = paidBase <= 0 ? 'credit' : (remainingBase < 0.01 ? 'cash' : 'partial');
                            var effectivePayCurr = resolvedPaymentType === 'credit' ? null : currCode;
                            var effectiveRateUsed = resolvedPaymentType === 'credit'
                                ? (this.cartHasConvertedSarItems ? this.yerConversionRate : null)
                                : rate;
                            var roundingDiffYer = (invCurr === 'SAR' && resolvedPaymentType === 'cash' && effectivePayCurr === 'YER')
                                ? this.yerSettlementInfo.rounding_diff_yer
                                : this.cartConversionRoundingDiffYer;

                            var apiItems = this.selectedProducts.map(function (p) {
                                return {
                                    product_id: Number(p.id),
                                    cartons_qty: self.cartonsQty(p),
                                    small_units_qty: self.smallUnitsQty(p),
                                    apply_clearance: Boolean(p.has_clearance && p.use_clearance && self.cartonsQty(p) > 0)
                                };
                            });

                            var effectLines = this.selectedProducts.map(function (p) {
                                return {
                                    product_id: Number(p.id),
                                    product_name: p.name,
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
                                    is_clearance: Boolean(p.has_clearance && p.use_clearance && self.cartonsQty(p) > 0),
                                    discount_amount_base: self.lineDiscountAmount(p),
                                    line_total_base: self.lineTotal(p)
                                };
                            });

                            var syncPayload = {
                                client_uuid: currentUuid,
                                items: apiItems,
                                paid_amount: resolvedPaymentType === 'credit' ? 0 : paidOrig,
                                paid_amount_original: resolvedPaymentType === 'credit' ? 0 : paidOrig,
                                currency_code: invCurr,
                                invoice_currency_code: invCurr,
                                payment_currency_code: effectivePayCurr,
                                client_exchange_rate: effectiveRateUsed || 1,
                                exchange_rate_used: effectiveRateUsed,
                                device_created_at: deviceCreatedAt
                            };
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

                                var prevTargetBal = invCurr === 'YER'
                                    ? Number(targetStore.balance_yer || 0)
                                    : Number(targetStore.current_balance || targetStore.balance || 0);
                                var projectedBalance = Math.round((prevTargetBal + remainingBase) * 100) / 100;
                                var offlineReceipt = {
                                    id: 'offline_' + currentUuid,
                                    client_uuid: currentUuid,
                                    is_offline: true,
                                    invoice_number: shortOfflineRef('OFF-INV', currentUuid),
                                    customer_id: targetStore.id,
                                    customer_client_uuid: custRef.customer_client_uuid,
                                    customer_name: targetStore.name,
                                    customer_meta: self.$store.ui.customerMetaString(targetStore),
                                    payment_type: resolvedPaymentType,
                                    currency_code: invCurr,
                                    payment_currency_code: effectivePayCurr,
                                    exchange_rate: effectiveRateUsed || 1,
                                    exchange_rate_used: effectiveRateUsed,
                                    rounding_diff_yer: roundingDiffYer,
                                    subtotal_base: subtotalBase,
                                    discount_total_base: discountBase,
                                    grand_total_base: grandBase,
                                    paid_amount_original: resolvedPaymentType === 'credit' ? 0 : paidOrig,
                                    paid_amount_base: paidBase,
                                    remaining_credit_base: remainingBase,
                                    customer_balance: invCurr === 'SAR' ? projectedBalance : targetStore.current_balance,
                                    customer_balance_yer: invCurr === 'YER' ? projectedBalance : (targetStore.balance_yer || 0),
                                    print_count: 0,
                                    device_created_at: deviceCreatedAt,
                                    items: effectLines
                                };

                                return window.JawasOffline.enqueue('invoice', currentUuid, syncPayload, {
                                    title: 'فاتورة مبيعات — ' + targetStore.name + ' (' + formatMoney(grandBase) + ' ' + invSym + ')',
                                    customer_id: custRef.customer_id,
                                    customer_client_uuid: custRef.customer_client_uuid,
                                    customer_name: targetStore.name,
                                    currency_code: invCurr,
                                    payment_type: resolvedPaymentType,
                                    payment_currency_code: effectivePayCurr,
                                    paid_amount_original: resolvedPaymentType === 'credit' ? 0 : paidOrig,
                                    rounding_diff_yer: roundingDiffYer,
                                    grand_total_base: grandBase,
                                    paid_amount_base: paidBase,
                                    remaining_credit_base: remainingBase,
                                    device_created_at: deviceCreatedAt,
                                    receipt: offlineReceipt
                                }).then(function () {
                                    self.submitting = false;
                                    self.$store.ui.applyLocalInvoiceEffects({
                                        customer_id: custRef.customer_id,
                                        currency_code: invCurr,
                                        payment_currency_code: effectivePayCurr,
                                        paid_amount_original: resolvedPaymentType === 'credit' ? 0 : paidOrig,
                                        paid_amount_base: paidBase,
                                        paid_cash_sar: paidCashSarVal,
                                        grand_total_base: grandBase,
                                        remaining_credit_base: remainingBase,
                                        lines: effectLines
                                    });
                                    self.$store.ui.reloadOutbox();
                                    window.jawasHaptic(15);
                                    self.resetCart();
                                    self.$store.ui.openInvoiceReceipt(offlineReceipt, targetStore);

                                    if (triggerImmediateBatchSync && self.$store.ui.isOnline) {
                                        window.JawasOffline.syncOutbox();
                                        self.$store.ui.notify('تم حفظ فاتورة المبيعات ومزامنتها مع البقالة الجديدة ✓', 'success');
                                    } else {
                                        self.$store.ui.notify('تم حفظ فاتورة المبيعات محلياً — ستتم المزامنة تلقائياً عند عودة الإنترنت', 'warning');
                                    }
                                });
                            }

                            this.submitting = true;

                            if (!this.$store.ui.isOnline || custRef.is_offline_customer) {
                                queueInvoiceOffline(custRef.is_offline_customer && this.$store.ui.isOnline);
                                return;
                            }

                            window.JawasApi.createInvoice({
                                client_uuid: currentUuid,
                                customer_id: custRef.customer_id,
                                items: apiItems,
                                paid_amount: resolvedPaymentType === 'credit' ? 0 : paidOrig,
                                paid_amount_original: resolvedPaymentType === 'credit' ? 0 : paidOrig,
                                currency_code: invCurr,
                                invoice_currency_code: invCurr,
                                payment_currency_code: effectivePayCurr,
                                client_exchange_rate: effectiveRateUsed || 1,
                                exchange_rate_used: effectiveRateUsed,
                                device_created_at: deviceCreatedAt
                            }).then(function (res) {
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

                                self.$store.ui.applyLocalInvoiceEffects({
                                    customer_id: custRef.customer_id,
                                    currency_code: res.data.currency_code || invCurr,
                                    payment_currency_code: res.data.payment_currency_code || effectivePayCurr,
                                    paid_amount_original: Number(res.data.paid_amount_original) || (resolvedPaymentType === 'credit' ? 0 : paidOrig),
                                    paid_amount_base: Number(res.data.paid_amount_base) || paidBase,
                                    paid_cash_sar: paidCashSarVal,
                                    grand_total_base: Number(res.data.grand_total_base) || grandBase,
                                    remaining_credit_base: Number(res.data.remaining_credit_base) || remainingBase,
                                    server_customer_balance: res.data.customer_balance_sar != null ? res.data.customer_balance_sar : res.data.customer_balance,
                                    server_customer_balance_yer: res.data.customer_balance_yer,
                                    lines: effectLines
                                });

                                self.resetCart();
                                window.jawasHaptic(15);
                                self.$store.ui.notify('تم إصدار فاتورة المبيعات #' + res.data.invoice_number + ' بنجاح ✓', 'success');
                                self.$store.ui.openInvoiceReceipt(res.data, targetStore);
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
