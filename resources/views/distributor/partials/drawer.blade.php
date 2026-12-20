{{-- Screen 2: Slide-out Navigation Drawer --}}
<div
    x-cloak
    x-show="$store.ui.drawerOpen"
    class="fixed inset-0 z-40"
    aria-modal="true"
    role="dialog"
>
    {{-- Backdrop Scrim --}}
    <div
        x-show="$store.ui.drawerOpen"
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="$store.ui.drawerOpen = false"
        class="fixed inset-0 bg-black/50"
    ></div>

    {{-- Drawer Panel (Slides from Right for Arabic RTL) --}}
    <aside
        x-show="$store.ui.drawerOpen"
        x-transition:enter="transition ease-out duration-250 transform"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        class="fixed top-0 right-0 bottom-0 w-[316px] z-40 bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-container dark:text-dark-on-surface-container shadow-2xl flex flex-col overflow-y-auto"
    >
        {{-- Top Rounded Header --}}
        <div class="jawas-safe-header bg-brand-header text-on-brand-header rounded-b-xl p-4 pb-5 shadow-md">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-white/10 border border-white/20 flex items-center justify-center shadow-sm shrink-0 overflow-hidden">
                        <img src="{{ asset('assets/icons/jawas-logo.svg') }}" alt="شعار شركة جواس" class="w-11 h-11 object-cover">
                    </div>
                    <div>
                        <h2 class="text-base font-bold leading-tight">شركة جواس</h2>
                        <p class="text-xs text-emerald-100/90 mt-0.5">نظام الموزعين والعهدة</p>
                    </div>
                </div>

                <div class="flex items-center gap-1">
                    {{-- Adaptive Theme Toggle --}}
                    <button
                        type="button"
                        @click="$store.ui.toggleTheme()"
                        class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition"
                        title="تبديل المظهر"
                    >
                        <svg x-show="!$store.ui.isDark" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                        </svg>
                        <svg x-show="$store.ui.isDark" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="4" />
                            <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        @click="$store.ui.drawerOpen = false"
                        class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition"
                        aria-label="إغلاق القائمة"
                    >
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Live Distributor Pill Card --}}
            <div class="bg-white/12 border border-white/15 rounded-xl px-3.5 py-2.5 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-white truncate" x-text="$store.ui.distributorName">
                            {{ $distributor['name'] ?? 'أحمد باوزير' }}
                        </div>
                        <div class="flex items-center gap-1.5 text-xs text-emerald-100 mt-0.5">
                            <span
                                class="w-2 h-2 rounded-full inline-block"
                                :class="$store.ui.isOnline ? 'bg-success animate-pulse' : 'bg-warning'"
                            ></span>
                            <span>آخر تحديث: <span x-text="$store.ui.lastSyncTime">الآن</span></span>
                        </div>
                    </div>

                    <span
                        class="text-[11px] font-extrabold px-2.5 py-0.5 rounded-full shrink-0"
                        :class="$store.ui.hasOpenCycle ? 'bg-success text-on-success' : 'bg-warning text-on-warning'"
                        x-text="$store.ui.hasOpenCycle ? 'الدورة مفتوحة' : 'لا توجد دورة'"
                    >
                        الدورة مفتوحة
                    </span>
                </div>

                <div
                    x-cloak
                    x-show="$store.ui.cycleCashBoxes.length > 0"
                    class="flex flex-wrap gap-1 pt-1 border-t border-white/15"
                >
                    <template x-for="box in $store.ui.cycleCashBoxes" :key="'dbox-' + box.currency_code">
                        <span
                            class="px-2 py-0.5 rounded-md text-[10px] font-extrabold tabular-nums"
                            :class="Number(box.expected_amount) < 0 ? 'bg-danger/80 text-white' : 'bg-white/15 text-white'"
                        >
                            <span>صندوق:</span>
                            <span x-text="(Number(box.expected_amount) < 0 ? '-' : '') + $store.ui.formatMoney(Math.abs(Number(box.expected_amount) || 0)) + ' ' + $store.ui.currencySymbol(box.currency_code)"></span>
                        </span>
                    </template>
                </div>

                <button
                    type="button"
                    x-cloak
                    x-show="$store.ui.outboxTotalCount > 0"
                    @click="$store.ui.drawerOpen = false; $store.ui.handleOutboxBadgeTap()"
                    class="w-full px-2.5 py-1.5 rounded-lg text-xs font-extrabold flex items-center justify-between transition"
                    :class="$store.ui.outboxFailedCount > 0 ? 'bg-danger text-white' : 'bg-warning text-on-warning'"
                >
                    <span>بانتظار المزامنة: <span class="tabular-nums" x-text="$store.ui.outboxTotalCount">0</span></span>
                    <span class="underline text-[11px]">مراجعة / إرسال</span>
                </button>
            </div>
        </div>

        {{-- Navigation Links --}}
        <div class="flex-1 px-3 py-4 space-y-5">
            {{-- Section 1: الإجراءات الرئيسية --}}
            <div>
                <div class="px-3 mb-2 text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    الإجراءات الرئيسية
                </div>
                <nav class="space-y-1">
                    {{-- الرئيسية / العملاء --}}
                    <a
                        href="{{ route('distributor.home') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold hover:bg-light-surface-container-high dark:hover:bg-dark-surface-container-high transition"
                    >
                        <span class="w-9 h-9 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-primary dark:text-dark-success-text flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10" />
                            </svg>
                        </span>
                        <span class="flex-1">دفتر البقالات والعملاء</span>
                    </a>

                    {{-- 1. استلام عهدة (بضاعة جديدة) --}}
                    <a
                        href="{{ route('distributor.custody') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold hover:bg-light-surface-container-high dark:hover:bg-dark-surface-container-high transition"
                    >
                        <span class="w-9 h-9 rounded-lg bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                        </span>
                        <span class="flex-1">استلام عهدة (بضاعة جديدة)</span>
                    </a>

                    {{-- 2. جرد السيارة (المتبقي) --}}
                    <a
                        href="{{ route('distributor.inventory') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold hover:bg-light-surface-container-high dark:hover:bg-dark-surface-container-high transition"
                    >
                        <span class="w-9 h-9 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-primary dark:text-dark-success-text flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10h2m8 0h2m4 0h2v-5l-3-4h-3v9" />
                            </svg>
                        </span>
                        <span class="flex-1">جرد السيارة (المتبقي)</span>
                    </a>

                    {{-- 3. فواتير الفترة الحالية --}}
                    <a
                        href="{{ route('distributor.inventory', ['tab' => 'invoices']) }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold hover:bg-light-surface-container-high dark:hover:bg-dark-surface-container-high transition"
                    >
                        <span class="w-9 h-9 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5l-3-2-3 2-3-2-3 2V5a2 2 0 012-2h10a2 2 0 012 2v16z" />
                            </svg>
                        </span>
                        <span class="flex-1">فواتير المبيعات (الدورة الحالية)</span>
                    </a>

                    {{-- مرتجعات المبيعات --}}
                    <a
                        href="{{ route('distributor.inventory', ['tab' => 'returns']) }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold hover:bg-light-surface-container-high dark:hover:bg-dark-surface-container-high transition"
                    >
                        <span class="w-9 h-9 rounded-lg bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                            </svg>
                        </span>
                        <span class="flex-1">مرتجعات المبيعات</span>
                        <span
                            x-cloak
                            x-show="$store.ui.cycleReturnsCount > 0"
                            class="px-2 py-0.5 rounded-full bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text text-[11px] font-extrabold tabular-nums"
                            x-text="$store.ui.cycleReturnsCount"
                        ></span>
                    </a>

                    {{-- 4. تحديث البيانات الآن --}}
                    <button
                        type="button"
                        @click="$store.ui.refreshData(false)"
                        :disabled="$store.ui.syncing"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-right hover:bg-light-surface-container-high dark:hover:bg-dark-surface-container-high transition disabled:opacity-60"
                    >
                        <span class="w-9 h-9 rounded-lg bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text flex items-center justify-center shrink-0">
                            <svg :class="$store.ui.syncing ? 'animate-spin' : ''" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                        </span>
                        <span class="flex-1" x-text="$store.ui.syncing ? 'جاري تحديث البيانات...' : 'تحديث البيانات'">تحديث البيانات</span>
                    </button>
                </nav>
            </div>

            <div
                x-cloak
                x-show="$store.ui.canInstallApp"
                class="jawas-install-card space-y-2.5"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <img src="{{ asset('assets/icons/icon-192.png') }}" alt="جواس" class="w-9 h-9 rounded-xl shadow-xs shrink-0">
                        <div class="min-w-0">
                            <div class="text-xs font-extrabold text-light-on-surface dark:text-dark-on-surface">
                                ثبّت تطبيق جواس على جهازك
                            </div>
                            <div class="text-[11px] font-semibold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                                تشغيل أسرع بملء الشاشة وبدون شريط المتصفح
                            </div>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="$store.ui.dismissInstallBanner()"
                        class="w-6 h-6 rounded-lg bg-black/5 dark:bg-white/10 text-light-on-surface-variant dark:text-dark-on-surface-variant text-xs font-extrabold flex items-center justify-center shrink-0"
                        aria-label="إخفاء"
                    >
                        ×
                    </button>
                </div>
                <button
                    type="button"
                    @click="$store.ui.promptInstall()"
                    class="jawas-tap w-full h-9 rounded-xl bg-primary text-on-primary text-xs font-extrabold flex items-center justify-center gap-1.5 shadow-xs"
                >
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
                    </svg>
                    <span>تثبيت الآن</span>
                </button>
            </div>

            <div class="border-t border-light-outline-variant dark:border-dark-outline"></div>

            {{-- Section 2: إدارة البيانات --}}
            <div>
                <div class="px-3 mb-2 text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    إدارة البيانات
                </div>
                <nav class="space-y-1">
                    {{-- إعدادات طابعة البلوتوث (RawBT) --}}
                    <button
                        type="button"
                        @click="$store.ui.drawerOpen = false; $store.ui.notify('طابعة البلوتوث (RawBT) جاهزة للطباعة الحرارية 80mm ✓', 'success')"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-right hover:bg-light-surface-container-high dark:hover:bg-dark-surface-container-high transition"
                    >
                        <span class="w-9 h-9 rounded-lg bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-container-high dark:text-dark-on-surface-container-high flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.5 6.5l11 11L12 23V1l5.5 5.5-11 11" />
                            </svg>
                        </span>
                        <span class="flex-1">إعدادات طابعة البلوتوث (RawBT)</span>
                    </button>

                    {{-- تسجيل الخروج (Live API Logout) --}}
                    <button
                        type="button"
                        @click="$store.ui.logout()"
                        :disabled="$store.ui.loggingOut"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-right text-light-danger-text dark:text-dark-danger-text hover:bg-light-danger-bg dark:hover:bg-dark-danger-bg transition disabled:opacity-60"
                    >
                        <span class="w-9 h-9 rounded-lg bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </span>
                        <span class="flex-1" x-text="$store.ui.loggingOut ? 'جاري تسجيل الخروج...' : 'تسجيل الخروج'">تسجيل الخروج</span>
                    </button>
                </nav>
            </div>
        </div>

        {{-- Drawer Footer --}}
        <div class="p-4 border-t border-light-outline-variant dark:border-dark-outline text-center text-xs font-medium text-light-on-surface-variant dark:text-dark-on-surface-variant">
            شركة جواس • v1.0.0 PWA
        </div>
    </aside>
</div>
