# Jawas Distribution System (`jawas-sales`) — Production MySQL Database Schema & Offline Sync Architecture

Act as a Senior Laravel & Database Architect. Implement the complete **MySQL 8 (InnoDB)** database schema, Eloquent Models, Seeders, and Offline Sync foundation for **Jawas Distribution System (`jawas-sales`)**.

## 1. Core Financial, Inventory & Offline Principles

1. **Pure Laravel & MySQL 8 (InnoDB):** Update `.env` to use `DB_CONNECTION=mysql` (database `jawas_sales`). All tables MUST use `InnoDB` and `utf8mb4_unicode_ci`.
2. **Strict Financial Integrity (`ON DELETE RESTRICT`):** Never use `cascadeOnDelete()` on financial, customer, product, or ledger foreign keys. Financial records are **Append-Only** (never updated or hard-deleted).
3. **Currency Strategy (MVP Unified YER Ledger + Multi-Currency Support):**
   - Supported currencies: `YER` (Base), `SAR`, `USD`.
   - Admin sets `exchange_rate` in `currencies` (auto-incrementing `rates_version` for instant distributor PWA sync).
   - Every `invoice`, `payment`, and `customer_ledger_entry` stores a **Rate Snapshot** (`currency_code`, `exchange_rate`, `amount_original`, `amount_base`).
   - All `customers.current_balance` and ledger running balances (`balance_after`) are calculated and stored in the base currency (**YER**).
4. **Base Unit Inventory Math:** All stock quantities are stored as `INT` in the smallest unit (`base_units`, e.g., packets). Human-readable display (`8 كرتون و 9 باكت`) is computed via `intdiv($qty, $units_per_carton)` and `$qty % $units_per_carton`.
5. **Offline Idempotency & Dual Timestamps:** Every offline-created record (`customers`, `custodies`, `invoices`, `payments`) MUST have:
   - `client_uuid` (`CHAR(36)`, `UNIQUE`) generated on the distributor's device to prevent duplicate inserts on retry.
   - `device_created_at` (`TIMESTAMP`) — actual offline timestamp on the phone.
   - `synced_at` (`TIMESTAMP`, nullable) — server receipt timestamp.

---

## 2. Complete Table Definitions (16 Tables)

### A. Currencies & Exchange Rates

#### 1. `currencies`
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `code` | `CHAR(3)` | `PRIMARY KEY` (`YER`, `SAR`, `USD`) |
| `name_ar` | `VARCHAR(50)` | ريال يمني، ريال سعودي، دولار أمريكي |
| `symbol` | `VARCHAR(10)` | `ر.ي`, `ر.س`, `$` |
| `is_base` | `BOOLEAN` | `DEFAULT false` (`YER = true`) |
| `exchange_rate` | `DECIMAL(12, 4)` | Rate vs `YER` (`YER = 1.0000`) |
| `is_active` | `BOOLEAN` | `DEFAULT true` |
| `updated_by` | `BIGINT UNSIGNED` | `NULLABLE`, `FK -> users.id` (`RESTRICT`) |
| `updated_at` | `TIMESTAMP` | `NULLABLE` |

#### 2. `exchange_rate_logs` *(Append-Only)*
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `currency_code` | `CHAR(3)` | `FK -> currencies.code` (`RESTRICT`) |
| `old_rate` | `DECIMAL(12, 4)` | |
| `new_rate` | `DECIMAL(12, 4)` | |
| `changed_by` | `BIGINT UNSIGNED` | `FK -> users.id` (`RESTRICT`) |
| `created_at` | `TIMESTAMP` | `INDEX(currency_code, created_at)` |

---

### B. Users & Regions

#### 3. `regions`
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `name` | `VARCHAR(100)` | `UNIQUE` (المكلا، فوه، الشحر، الديس) |
| `is_active` | `BOOLEAN` | `DEFAULT true` |
| `timestamps` | | `created_at`, `updated_at` |

#### 4. `users` *(Extend Laravel default)*
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `name` | `VARCHAR(120)` | |
| `phone` | `VARCHAR(25)` | `UNIQUE` |
| `email` | `VARCHAR(150)` | `UNIQUE, NULLABLE` |
| `password` | `VARCHAR(255)` | |
| `role` | `ENUM('admin','accountant','distributor')` | `DEFAULT 'distributor'`, `INDEX` |
| `region_id` | `BIGINT UNSIGNED` | `NULLABLE`, `FK -> regions.id` (`RESTRICT`) |
| `device_id` | `VARCHAR(100)` | `NULLABLE` (binds distributor to mobile device) |
| `last_synced_at` | `TIMESTAMP` | `NULLABLE` |
| `is_active` | `BOOLEAN` | `DEFAULT true` |
| `remember_token` | `VARCHAR(100)` | `NULLABLE` |
| `timestamps` | | `created_at`, `updated_at` |

