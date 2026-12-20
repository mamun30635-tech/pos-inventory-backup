# QA staging report

Command:

```bash
php tools/qa_staging_check.php
```

Scripts:

1. `tests/pdf_share_unified_update_568_test.php`
2. `tests/qa_tracker_test.php`
3. `tests/qa_locked_modules_test.php`
4. `tests/module_lock_check_test.php`
5. `tests/statement_sign_test.php`
6. `tests/legacy_module_regression_test.php`
7. `tests/safety_architecture_test.php`
8. `tests/customer_advance_accounts_test.php`
9. `tests/return_memo_statement_test.php`
10. `tests/morning_advance_draft_test.php`
11. `tests/pos_running_balance_test.php`
12. `tests/confirm_share_file_test.php`
13. `tests/pos_speed_test.php`
14. `tests/shop_rent_test.php`
15. `tools/module_lock_check.php`
16. `tools/syntax_check.php` (PHP, JS, JSON)

Hostinger browser matrix (desktop/mobile/tablet, login lockout, CSRF in the UI, print/PDF on a live memo) is **not** claimed here. Run those on staging after extract + install.php.

PHP 8.3: `php -l` via `syntax_check.php`. JavaScript: `node --check` including `kitab-ocr-core.js`.

Result on this tree (10.98.1248): **PASS** — 14 tests, module lock (11 folders, 9 files), syntax 1279 PHP/JS/JSON files.
