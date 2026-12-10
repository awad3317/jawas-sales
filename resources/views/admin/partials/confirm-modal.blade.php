{{-- Unified Project-Wide Styled Confirmation Modal (Admin PWA) --}}
<div
    x-cloak
    x-show="confirmModal.open"
    x-transition:enter="transition ease-out duration-150"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-100"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center p-0 sm:p-4"
    role="dialog"
    aria-modal="true"
>
    <div
        @click="closeConfirm()"
        class="fixed inset-0 bg-slate-950/65 backdrop-blur-sm admin-modal-backdrop"
    ></div>

    <div
        x-show="confirmModal.open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        class="relative z-10 w-full sm:max-w-md bg-white dark:bg-[#24303F] rounded-t-2xl sm:rounded-2xl border border-[#E2E8F0] dark:border-[#2E3A47] shadow-2xl p-6 space-y-4"
    >
        <div class="flex items-start gap-3.5">
            <div
                class="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0"
                :class="confirmModal.variant === 'danger'
                    ? 'bg-rose-50 dark:bg-rose-500/15 text-[#E11D48] dark:text-rose-400 border border-rose-200/80 dark:border-rose-500/30'
                    : (confirmModal.variant === 'warning'
                        ? 'bg-amber-50 dark:bg-amber-500/15 text-[#D97706] dark:text-amber-300 border border-amber-200/80 dark:border-amber-500/30'
                        : 'bg-emerald-50 dark:bg-emerald-500/15 text-[#059669] dark:text-[#10B981] border border-emerald-200/80 dark:border-emerald-500/30')"
            >
                <svg x-show="confirmModal.variant === 'danger'" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                </svg>
                <svg x-show="confirmModal.variant === 'warning'" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <svg x-show="confirmModal.variant === 'success'" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </div>

            <div class="min-w-0 flex-1 space-y-1">
                <h3 class="text-base font-extrabold text-[#1C2434] dark:text-white leading-snug" x-text="confirmModal.title">تأكيد الإجراء</h3>
                <p class="text-xs text-[#64748B] dark:text-[#94A3B8] leading-relaxed" x-text="confirmModal.message"></p>
            </div>
        </div>

        <div
            x-show="confirmModal.targetLabel || confirmModal.targetMeta"
            class="rounded-xl bg-[#F8FAFC] dark:bg-[#1A222C] border border-[#E2E8F0] dark:border-[#2E3A47] px-3.5 py-2.5 space-y-1 text-xs"
        >
            <div x-show="confirmModal.targetLabel" class="font-extrabold text-[#1C2434] dark:text-white" x-text="confirmModal.targetLabel"></div>
            <div x-show="confirmModal.targetMeta" class="font-bold text-[#64748B] dark:text-[#94A3B8] tabular-nums" dir="auto" x-text="confirmModal.targetMeta"></div>
        </div>

        <div class="flex items-center gap-2.5 pt-2 border-t border-[#E2E8F0] dark:border-[#2E3A47]">
            <button
                type="button"
                @click="executeConfirm()"
                :disabled="confirmModal.busy"
                class="admin-tap flex-1 h-11 rounded-xl text-white text-xs font-extrabold inline-flex items-center justify-center gap-2 transition disabled:opacity-60"
                :class="confirmModal.variant === 'danger'
                    ? 'bg-[#E11D48] hover:bg-rose-700'
                    : (confirmModal.variant === 'warning'
                        ? 'bg-[#D97706] hover:bg-amber-700'
                        : 'bg-[#059669] hover:bg-[#047857]')"
            >
                <svg x-show="confirmModal.busy" class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" d="M12 3a9 9 0 019 9" />
                </svg>
                <span x-text="confirmModal.busy ? 'جارٍ التنفيذ...' : (confirmModal.confirmText || 'تأكيد')"></span>
            </button>

            <button
                type="button"
                @click="closeConfirm()"
                :disabled="confirmModal.busy"
                class="h-11 px-5 rounded-xl bg-[#EFF4FB] dark:bg-[#313D4A] hover:bg-[#E2E8F0] dark:hover:bg-[#3D4B5A] text-[#1C2434] dark:text-white text-xs font-extrabold disabled:opacity-50"
                x-text="confirmModal.cancelText || 'إلغاء'"
            ></button>
        </div>
    </div>
</div>