---

### C. Catalog & Clearance Discounts

#### 5. `categories`
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `name` | `VARCHAR(100)` | `UNIQUE` (بسكويت، شوكولاتة، عصائر) |
| `sort_order` | `SMALLINT UNSIGNED` | `DEFAULT 0` |
| `is_active` | `BOOLEAN` | `DEFAULT true` |
| `timestamps` | | `created_at`, `updated_at` |

#### 6. `products`
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `category_id` | `BIGINT UNSIGNED` | `FK -> categories.id` (`RESTRICT`) |
| `sku` | `VARCHAR(50)` | `UNIQUE, NULLABLE` |
| `name` | `VARCHAR(150)` | `INDEX` |
| `small_unit_name` | `VARCHAR(30)` | `DEFAULT 'باكت'` |
| `large_unit_name` | `VARCHAR(30)` | `DEFAULT 'كرتون'` |
| `units_per_carton` | `SMALLINT UNSIGNED` | Must be `>= 1` (e.g., `12`) |
| `small_unit_price` | `DECIMAL(14, 2)` | Official price in YER |
| `carton_price` | `DECIMAL(14, 2)` | Official price in YER |
| `is_active` | `BOOLEAN` | `DEFAULT true` |
| `timestamps` | | `created_at`, `updated_at` |

#### 7. `clearance_discounts`
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `product_id` | `BIGINT UNSIGNED` | `FK -> products.id` (`RESTRICT`) |
| `distributor_id` | `BIGINT UNSIGNED` | `NULLABLE`, `FK -> users.id` (`NULL` = all distributors) |
| `clearance_carton_price` | `DECIMAL(14, 2)` | Discounted carton price in YER |
| `max_base_units` | `INT UNSIGNED` | Quota cap in base units |
| `used_base_units` | `INT UNSIGNED` | `DEFAULT 0` |
| `is_active` | `BOOLEAN` | `DEFAULT true` |
| `starts_at` | `TIMESTAMP` | |
| `ends_at` | `TIMESTAMP` | `NULLABLE` |
| `created_by` | `BIGINT UNSIGNED` | `FK -> users.id` (`RESTRICT`) |
| `timestamps` | | `INDEX(product_id, distributor_id, is_active)` |

---

### D. Customers & Financial Ledger ("له / عليه")

#### 8. `customers`
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `client_uuid` | `CHAR(36)` | `UNIQUE` |
| `name` | `VARCHAR(150)` | `INDEX` |
| `phone` | `VARCHAR(25)` | `INDEX, NULLABLE` |
| `region_id` | `BIGINT UNSIGNED` | `FK -> regions.id` (`RESTRICT`) |
| `created_by` | `BIGINT UNSIGNED` | `FK -> users.id` (`RESTRICT`) |
| `credit_limit` | `DECIMAL(14, 2)` | `DEFAULT 0.00` (YER) |
| `current_balance` | `DECIMAL(14, 2)` | `DEFAULT 0.00` (YER; `> 0` means عليه) |
| `last_transaction_at` | `TIMESTAMP` | `NULLABLE` |
| `is_active` | `BOOLEAN` | `DEFAULT true` |
| `device_created_at` | `TIMESTAMP` | |
| `synced_at` | `TIMESTAMP` | `NULLABLE` |
| `timestamps` | | `INDEX(region_id, current_balance)` |

#### 9. `customer_ledger_entries` *(Append-Only — Immutable)*
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `customer_id` | `BIGINT UNSIGNED` | `FK -> customers.id` (`RESTRICT`) |
| `distributor_id` | `BIGINT UNSIGNED` | `FK -> users.id` (`RESTRICT`) |
| `settlement_cycle_id` | `BIGINT UNSIGNED` | `FK -> settlement_cycles.id` (`RESTRICT`) |
| `entry_type` | `ENUM('invoice','payment','adjustment')` | |
| `reference_id` | `BIGINT UNSIGNED` | ID of `invoices` or `payments` |
| `currency_code` | `CHAR(3)` | `FK -> currencies.code` (`RESTRICT`) |
| `exchange_rate` | `DECIMAL(12, 4)` | Rate snapshot |
| `amount_original` | `DECIMAL(14, 2)` | Amount in original currency |
| `debit` | `DECIMAL(14, 2)` | `DEFAULT 0.00` (**عليه** in YER) |
| `credit` | `DECIMAL(14, 2)` | `DEFAULT 0.00` (**له** in YER) |
| `balance_after` | `DECIMAL(14, 2)` | Running YER balance after this entry |
| `note` | `VARCHAR(255)` | `NULLABLE` |
| `device_created_at` | `TIMESTAMP` | |
| `created_at` | `TIMESTAMP` | `INDEX(customer_id, created_at)` |

