# Jawas Distribution System (نظام شركة جواس للموزعين) — Pure Laravel PWA Blueprint

Act as a Senior Full-Stack Laravel & PWA Engineer. Your task is to scaffold and configure the **Jawas Distribution System** (`jawas-sales`) as a **pure Laravel** project with **ZERO npm, ZERO Node.js, and ZERO Vite dependencies**, converting the 7 Mobile PWA screens below into a clean, modular, production-ready **Blade + Local Tailwind CSS + Local Alpine.js** frontend.

## 1. Strict Stack & No-NPM Rules

* **Pure Laravel Only:** DO NOT run `npm install`, `npm run build`, or use `@vite(...)` anywhere in the project. Ignore or remove `package.json` and `vite.config.js`.

* **ONLY TWO Local Frontend Libraries (inside `public/assets/`):**

  1. **Alpine.js:** `public/assets/js/alpine.min.js`

     * Download command: `curl -L https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js -o public/assets/js/alpine.min.js`

  2. **Tailwind CSS (via Standalone CLI — zero Node/npm):** `public/assets/css/distributor.css`

     * Download Windows x64 binary: `curl -sLO https://github.com/tailwindlabs/tailwindcss/releases/latest/download/tailwindcss-windows-x64.exe`

     * Compile command: `./tailwindcss-windows-x64.exe -i resources/css/distributor.css -o public/assets/css/distributor.css --minify`

     * Watch command (for dev): `./tailwindcss-windows-x64.exe -i resources/css/distributor.css -o public/assets/css/distributor.css --watch`

* **Git Hygiene:** Add `tailwindcss-windows-x64.exe` to `.gitignore` so the binary is never committed, while keeping `public/assets/css/distributor.css` and `public/assets/js/alpine.min.js` tracked in Git.

* **Offline Storage:** Use native browser `IndexedDB` / `localStorage` with lightweight vanilla JS + Alpine.js (NO Dexie, NO extra JS libraries).

## 2. Strict Architectural Separation (Distributor PWA vs. Future Admin Dashboard)

The **Distributor Mobile PWA** and the future **Admin Dashboard (TailAdmin)** MUST be 100% isolated in routes, controllers, views, and static assets so their themes and styles never conflict.

Create the following folder structure:

```
├── routes/
│   ├── web.php
│   ├── distributor.php          # All Distributor PWA routes (prefix: /app, name: distributor.)
│   └── admin.php                # Placeholder for future TailAdmin routes (prefix: /admin, name: admin.)
│
├── app/Http/Controllers/
│   ├── Distributor/
│   │   └── DistributorUiController.php  # Serves the 7 PWA Blade views (with mock data for now)
│   └── Admin/                           # Reserved for future TailAdmin controllers
│
├── public/
│   ├── manifest.json            # PWA Manifest ("شركة جواس — نظام الموزعين")
│   ├── sw.js                    # Cache-First Service Worker for offline readiness
│   └── assets/
│       ├── css/
│       │   └── distributor.css  # Compiled Tailwind CSS for Mobile PWA
│       └── js/
│           └── alpine.min.js    # Local Alpine.js v3
│
└── resources/
    ├── css/
    │   └── distributor.css      # Tailwind v4 source (@import "tailwindcss"; + @theme tokens)
    └── views/
        ├── distributor/
        │   ├── layouts/
        │   │   └── app.blade.php               # Master Mobile PWA Shell (RTL, Cairo, Dark/Light auto-detect)
        │   ├── partials/
        │   │   ├── drawer.blade.php            # Screen 2: Slide-out Navigation Drawer
        │   │   ├── add-store-modal.blade.php   # Screen 3: Add New Grocery Bottom Sheet
        │   │   └── payment-modal.blade.php     # Bottom Sheet for "له (تسجيل دفعة)"
        │   └── screens/
        │       ├── home.blade.php              # Screen 1: Grocery Ledger & Summary
        │       ├── statement.blade.php         # Screen 4: Customer Statement ("له / عليه")
        │       ├── pos.blade.php               # Screen 5: Quick POS Sale
        │       ├── custody.blade.php           # Screen 6: Receive Custody / Stock Loading
        │       └── inventory.blade.php         # Screen 7: Car Inventory & Recent Invoices
        └── admin/                              # Reserved for future TailAdmin views

```

