# Bug fix report — APONSHOP POS 10.98.1248

Business rules, ledger formulas, and POS layout were not rewritten. Fixes target installer safety, syntax, QA, and known-password exposure.

## 1. JavaScript syntax — `assets/js/kitab-ocr-core.js`

Character class `[্-ৄ]` was a range **out of order** (U+09CD then U+09C4). Bengali OCR glue now uses combining marks in code-point order: nukta, া–ৄ, ে/ৈ, ো–্, ৗ. Consonant class `ক-হড়ঢ়য়` is unchanged.

## 2. Missing QA tests

`tools/qa_staging_check.php` expected 14 files under `tests/`. Each file now asserts real module contracts (share File API, QA tracker JSONL, lock parser, statement U+2212, return due formula, draft advance does not move cash, memo running_balance vs inflated SUM, SPEED indexes, shop-rent helpers). Empty “always PASS” tests were not used.

## 3. Module lock

`MODULE_LOCK.txt` was missing. Restored finished money modules and ledger files. `module_lock_check.php` now strips a `public_html/` git prefix so the lock matches this ZIP layout. `MODULE_UNLOCK.txt` remains gitignored; unlocking `modules/` as a whole is still rejected.

## 4. Live SQL dumps in the installer ZIP

| File | CREATE | INSERT | Whose data |
|---|---:|---:|---|
| `data/old_pos_20260925.sql` | 72 | 580 | Legacy POS (sale, customer, purchase) dated 2026-09-25 |
| `sql/u718102670_aponshop_hrm.sql` | 244 | 1,092 | Hostinger DB `u718102670_aponshop_hrm` (mavo12.online), including customers, sales, users, SMS, login_attempts |

Those files are **removed** from the installer. Schema-only stand-ins remain. Docs no longer claim “no live rows” while shipping INSERTs.

## 5. Duplicate schema files

Master for a **new** shop: `database/schema.sql` (identical alias `sql/aponshop_empty_tables.sql`). Additive old-shop file: `sql/aponshop_full_schema.sql`. Reference snapshot: `database/schema-reference.sql`. ZIP root no longer has a third `database/schema.sql` beside `public_html/`.

## 6. ZIP layout

Installer ZIP root is only `public_html/`. `INSTALL.txt` / `INSTALL_BN.txt` live inside it. Hostinger extract at account root places the app in `public_html/`.

## 7. Known default password

README and reset helpers no longer ship `AponShop#2026`. CLI reset requires `--password=` or prints a one-time random password. Pending login reset sets `must_change_password = 1`.

## 8. Domain / cron

Public origin and robots fallback follow `APP_URL` / `LIVE_DOMAIN` via `ame_live_url()`. Settings cron example uses this install’s path, not `/home/u718102670/domains/mavo12.online/...`.

## 9. Performance (additive)

`includes/perf_indexes.php` now also ensures shop-rent indexes already declared in `shop_rent_ensure()`. No query semantics changed.