---

### E. Settlement Cycles, Custody & Van Stock

#### 10. `settlement_cycles`
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `distributor_id` | `BIGINT UNSIGNED` | `FK -> users.id` (`RESTRICT`) |
| `status` | `ENUM('open','closed')` | `DEFAULT 'open'` |
| `opened_at` | `TIMESTAMP` | |
| `closed_at` | `TIMESTAMP` | `NULLABLE` |
| `closed_by` | `BIGINT UNSIGNED` | `NULLABLE`, `FK -> users.id` (`RESTRICT`) |
| `expected_cash` | `DECIMAL(14, 2)` | `DEFAULT 0.00` (YER) |
| `received_cash` | `DECIMAL(14, 2)` | `DEFAULT 0.00` (YER) |
| `cash_variance` | `DECIMAL(14, 2)` | `DEFAULT 0.00` (`received - expected`) |
| `notes` | `TEXT` | `NULLABLE` |
| `timestamps` | | `INDEX(distributor_id, status)` |

#### 11. `custodies` & `custody_items`
**`custodies`:**
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `client_uuid` | `CHAR(36)` | `UNIQUE` |
| `distributor_id` | `BIGINT UNSIGNED` | `FK -> users.id` (`RESTRICT`) |
| `settlement_cycle_id` | `BIGINT UNSIGNED` | `FK -> settlement_cycles.id` (`RESTRICT`) |
| `paper_invoice_number` | `VARCHAR(50)` | `INDEX` |
| `paper_invoice_total` | `DECIMAL(14, 2)` | YER |
| `calculated_total` | `DECIMAL(14, 2)` | YER |
| `is_matched` | `BOOLEAN` | `DEFAULT false` |
| `paper_photo_path` | `VARCHAR(255)` | Stored in `storage/app/private/custodies/{Y}/{m}/` |
| `is_locked` | `BOOLEAN` | `DEFAULT true` |
| `device_created_at` | `TIMESTAMP` | |
| `synced_at` | `TIMESTAMP` | `NULLABLE` |
| `timestamps` | | `INDEX(distributor_id, settlement_cycle_id)` |

**`custody_items`:**
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `custody_id` | `BIGINT UNSIGNED` | `FK -> custodies.id` (`RESTRICT`) |
| `product_id` | `BIGINT UNSIGNED` | `FK -> products.id` (`RESTRICT`) |
| `cartons_qty` | `INT UNSIGNED` | |
| `base_units_qty` | `INT UNSIGNED` | `cartons_qty * units_per_carton` |
| `carton_price_snapshot` | `DECIMAL(14, 2)` | YER |
| `line_total` | `DECIMAL(14, 2)` | YER |

#### 12. `van_stocks` *(Fast Current Stock Lookup)*
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `distributor_id` | `BIGINT UNSIGNED` | `FK -> users.id` (`RESTRICT`) |
| `product_id` | `BIGINT UNSIGNED` | `FK -> products.id` (`RESTRICT`) |
| `quantity_base_units` | `INT` | `DEFAULT 0` |
| `updated_at` | `TIMESTAMP` | `UNIQUE(distributor_id, product_id)` |

#### 13. `stock_movements` *(Append-Only Legal Stock Ledger)*
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `distributor_id` | `BIGINT UNSIGNED` | `FK -> users.id` (`RESTRICT`) |
| `product_id` | `BIGINT UNSIGNED` | `FK -> products.id` (`RESTRICT`) |
| `settlement_cycle_id` | `BIGINT UNSIGNED` | `FK -> settlement_cycles.id` (`RESTRICT`) |
| `movement_type` | `ENUM('custody_in','sale_out','return_in','damaged_out','settlement_carryover','admin_adjustment')` | |
| `reference_type` | `VARCHAR(40)` | e.g., `custody`, `invoice` |
| `reference_id` | `BIGINT UNSIGNED` | |
| `quantity_change` | `INT` | Positive for IN, Negative for OUT (base units) |
| `balance_after` | `INT` | Van stock after movement (base units) |
| `device_created_at` | `TIMESTAMP` | |
| `created_at` | `TIMESTAMP` | `INDEX(distributor_id, product_id, created_at)` |