## 3. Design System & Tailwind Configuration (`resources/css/distributor.css`)

Use Tailwind v4 syntax (`@import "tailwindcss";`, `@custom-variant dark (&:where(.dark, .dark *));`, and `@theme`) with the exact brand tokens below. Automatically apply `.dark` on `<html>` based on `window.matchMedia('(prefers-color-scheme: dark)')` in `<head>` to prevent FOUC.

```
@import "tailwindcss";
@custom-variant dark (&:where(.dark, .dark *));

@theme {
  /* Brand & Semantic Colors */
  --color-brand-header: #064E3B;
  --color-on-brand-header: #FFFFFF;
  --color-primary: #0F766E;
  --color-on-primary: #FFFFFF;
  --color-success: #10B981;
  --color-on-success: #002117;
  --color-danger: #EF4444;
  --color-on-danger: #1C1C1C;
  --color-warning: #F59E0B;
  --color-on-warning: #111827;

  /* Light Mode Surfaces */
  --color-light-surface: #F8FAFC;
  --color-light-on-surface: #0F172A;
  --color-light-surface-container: #FFFFFF;
  --color-light-on-surface-container: #0F172A;
  --color-light-surface-container-high: #F1F5F9;
  --color-light-on-surface-container-high: #334155;
  --color-light-on-surface-variant: #475569;
  --color-light-outline: #CBD5E1;
  --color-light-outline-variant: #E2E8F0;
  --color-light-success-text: #047857;
  --color-light-danger-text: #B91C1C;
  --color-light-warning-text: #B45309;
  --color-light-warning-bg: #FFFBEB;
  --color-light-success-bg: #ECFDF5;
  --color-light-danger-bg: #FEF2F2;

  /* Dark Mode Surfaces */
  --color-dark-surface: #111827;
  --color-dark-on-surface: #F9FAFB;
  --color-dark-surface-container: #1F2937;
  --color-dark-on-surface-container: #F9FAFB;
  --color-dark-surface-container-high: #374151;
  --color-dark-on-surface-container-high: #E5E7EB;
  --color-dark-on-surface-variant: #9CA3AF;
  --color-dark-outline: #374151;
  --color-dark-outline-variant: #1F2937;
  --color-dark-success-text: #34D399;
  --color-dark-danger-text: #F87171;
  --color-dark-warning-text: #FBBF24;
  --color-dark-warning-bg: #2A1F0D;
  --color-dark-success-bg: #062E22;
  --color-dark-danger-bg: #2D1215;

  /* Typography */
  --font-display: "Cairo", sans-serif;
  --font-headline: "Cairo", sans-serif;
  --font-title: "Cairo", sans-serif;
  --font-body: "Cairo", sans-serif;
  --font-label: "Cairo", sans-serif;
}

```

### Master Layout (`resources/views/distributor/layouts/app.blade.php`)

* `<html lang="ar" dir="rtl">`

* Title: `شركة جواس — نظام الموزعين`

* Local Assets ONLY:

  ```
  <link rel="manifest" href="{{ asset('manifest.json') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/distributor.css') }}">
  <script defer src="{{ asset('assets/js/alpine.min.js') }}"></script>
  
  ```

* Register `sw.js` in a tiny inline script at the bottom of `<body>`.

* Base container: `min-h-screen w-full max-w-[430px] mx-auto bg-light-surface dark:bg-dark-surface flex flex-col relative overflow-x-hidden`.

## 4. Required UI/UX Refinements (Apply During Blade Conversion)

1. **Fix FAB Overlap on Home Screen (`home.blade.php`):** Add `pb-36` to the grocery list container so the bottom-most grocery store ("بقالة الريان") scrolls cleanly above the stacked Yellow (`⚡`) and Emerald (`+`) Floating Action Buttons.

