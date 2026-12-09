<div x-cloak x-show="!authenticated" class="min-h-screen flex items-center justify-center p-4 bg-slate-100 dark:bg-slate-950">
    <div class="w-full max-w-md rounded-2xl bg-white dark:bg-dark-surface-container border border-slate-200 dark:border-dark-outline shadow-xl overflow-hidden">
        <div class="bg-[#0F172A] text-white px-6 py-6 flex items-center gap-4">
            <img
                src="{{ asset('assets/admin-icons/icon-192.png') }}"
                alt="شعار جواس الإدارة"
                class="w-14 h-14 rounded-2xl border border-emerald-500/40 shadow-md shrink-0"
            >
            <div class="min-w-0">
                <h1 class="text-xl font-extrabold tracking-tight">جواس الإدارة</h1>
                <p class="text-xs text-slate-300 mt-1">لوحة التحكم التنفيذية وإدارة التوزيع والمديونيات</p>
            </div>
        </div>

        <form @submit.prevent="submitLogin()" class="p-6 space-y-4">
            <div
                x-cloak
                x-show="loginError !== ''"
                class="rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-300 dark:border-rose-800 px-3.5 py-2.5 text-xs font-extrabold text-rose-700 dark:text-rose-300"
                x-text="loginError"
            ></div>

            <div class="space-y-1.5">
                <label class="block text-xs font-extrabold text-slate-700 dark:text-slate-200">
                    رقم الهاتف أو البريد الإلكتروني
                </label>
                <input
                    type="text"
                    dir="ltr"
                    x-model="loginForm.identifier"
                    placeholder="770000001 أو admin@jawas-sales.local"
                    required
                    autocomplete="username"
                    class="w-full h-11 rounded-xl border border-slate-300 dark:border-dark-outline bg-slate-50 dark:bg-slate-900 px-3.5 text-sm font-bold text-slate-900 dark:text-white focus:outline-none focus:border-emerald-600"
                >
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-extrabold text-slate-700 dark:text-slate-200">
                    كلمة المرور
                </label>
                <input
                    type="password"
                    dir="ltr"
                    x-model="loginForm.password"
                    placeholder="••••••••"
                    required
                    autocomplete="current-password"
                    class="w-full h-11 rounded-xl border border-slate-300 dark:border-dark-outline bg-slate-50 dark:bg-slate-900 px-3.5 text-sm font-bold text-slate-900 dark:text-white focus:outline-none focus:border-emerald-600"
                >
            </div>

            <button
                type="submit"
                :disabled="loginSubmitting"
                class="admin-tap w-full h-11 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-extrabold shadow-sm transition disabled:opacity-60"
            >
                <span x-show="!loginSubmitting">تسجيل الدخول إلى الإدارة</span>
                <span x-cloak x-show="loginSubmitting">جاري التحقق...</span>
            </button>

            <div class="pt-2 border-t border-slate-200 dark:border-dark-outline flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                <span>يدعم العمل أوفلاين (IndexedDB + Sync)</span>
                <a href="/app" class="font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                    تطبيق الموزعين ←
                </a>
            </div>
        </form>
    </div>
</div>