---

### F. Sales, Payments, Sync & Audit

#### 14. `invoices` & `invoice_items`
**`invoices`:**
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `client_uuid` | `CHAR(36)` | `UNIQUE` |
| `invoice_number` | `VARCHAR(30)` | `UNIQUE` |
| `distributor_id` | `BIGINT UNSIGNED` | `FK -> users.id` (`RESTRICT`) |
| `customer_id` | `BIGINT UNSIGNED` | `FK -> customers.id` (`RESTRICT`) |
| `settlement_cycle_id` | `BIGINT UNSIGNED` | `FK -> settlement_cycles.id` (`RESTRICT`) |
| `payment_type` | `ENUM('cash','credit','partial')` | |
| `currency_code` | `CHAR(3)` | `FK -> currencies.code` (`RESTRICT`) |
| `exchange_rate` | `DECIMAL(12, 4)` | Rate snapshot |
| `subtotal_base` | `DECIMAL(14, 2)` | YER |
| `discount_total_base` | `DECIMAL(14, 2)` | `DEFAULT 0.00` (YER) |
| `grand_total_original` | `DECIMAL(14, 2)` | In invoice currency |
| `grand_total_base` | `DECIMAL(14, 2)` | In YER |
| `paid_amount_original` | `DECIMAL(14, 2)` | `DEFAULT 0.00` |
| `paid_amount_base` | `DECIMAL(14, 2)` | `DEFAULT 0.00` (YER) |
| `remaining_credit_base` | `DECIMAL(14, 2)` | `DEFAULT 0.00` (YER) |
| `reprint_count` | `SMALLINT UNSIGNED` | `DEFAULT 0` |
| `gps_lat` | `DECIMAL(10, 7)` | `NULLABLE` |
| `gps_lng` | `DECIMAL(10, 7)` | `NULLABLE` |
| `device_created_at` | `TIMESTAMP` | |
| `synced_at` | `TIMESTAMP` | `NULLABLE` |
| `timestamps` | | `INDEX(distributor_id, settlement_cycle_id, device_created_at)` |

**`invoice_items`:**
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `invoice_id` | `BIGINT UNSIGNED` | `FK -> invoices.id` (`RESTRICT`) |
| `product_id` | `BIGINT UNSIGNED` | `FK -> products.id` (`RESTRICT`) |
| `unit_type` | `ENUM('carton','small')` | |
| `quantity` | `INT UNSIGNED` | |
| `base_units_deducted` | `INT UNSIGNED` | |
| `unit_price_snapshot` | `DECIMAL(14, 2)` | YER |
| `is_clearance` | `BOOLEAN` | `DEFAULT false` |
| `clearance_discount_id` | `BIGINT UNSIGNED` | `NULLABLE`, `FK -> clearance_discounts.id` (`RESTRICT`) |
| `line_total_base` | `DECIMAL(14, 2)` | YER |

#### 15. `payments` *(Cash Receipts — "له")*
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `client_uuid` | `CHAR(36)` | `UNIQUE` |
| `receipt_number` | `VARCHAR(30)` | `UNIQUE` |
| `distributor_id` | `BIGINT UNSIGNED` | `FK -> users.id` (`RESTRICT`) |
| `customer_id` | `BIGINT UNSIGNED` | `FK -> customers.id` (`RESTRICT`) |
| `settlement_cycle_id` | `BIGINT UNSIGNED` | `FK -> settlement_cycles.id` (`RESTRICT`) |
| `invoice_id` | `BIGINT UNSIGNED` | `NULLABLE`, `FK -> invoices.id` (`RESTRICT`) |
| `currency_code` | `CHAR(3)` | `FK -> currencies.code` (`RESTRICT`) |
| `exchange_rate` | `DECIMAL(12, 4)` | Rate snapshot |
| `amount_original` | `DECIMAL(14, 2)` | |
| `amount_base` | `DECIMAL(14, 2)` | YER |
| `note` | `VARCHAR(255)` | `NULLABLE` |
| `device_created_at` | `TIMESTAMP` | |
| `synced_at` | `TIMESTAMP` | `NULLABLE` |
| `timestamps` | | `INDEX(distributor_id, settlement_cycle_id, device_created_at)` |