2. **Compact POS Checkout Panel (`pos.blade.php`):** Keep the sticky bottom checkout panel compact so the product cards remain comfortably scrollable on 390px viewports.

3. **Real WhatsApp Icon (`statement.blade.php`):** Replace the generic `chat` icon in the top bar with a clean inline WhatsApp SVG icon.

4. **Full Alpine.js Interactivity (No scattered vanilla `<script>` tags):**

   * Hamburger button (`☰`) on Home opens `partials/drawer.blade.php`.

   * Emerald `+` FAB on Home opens `partials/add-store-modal.blade.php`.

   * Yellow `⚡` FAB on Home navigates to `route('distributor.pos')`.

   * Each Grocery Store row on Home navigates to `route('distributor.statement', $store['id'])`.

   * All Drawer links route cleanly (`custody`, `inventory`, `inventory?tab=invoices`).

   * All Back buttons (`arrow_forward`) return to `route('distributor.home')`.

## 5. Screens Specification (Convert to Blade + Alpine.js)

### Screen 1: Home Screen (`resources/views/distributor/screens/home.blade.php`)

* **Top App Bar:** Hamburger menu (with red unsynced dot), Title `ريال يمني`, Icons (`search`, `calendar_today`, `filter_alt`).

* **Offline Sync Banner:** Amber bordered card (`cloud_off` icon): `أوفلاين — لديك 3 عمليات بانتظار المزامنة • اضغط للمزامنة` (clicking toggles to green `cloud_done` synced state).

* **Horizontal Filter Pills:** `الكل`, `عليهم آجل`, `المكلا`, `فوه`, `الشحر` (filter dynamically with Alpine.js).

* **Grocery List** (with `pb-36`):

  * بقالة الأمل (المكلا • آخر فاتورة اليوم) — `عليه 15,000 ر.ي` (danger)

  * سوبر ماركت النور (فوه • آخر فاتورة اليوم) — `عليه 42,500 ر.ي` (danger)

  * بقالة السعادة (الشحر • آخر فاتورة أمس) — `خالص 0 ر.ي` (success)

  * تموينات البركة (المكلا • آخر فاتورة قبل يومين) — `عليه 28,000 ر.ي` (danger)

  * بقالة الخير (فوه • آخر فاتورة قبل 3 أيام) — `خالص 0 ر.ي` (success)

  * بقالة الريان (المكلا • آخر فاتورة قبل 4 أيام) — `عليه 54,500 ر.ي` (danger)

* **Two Stacked FABs (Bottom-left `fixed bottom-24 left-4`):**

  * Top: `bg-warning` with `bolt` icon → links to POS.

  * Bottom: `bg-primary` with `add` icon → opens Add Store Bottom Sheet.

* **Fixed Bottom Summary Bar (`bg-brand-header`):**

  * 3 columns: `الكاش بيدك: 85,000` (green) | `كراتين السيارة: 24` (white) | `الآجل بالسوق: 140,000` (amber).

### Screen 2: Navigation Drawer (`resources/views/distributor/partials/drawer.blade.php`)

* Slides from the right (`fixed top-0 right-0 bottom-0 w-[316px] z-40`) over a `bg-black/50` scrim.

* **Top Rounded Header (`bg-brand-header rounded-b-xl`):**

  * White square badge (`storefront` icon) + `شركة جواس` / `نظام الموزعين والعهدة`.

  * Pill card: `أحمد باوزير` + green dot `متصل • آخر مزامنة 10:30 ص`.

* **Section: الإجراءات الرئيسية:**

  1. `استلام عهدة (بضاعة جديدة)` → `route('distributor.custody')`

  2. `جرد السيارة (المتبقي)` → `route('distributor.inventory')`

  3. `فواتير الفترة الحالية` → `route('distributor.inventory', ['tab' => 'invoices'])`

  4. `ملخص التصفية`

  5. `مزامنة البيانات الآن` + amber badge `3`

