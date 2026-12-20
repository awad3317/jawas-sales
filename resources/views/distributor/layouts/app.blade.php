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
    <link rel="stylesheet" href="{{ asset('assets/css/distributor-overrides.css') }}?v=32">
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
    <script defer src="{{ asset('js/jawas-distributor-app.js') }}?v=32"></script>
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

    </script>
</body>
</html>
