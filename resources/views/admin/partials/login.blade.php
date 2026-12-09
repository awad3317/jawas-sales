<div x-cloak x-show="!authenticated" class="ta-login-canvas min-h-screen flex flex-col items-center justify-center p-4 sm:p-6 relative">
    {{-- Corner Theme Toggle --}}
    <div class="fixed top-4 left-4 z-20">
        <button
            type="button"
            @click="toggleDarkMode()"
            title="تبديل المظهر"
            aria-label="تبديل المظهر"
            class="admin-tap w-10 h-10 rounded-full bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] text-[#1C2434] dark:text-[#F1F5F9] shadow-sm flex items-center justify-center hover:opacity-90"
        >
            <svg x-cloak x-show="darkMode" class="w-5 h-5 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                <circle cx="12" cy="12" r="4" />
                <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
            </svg>
            <svg x-show="!darkMode" class="w-5 h-5 text-[#64748B]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z" />
            </svg>
        </button>
    </div>

    <div class="w-full max-w-[440px] rounded-2xl bg-white dark:bg-[#24303F] border border-[#E2E8F0] dark:border-[#2E3A47] shadow-[0_12px_36px_rgba(15,23,42,0.08)] overflow-hidden">
        {{-- Executive Header --}}
        <div class="bg-[#1C2434] text-white px-7 py-6 border-b border-[#2E3A47] flex items-center gap-4">
            <img
                src="{{ asset('assets/admin-icons/icon-192.png') }}"
                alt="شعار جواس الإدارة"
                class="w-14 h-14 rounded-2xl border border-emerald-500/40 shadow-md shrink-0"
            >
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h1 class="text-xl font-extrabold tracking-tight text-white">جواس الإدارة</h1>
                    <span class="px-2 py-0.5 rounded-md bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-[10px] font-bold">PWA</span>
                </div>
                <p class="text-xs text-[#DEE4EE]/80 mt-1">لوحة التحكم التنفيذية وإدارة التوزيع والمديونيات</p>
            </div>
        </div>

        <form @submit.prevent="submitLogin()" class="p-6 sm:p-7 space-y-5">
            <div
                x-cloak
                x-show="loginError !== ''"
                class="rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 px-3.5 py-2.5 flex items-start gap-2.5 text-xs font-bold text-[#E11D48] dark:text-rose-300"
            >
                <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="9" />
                    <path stroke-linecap="round" d="M12 8v4m0 4h.01" />
                </svg>
                <span x-text="loginError"></span>
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9]">
                    رقم الهاتف أو البريد الإلكتروني
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-[#64748B] dark:text-[#94A3B8]">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2" />
                            <circle cx="12" cy="7" r="4" />
                        </svg>
                    </span>
                    <input
                        type="text"
                        dir="ltr"
                        x-model="loginForm.identifier"
                        placeholder="770000001 أو admin@jawas-sales.local"
                        required
                        autocomplete="username"
                        class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] pr-10 pl-3.5 text-sm font-bold text-[#1C2434] dark:text-[#F1F5F9] text-left focus:outline-none focus:border-[#059669]"
                    >
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-[#1C2434] dark:text-[#F1F5F9]">
                    كلمة المرور
                </label>
                <div class="relative">
                    <span class="absolute inset-y-0 right-3 flex items-center pointer-events-none text-[#64748B] dark:text-[#94A3B8]">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                            <rect x="3" y="11" width="18" height="11" rx="2" />
                            <path stroke-linecap="round" d="M7 11V7a5 5 0 0110 0v4" />
                        </svg>
                    </span>
                    <input
                        :type="showLoginPassword ? 'text' : 'password'"
                        dir="ltr"
                        x-model="loginForm.password"
                        placeholder="••••••••"
                        required
                        autocomplete="current-password"
                        class="w-full h-11 rounded-xl border border-[#E2E8F0] dark:border-[#2E3A47] bg-[#F8FAFC] dark:bg-[#1A222C] pr-10 pl-10 text-sm font-bold text-[#1C2434] dark:text-[#F1F5F9] text-left focus:outline-none focus:border-[#059669]"
                    >
                    <button
                        type="button"
                        @click="showLoginPassword = !showLoginPassword"
                        aria-label="إظهار أو إخفاء كلمة المرور"
                        class="absolute inset-y-0 left-3 flex items-center text-[#64748B] dark:text-[#94A3B8] hover:text-[#1C2434] dark:hover:text-white"
                    >
                        <svg x-show="!showLoginPassword" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" />
                            <circle cx="12" cy="12" r="3" />
                        </svg>
                        <svg x-cloak x-show="showLoginPassword" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.94 17.94A10.07 10.07 0 0112 20c-6.5 0-10-8-10-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c6.5 0 10 8 10 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24" />
                            <line x1="1" y1="1" x2="23" y2="23" />
                        </svg>
                    </button>
                </div>
            </div>

            <button
                type="submit"
                :disabled="loginSubmitting"
                class="admin-tap w-full h-11 rounded-xl bg-[#059669] hover:bg-[#047857] text-white text-sm font-extrabold shadow-sm transition disabled:opacity-60 flex items-center justify-center gap-2"
            >
                <span x-show="!loginSubmitting">تسجيل الدخول إلى الإدارة</span>
                <span x-cloak x-show="loginSubmitting">جاري التحقق...</span>
            </button>

            <div class="pt-3 border-t border-[#E2E8F0] dark:border-[#2E3A47] flex items-center justify-between text-[11px] text-[#64748B] dark:text-[#94A3B8]">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>
                    <span>يدعم العمل أوفلاين (IndexedDB)</span>
                </span>
                <a href="/app" class="font-bold text-[#059669] dark:text-[#10B981] hover:underline">
                    تطبيق الموزعين
                </a>
            </div>
        </form>
    </div>
</div>