#### 16. `sync_batches` & `audit_logs`
**`sync_batches`:**
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `batch_uuid` | `CHAR(36)` | `UNIQUE` |
| `distributor_id` | `BIGINT UNSIGNED` | `FK -> users.id` (`RESTRICT`) |
| `items_count` | `SMALLINT UNSIGNED` | `DEFAULT 0` |
| `status` | `ENUM('processing','completed','partial_failed')` | `DEFAULT 'processing'` |
| `payload_summary` | `JSON` | `NULLABLE` |
| `error_log` | `JSON` | `NULLABLE` |
| `created_at` | `TIMESTAMP` | |
| `completed_at` | `TIMESTAMP` | `NULLABLE` |

**`audit_logs`:**
| Column | Type | Constraints / Notes |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PK, AUTO_INCREMENT` |
| `user_id` | `BIGINT UNSIGNED` | `FK -> users.id` (`RESTRICT`) |
| `action` | `VARCHAR(60)` | e.g., `invoice_reprint`, `rate_variance`, `price_mismatch` |
| `entity_type` | `VARCHAR(50)` | |
| `entity_id` | `BIGINT UNSIGNED` | `NULLABLE` |
| `old_values` | `JSON` | `NULLABLE` |
| `new_values` | `JSON` | `NULLABLE` |
| `is_red_flag` | `BOOLEAN` | `DEFAULT false` |
| `device_created_at` | `TIMESTAMP` | `NULLABLE` |
| `created_at` | `TIMESTAMP` | `INDEX(is_red_flag, created_at)` |

---

## 3. Offline Sync Order & ACID Locking Rules

When implementing `App\Services\Distributor\OfflineSyncService`:
1. Wrap each operation in `DB::transaction()`.
2. Process batch items in strict dependency order:
   1. `customers` (resolve `client_uuid` -> `id`)
   2. `custodies` (add stock to `van_stocks` + log `stock_movements`)
   3. `invoices` (deduct `van_stocks` with `lockForUpdate()`, log `stock_movements`, insert `debit` in `customer_ledger_entries`, and if `paid_amount_base > 0`, create linked `payment` + `credit` ledger entry, updating `customers.current_balance` with `lockForUpdate()`)
   4. `payments` (standalone collections -> insert `credit` in `customer_ledger_entries` + update `customers.current_balance`)
   5. `audit_logs` (reprints, warnings)
3. Always check `client_uuid` first: if it already exists, return `synced` silently (idempotent).
4. If the distributor's offline `exchange_rate` differs from current `currencies.exchange_rate`, accept the transaction using the distributor's snapshot rate AND log an `audit_logs` record (`action = 'rate_variance'`, `is_red_flag = true`).

---

## 4. Initial Seeders (`DatabaseSeeder`)
Seed realistic Yemeni data matching the Distributor PWA screens:
- **Currencies:** `YER` (`1.0000`, base), `SAR` (`530.0000`), `USD` (`2000.0000`).
- **Regions:** `المكلا`, `فوه`, `الشحر`, `الديس`.
- **Users:** 1 Admin (`مدير النظام`) + 1 Distributor (`أحمد باوزير`, region: `المكلا`).
- **Open Settlement Cycle:** 1 open cycle for `أحمد باوزير`.
- **Categories & Products:** `بسكويت أولكر` (5800/500, 12/carton), `عصير راني حبيبات` (4200/400, 12/carton), `شوكولاتة جالكسي ميني` (6000/550, 12/carton), `ويفر تيفاني` (4000/350, 12/carton).
- **Clearance Discount:** 1 active discount for `بسكويت أولكر` at `3500` YER (max 12 base units = 1 carton).
- **Customers & Van Stock:** Seed the 6 grocery stores and initial van stock matching the UI mockups.

---

## 5. Execution Checklist for Antigravity
1. Create all Migrations in strict foreign-key dependency order using `restrictOnDelete()`.
2. Create all Eloquent Models in `app/Models/` with proper `$casts`, relationships, and helper methods (e.g., `Product::formatStock(int $baseUnits): string`).
3. Create `DatabaseSeeder` with the realistic Jawas seed data above.
4. Run `php artisan migrate:fresh --seed` against MySQL (`jawas_sales`) and write PHPUnit tests verifying:
   - Base unit stock math (`formatStock`).
   - Multi-currency conversion & rate snapshot storage.
   - `client_uuid` uniqueness & `ON DELETE RESTRICT` integrity.