* **Section: إدارة البيانات:**
  6. `إعدادات طابعة البلوتوث (RawBT)`
  7. `تسجيل الخروج` (danger text)

* **Footer:** `شركة جواس • v1.0.0 PWA`.

### Screen 3: Add New Grocery Store (`resources/views/distributor/partials/add-store-modal.blade.php`)

* Bottom Sheet Modal (`rounded-t-xl`) with drag handle, `person_add` badge, Title `إضافة بقالة جديدة`, Subtitle `أدخل بيانات البقالة (يعمل بدون إنترنت)`, close button (`X`).

* Inputs:

  1. `اسم البقالة / العميل` (placeholder `أدخل اسم البقالة`)

  2. `رقم الهاتف / واتساب` (`dir="ltr"`, placeholder `967770000000`)

  3. `المنطقة / خط السير` (select: `المكلا`, `فوه`, `الشحر`, `الديس`)

* Footer: `70%` primary button `+ إضافة بقالة` | `30%` secondary button `إلغاء`.

### Screen 4: Customer Account Statement (`resources/views/distributor/screens/statement.blade.php`)

* **Top Bar:** Back arrow, Store Name (`بقالة الأمل`) + Phone (`967771234567`), WhatsApp SVG icon, Print icon.

* **Balance Summary Card:**

  * `الرصيد الحالي`: `المتبقي عليه: 15,000 ر.ي` (red).

  * 2-column footer: `إجمالي المشتريات: 40,000 ر.ي` | `إجمالي المدفوعات: 25,000 ر.ي` (green).

* **Immutable Ledger List** (`سجل الحركات (محمي)` + lock icon `غير قابل للتعديل`):

  * Red bar: `عليه — فاتورة #104 (آجل جزئي)` | `اليوم 10:15 ص` | `10,000 ر.ي`

  * Green bar: `له — دفعة نقدية (سند #52)` | `اليوم 10:15 ص` | `5,000 ر.ي`

  * Green bar: `له — تحصيل من الحساب` | `أمس 04:20 م` | `20,000 ر.ي`

  * Red bar: `عليه — فاتورة #89 (آجل)` | `قبل 3 أيام` | `30,000 ر.ي`

* **Fixed Bottom Bar (2 equal buttons):**

  * Right (`bg-light-danger-text`): `عليه (فاتورة بيع)` → links to `route('distributor.pos')`.

  * Left (`bg-primary`): `له (تسجيل دفعة)` → opens `partials/payment-modal.blade.php`.

* **Payment Modal (`partials/payment-modal.blade.php`):**

  * Title `له — تسجيل دفعة نقدية`, numeric input `المبلغ المستلم (ر.ي)`, optional note `ملاحظة (اختياري)`, CTA button `حفظ وطباعة سند قبض`.

### Screen 5: Quick POS Sale (`resources/views/distributor/screens/pos.blade.php`)

* **Top Bar:** Back arrow, `فاتورة بيع جديدة`, Store dropdown (`بقالة الأمل`, `سوبر ماركت النور`, `تموينات البركة`) + `+ جديد` button.

* **Search + Category Chips:** `الكل`, `بسكويت`, `شوكولاتة`, `عصائر`.

* **Product Cards (Alpine.js reactive cart):**

  * Card 1: `بسكويت أولكر` | badge `باقي 8 كرتون و 9 باكت` | Unit toggle `[ كرتون — 5,800 ر.ي ]` & `[ باكت — 500 ر.ي ]` | Clearance toggle (`bg-warning-bg border-warning`): `⚡ تطبيق سعر التصفية (3,500 ر.ي • متبقي 1 كرتون)` | `+` / `-` stepper.

  * Card 2: `عصير راني حبيبات` | badge `باقي 11 كرتون و 2 باكت` | Unit toggle `[ كرتون — 4,200 ر.ي ]` & `[ باكت — 400 ر.ي ]` | `+` / `-` stepper.

