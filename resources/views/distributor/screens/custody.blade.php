@extends('distributor.layouts.app')

@section('title', 'استلام بضاعة (عهدة جديدة) — شركة جواس')

@section('content')
<div
    x-data="custodyScreen(@js([
        'paperInvoice' => $paperInvoice,
        'items' => $items,
    ]))"
    class="flex-1 flex flex-col min-h-screen"
>
    {{-- Top Bar + Segmented Tabs (New Custody vs Custody History) --}}
    <header class="jawas-safe-header sticky top-0 z-30 bg-brand-header text-on-brand-header px-4 pt-3.5 pb-3 shadow-md space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-3 min-w-0">
                <a
                    href="{{ route('distributor.home') }}"
                    class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center shrink-0 transition"
                    aria-label="رجوع"
                >
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7" />
                    </svg>
                </a>
                <div class="min-w-0">
                    <h1 class="text-base font-extrabold leading-tight truncate">استلام بضاعة (عهدة جديدة)</h1>
                    <p class="text-[11px] text-emerald-100/85 mt-0.5 truncate">مطابقة الفاتورة الورقية بالكرتون والوحدة الصغرى</p>
                </div>
            </div>

            <button
                type="button"
                x-cloak
                x-show="$store.ui.outboxTotalCount > 0"
                @click="$store.ui.handleOutboxBadgeTap()"
                class="px-2.5 py-1 rounded-xl text-[11px] font-extrabold shrink-0 tabular-nums transition"
                :class="$store.ui.outboxFailedCount > 0 ? 'bg-danger text-white' : 'bg-warning text-on-warning'"
            >
                بانتظار المزامنة: <span x-text="$store.ui.outboxTotalCount">0</span>
            </button>
        </div>

        <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-black/20">
            <button
                type="button"
                @click="activeTab = 'receive'"
                :class="activeTab === 'receive'
                    ? 'bg-white text-brand-header shadow-sm'
                    : 'text-emerald-100 hover:bg-white/10'"
                class="h-9 rounded-lg text-xs font-extrabold transition"
            >
                استلام عهدة جديدة
            </button>
            <button
                type="button"
                @click="activeTab = 'history'; loadHistory();"
                :class="activeTab === 'history'
                    ? 'bg-white text-brand-header shadow-sm'
                    : 'text-emerald-100 hover:bg-white/10'"
                class="h-9 rounded-lg text-xs font-extrabold transition"
            >
                سجل العهد (<span class="tabular-nums" x-text="combinedCustodiesHistory.length">0</span>)
            </button>
        </div>
    </header>

    {{-- TAB 1: Receive New Custody --}}
    <main x-show="activeTab === 'receive'" class="flex-1 px-4 pt-4 pb-44 space-y-4">
        {{-- Closed / Missing Settlement Cycle Guard Banner --}}
        <div
            x-cloak
            x-show="$store.ui.bootstrapLoaded && !$store.ui.hasOpenCycle"
            class="rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3.5 py-3 text-xs font-extrabold text-light-danger-text dark:text-dark-danger-text"
        >
            تنبيه: لا توجد دورة تصفية مفتوحة للموزع حالياً — لا يمكن استلام عهدة جديدة (متصل أو أوفلاين) قبل فتح دورة من الإدارة.
        </div>

        {{-- API / Validation Error Alert --}}
        <div
            x-cloak
            x-show="errorMessage !== ''"
            class="rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3.5 py-3 text-xs font-extrabold text-light-danger-text dark:text-dark-danger-text"
            x-text="errorMessage"
        ></div>

        {{-- Submission Confirmation Card --}}
        <template x-if="lastSubmittedCustody">
            <div
                class="rounded-2xl border p-3.5 space-y-2"
                :class="lastSubmittedCustody.pending_sync
                    ? 'bg-light-warning-bg dark:bg-dark-warning-bg border-warning text-light-warning-text dark:text-dark-warning-text'
                    : (lastSubmittedCustody.is_matched
                        ? 'bg-light-success-bg dark:bg-dark-success-bg border-success text-light-success-text dark:text-dark-success-text'
                        : 'bg-light-warning-bg dark:bg-dark-warning-bg border-warning text-light-warning-text dark:text-dark-warning-text')"
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="text-xs font-extrabold">
                        <span x-show="lastSubmittedCustody.pending_sync">
                            ⏳ تم حفظ العهدة #<span x-text="lastSubmittedCustody.paper_invoice_number"></span> محلياً (بانتظار المزامنة)
                        </span>
                        <span x-show="!lastSubmittedCustody.pending_sync && lastSubmittedCustody.is_matched">
                            ✓ تم اعتماد العهدة #<span x-text="lastSubmittedCustody.paper_invoice_number"></span> — مطابقة للفاتورة الورقية
                        </span>
                        <span x-show="!lastSubmittedCustody.pending_sync && !lastSubmittedCustody.is_matched">
                            ⚠ تم اعتماد العهدة #<span x-text="lastSubmittedCustody.paper_invoice_number"></span> — تم تسجيل فارق للمراجعة
                        </span>
                    </div>
                    <button
                        type="button"
                        @click="activeTab = 'history'"
                        class="text-[11px] font-extrabold underline shrink-0"
                    >
                        عرض السجل
                    </button>
                </div>
                <div class="text-[11px] font-bold tabular-nums">
                    إجمالي الورقية: <span x-text="formatMoney(lastSubmittedCustody.paper_invoice_total)"></span> ر.ي •
                    المحسوب: <span x-text="formatMoney(lastSubmittedCustody.calculated_total)"></span> ر.ي
                </div>
            </div>
        </template>

        {{-- Paper Invoice Card --}}
        <section class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-4 shadow-2xs space-y-3.5">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                        رقم الفاتورة الورقية
                    </label>
                    <input
                        type="text"
                        x-model="invoiceNumber"
                        :disabled="submitting"
                        placeholder="مثال: INV-5001"
                        class="w-full h-11 px-3 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary disabled:opacity-60"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-light-on-surface-container-high dark:text-dark-on-surface-container-high mb-1.5">
                        إجمالي الفاتورة الورقية (ر.ي)
                    </label>
                    <input
                        type="number"
                        inputmode="decimal"
                        min="0"
                        step="any"
                        x-model="paperTotal"
                        :disabled="submitting"
                        placeholder="0"
                        class="w-full h-11 px-3 rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline text-sm font-extrabold tabular-nums text-light-on-surface dark:text-dark-on-surface focus:outline-none focus:border-primary disabled:opacity-60"
                    >
                </div>
            </div>

            {{-- Dashed Camera Upload Box with Live Thumbnail Preview --}}
            <label class="block cursor-pointer">
                <input
                    type="file"
                    accept="image/*"
                    capture="environment"
                    @change="handlePhotoUpload($event)"
                    :disabled="submitting"
                    class="sr-only"
                >
                <div class="rounded-xl border-2 border-dashed border-primary/50 dark:border-dark-success-text/40 bg-light-success-bg/50 dark:bg-dark-success-bg/30 p-3.5 text-center hover:border-primary transition">
                    <template x-if="!photoPreview">
                        <div class="flex flex-col items-center gap-1.5 py-1">
                            <div class="w-10 h-10 rounded-full bg-primary/15 text-primary dark:text-dark-success-text flex items-center justify-center">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z" />
                                    <circle cx="12" cy="13" r="4" />
                                </svg>
                            </div>
                            <div class="text-xs font-extrabold text-primary dark:text-dark-success-text">
                                تصوير الفاتورة الورقية (إجباري)
                            </div>
                            <div class="text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant">
                                اضغط لفتح الكاميرا وإرفاق صورة واضحة للفاتورة
                            </div>
                        </div>
                    </template>

                    <template x-if="photoPreview">
                        <div class="flex items-center gap-3 text-right">
                            <img
                                :src="photoPreview"
                                alt="معاينة الفاتورة الورقية"
                                class="w-16 h-16 rounded-lg object-cover border border-primary/40 shrink-0"
                            >
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-extrabold text-light-success-text dark:text-dark-success-text">
                                    ✓ تم إرفاق صورة الفاتورة الورقية
                                </div>
                                <div class="text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant truncate mt-0.5" x-text="photoName"></div>
                                <div class="text-[11px] font-bold text-primary dark:text-dark-success-text mt-1">
                                    اضغط لإعادة التصوير
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </label>
        </section>

        {{-- Mixed-Unit Quantity List (Cartons + Small Units without auto-conversion) --}}
        <section class="space-y-2.5">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface">
                    كميات الأصناف المستلمة
                </h2>
                <span class="text-[11px] font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    أدخل الكميات كما في الفاتورة الورقية
                </span>
            </div>

            <template x-for="line in lines" :key="line.product_id">
                <div class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-3.5 shadow-2xs space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface" x-text="line.name"></div>
                            <div class="text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5 tabular-nums">
                                <span x-text="formatMoney(line.carton_price)"></span> ر.ي / <span x-text="line.large_unit_name"></span>
                                •
                                <span x-text="formatMoney(line.small_unit_price)"></span> ر.ي / <span x-text="line.small_unit_name"></span>
                            </div>
                        </div>

                        <span
                            x-show="lineTotal(line) > 0"
                            class="px-2.5 py-0.5 rounded-lg bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text text-xs font-extrabold tabular-nums shrink-0"
                        >
                            <span x-text="formatMoney(lineTotal(line))"></span> ر.ي
                        </span>
                    </div>

                    {{-- Two Distinct Inputs: Large Unit (cartons_qty) + Small Unit (small_units_qty) --}}
                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline px-3 py-1.5 flex items-center justify-between gap-2">
                            <label class="text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant" x-text="line.large_unit_name">
                                كرتون
                            </label>
                            <input
                                type="number"
                                inputmode="numeric"
                                min="0"
                                step="1"
                                x-model="line.cartons_qty"
                                :disabled="submitting"
                                class="w-16 h-8 bg-transparent text-center text-base font-extrabold tabular-nums text-light-on-surface dark:text-dark-on-surface focus:outline-none"
                            >
                        </div>

                        <div class="rounded-xl bg-light-surface dark:bg-dark-surface border border-light-outline dark:border-dark-outline px-3 py-1.5 flex items-center justify-between gap-2">
                            <label class="text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant" x-text="line.small_unit_name">
                                باكت
                            </label>
                            <input
                                type="number"
                                inputmode="numeric"
                                min="0"
                                step="1"
                                x-model="line.small_units_qty"
                                :disabled="submitting"
                                class="w-16 h-8 bg-transparent text-center text-base font-extrabold tabular-nums text-light-on-surface dark:text-dark-on-surface focus:outline-none"
                            >
                        </div>
                    </div>
                </div>
            </template>
        </section>

        {{-- Live Real-Time Comparison Box --}}
        <section
            x-show="selectedLines.length > 0 || hasPaperTotal"
            class="rounded-2xl border p-3.5 space-y-1.5"
            :class="isMatched
                ? 'bg-light-success-bg dark:bg-dark-success-bg border-success text-light-success-text dark:text-dark-success-text'
                : 'bg-light-warning-bg dark:bg-dark-warning-bg border-warning text-light-warning-text dark:text-dark-warning-text'"
        >
            <div class="text-xs font-extrabold">
                <span x-show="isMatched">✓ مطابق للفاتورة الورقية</span>
                <span x-show="!isMatched">
                    يوجد فارق بمقدار <span class="tabular-nums" x-text="formatMoney(absDifference)"></span> ر.ي — سيتم تسجيل ملاحظة للمراجعة
                </span>
            </div>
            <div class="text-[11px] font-semibold tabular-nums">
                مجموع الأصناف المحسوب: <span x-text="formatMoney(itemsTotal)"></span> ر.ي •
                إجمالي الورقية: <span x-text="formatMoney(paperTotalNumber)"></span> ر.ي
            </div>
        </section>
    </main>

    {{-- TAB 2: Custody History (Offline Outbox + Live GET /api/v1/distributor/custodies) --}}
    <main x-cloak x-show="activeTab === 'history'" class="flex-1 px-4 py-4 space-y-3">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface">
                سجل العهد المستلمة
            </h2>
            <button
                type="button"
                @click="$store.ui.refreshData(true).then(() => loadHistory())"
                :disabled="loadingHistory || $store.ui.syncing"
                class="text-xs font-extrabold text-primary dark:text-dark-success-text hover:underline disabled:opacity-60"
            >
                <span x-show="!loadingHistory && !$store.ui.syncing">تحديث السجل</span>
                <span x-show="loadingHistory || $store.ui.syncing">جاري التحميل...</span>
            </button>
        </div>

        <div
            x-show="!loadingHistory && combinedCustodiesHistory.length === 0"
            class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline p-6 text-center text-xs font-bold text-light-on-surface-variant dark:text-dark-on-surface-variant"
        >
            لا توجد عهد مستلمة حتى الآن.
        </div>

        <template x-for="custody in combinedCustodiesHistory" :key="custody.id">
            <div
                class="rounded-2xl bg-light-surface-container dark:bg-dark-surface-container border p-4 shadow-2xs space-y-3"
                :class="custody.pending_sync
                    ? 'border-warning'
                    : (custody.sync_failed ? 'border-danger' : 'border-light-outline-variant dark:border-dark-outline')"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <h3 class="text-sm font-extrabold text-light-on-surface dark:text-dark-on-surface">
                                فاتورة ورقية #<span x-text="custody.paper_invoice_number"></span>
                            </h3>
                            <span
                                x-show="custody.pending_sync"
                                class="px-2 py-0.5 rounded-full bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text text-[10px] font-extrabold"
                            >
                                بانتظار المزامنة
                            </span>
                            <span
                                x-show="custody.sync_failed"
                                class="px-2 py-0.5 rounded-full bg-light-danger-bg dark:bg-dark-danger-bg text-light-danger-text dark:text-dark-danger-text text-[10px] font-extrabold"
                            >
                                فشلت المزامنة
                            </span>
                        </div>
                        <p class="text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5" x-text="formatDateLabel(custody.device_created_at)"></p>
                    </div>

                    <span
                        class="px-2.5 py-1 rounded-full text-[11px] font-extrabold shrink-0"
                        :class="custody.is_matched
                            ? 'bg-light-success-bg dark:bg-dark-success-bg text-light-success-text dark:text-dark-success-text'
                            : 'bg-light-warning-bg dark:bg-dark-warning-bg text-light-warning-text dark:text-dark-warning-text'"
                        x-text="custody.is_matched ? '✓ مطابق للفاتورة الورقية' : '⚠ مسجل بفارق للمراجعة'"
                    ></span>
                </div>

                <div
                    x-show="custody.sync_error"
                    class="rounded-xl bg-light-danger-bg dark:bg-dark-danger-bg border border-danger px-3 py-2 text-xs font-bold text-light-danger-text dark:text-dark-danger-text"
                    x-text="custody.sync_error"
                ></div>

                <div class="grid grid-cols-2 gap-2 rounded-xl bg-light-surface dark:bg-dark-surface p-2.5 text-xs tabular-nums">
                    <div>
                        <span class="text-light-on-surface-variant dark:text-dark-on-surface-variant">إجمالي الورقية:</span>
                        <div class="font-extrabold text-light-on-surface dark:text-dark-on-surface mt-0.5">
                            <span x-text="formatMoney(custody.paper_invoice_total)"></span> ر.ي
                        </div>
                    </div>
                    <div>
                        <span class="text-light-on-surface-variant dark:text-dark-on-surface-variant">إجمالي الأصناف:</span>
                        <div class="font-extrabold text-light-on-surface dark:text-dark-on-surface mt-0.5">
                            <span x-text="formatMoney(custody.calculated_total)"></span> ر.ي
                        </div>
                    </div>
                </div>

                {{-- Items Breakdown (Cartons + Small Units) --}}
                <div class="space-y-1.5 pt-1 border-t border-light-outline-variant dark:border-dark-outline">
                    <template x-for="item in (custody.items || [])" :key="item.id">
                        <div class="flex items-center justify-between text-xs gap-2">
                            <span class="font-bold text-light-on-surface dark:text-dark-on-surface truncate" x-text="item.product_name || ('صنف #' + item.product_id)"></span>
                            <div class="flex items-center gap-2 shrink-0 tabular-nums">
                                <span class="px-2 py-0.5 rounded-md bg-light-surface-container-high dark:bg-dark-surface-container-high font-bold text-[11px]" x-text="formatCustodyItemUnits(item)"></span>
                                <span class="font-extrabold text-light-on-surface-variant dark:text-dark-on-surface-variant">
                                    <span x-text="formatMoney(item.line_total)"></span> ر.ي
                                </span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </main>

    {{-- Sticky Bottom Reconciliation & Submit Bar (Receive Tab) --}}
    <footer
        x-show="activeTab === 'receive'"
        class="jawas-safe-footer fixed bottom-0 inset-x-0 max-w-[430px] mx-auto z-30 bg-light-surface-container dark:bg-dark-surface-container border-t border-light-outline dark:border-dark-outline px-4 py-3 shadow-2xl space-y-2.5"
    >
        <div class="flex items-center justify-between gap-2 tabular-nums">
            <div class="text-xs space-y-0.5">
                <div class="text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    مجموع الأصناف:
                    <strong class="text-light-on-surface dark:text-dark-on-surface font-extrabold" x-text="formatMoney(itemsTotal) + ' ر.ي'">0 ر.ي</strong>
                </div>
                <div class="text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    الفاتورة الورقية:
                    <strong class="text-light-on-surface dark:text-dark-on-surface font-extrabold" x-text="formatMoney(paperTotalNumber) + ' ر.ي'">0 ر.ي</strong>
                </div>
            </div>

            <div>
                <span
                    x-show="isMatched"
                    class="inline-flex items-center px-3 py-1.5 rounded-xl bg-light-success-bg dark:bg-dark-success-bg border border-success text-light-success-text dark:text-dark-success-text text-xs font-extrabold"
                >
                    مطابق للفاتورة الورقية
                </span>
                <span
                    x-cloak
                    x-show="!isMatched"
                    class="inline-flex items-center px-3 py-1.5 rounded-xl bg-light-warning-bg dark:bg-dark-warning-bg border border-warning text-light-warning-text dark:text-dark-warning-text text-xs font-extrabold"
                >
                    فارق: <span class="mx-1" dir="ltr" x-text="formatMoney(absDifference)"></span> ر.ي
                </span>
            </div>
        </div>

        <button
            type="button"
            @click="submitCustody()"
            :disabled="submitting || ($store.ui.bootstrapLoaded && !$store.ui.hasOpenCycle)"
            class="jawas-tap w-full h-11 rounded-xl bg-primary text-on-primary text-sm font-extrabold shadow-sm hover:opacity-95 transition disabled:opacity-60"
        >
            <span x-show="!submitting">اعتماد وقفل العهدة</span>
            <span x-cloak x-show="submitting">جاري رفع واعتماد العهدة...</span>
        </button>
    </footer>
</div>
@endsection