* **Compact Sticky Bottom Checkout Panel:**

  * Row 1: `الإجمالي:` + live calculated total.

  * Row 2: Payment Mode Toggle `[ كاش ]` (auto-fills paid = total) | `[ آجل ]` (auto-fills paid = 0).

  * Row 3: Partial Payment Input `المدفوع الآن` + live red badge `المتبقي آجل: X ر.ي`.

  * CTA Button: `حفظ وطباعة الفاتورة`.

### Screen 6: Receive Custody (`resources/views/distributor/screens/custody.blade.php`)

* **Top Bar:** Back arrow, `استلام بضاعة (عهدة جديدة)`.

* **Paper Invoice Card:**

  * 2 inputs: `رقم الفاتورة الورقية` (`4821`) & `إجمالي الفاتورة الورقية (ر.ي)` (`58000`).

  * Dashed Camera Upload Box: `تصوير الفاتورة الورقية (إجباري)` + `<input type="file" accept="image/*" capture="environment">` with live thumbnail preview.

* **Fast Bulk Quantity List:**

  * `بسكويت أولكر` (`5,800 ر.ي / كرتون`) — numeric input (`5`) `كرتون`

  * `عصير راني حبيبات` (`4,200 ر.ي / كرتون`) — numeric input (`5`) `كرتون`

  * `ويفر تيفاني` (`4,000 ر.ي / كرتون`) — numeric input (`2`) `كرتون`

* **Sticky Bottom Reconciliation Bar:**

  * Live comparison: `مجموع الأصناف` vs `الفاتورة الورقية` + green badge `✓ متطابق` (or red `فرق: X`).

  * CTA Button: `اعتماد وقفل العهدة`.

### Screen 7: Car Inventory & Recent Invoices (`resources/views/distributor/screens/inventory.blade.php`)

* **Top Bar:** Back arrow, `جرد السيارة والفواتير`, Segmented Tabs: `[ جرد السيارة ]` | `[ فواتير الفترة ]`.

* **Tab 1 (Car Inventory):** Progress-bar cards showing human-readable stock:

  * `بسكويت أولكر` — `8 كرتون و 9 باكت` (80%, primary)

  * `عصير راني حبيبات` — `11 كرتون و 2 باكت` (92%, success)

  * `شوكولاتة جالكسي ميني` — `5 كرتون و 4 باكت` (50%, warning)

  * `ويفر تيفاني` — `2 كرتون و 1 باكت` (20%, danger)

* **Tab 2 (Recent Invoices):**

  * Card 1: `فاتورة #104 — بقالة الأمل` | `⏳ بانتظار النت` | `15,000 ر.ي` (`جزئي`) | `اليوم 10:15 ص` | Button `إعادة طباعة`.

  * Card 2: `فاتورة #103 — بقالة السعادة` | `✓ تمت المزامنة` | `11,600 ر.ي` (`كاش`) | `أمس 03:40 م` | Button `إعادة طباعة`.

## 6. Execution Checklist for Antigravity

1. Create directories `public/assets/{css,js}`, `resources/css`, `resources/views/distributor/{layouts,partials,screens}`, and `app/Http/Controllers/Distributor`.

2. Download `alpine.min.js` into `public/assets/js/alpine.min.js` and `tailwindcss-windows-x64.exe` into project root (add the `.exe` to `.gitignore`).

3. Create `routes/distributor.php` (registered in `bootstrap/app.php`), `routes/admin.php` placeholder, and `DistributorUiController`.

4. Create `public/manifest.json` and `public/sw.js` (caching `/assets/css/distributor.css`, `/assets/js/alpine.min.js`, and distributor routes).

5. Build `resources/css/distributor.css`, `app.blade.php`, the 3 partials, and all 5 main screen Blade views powered cleanly by Alpine.js.

6. Run `./tailwindcss-windows-x64.exe -i resources/css/distributor.css -o public/assets/css/distributor.css --minify` and verify all `/app` routes return HTTP 200 with zero errors.