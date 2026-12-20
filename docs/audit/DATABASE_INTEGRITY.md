# Database integrity — APONSHOP POS 10.98.1248

## Installer vs backup

- New shop: `install.php` or `database/schema.sql` (247 CREATE, 0 shop INSERT).
- Live mavo12 dump and 2026-09-25 old POS dump contained real ledgers and were removed from the installer. Schema-only files remain for recovery of *table shapes*, not balances.

## Money invariants covered by tests (no live DB)

- Sale memo paper: inflated `SUM(debit)` (example 336340) must not print as previous due; `running_balance` path is preferred (`tests/pos_running_balance_test.php`).
- Return due: previous − return amount (`tests/return_memo_statement_test.php`).
- Customer opening due is ledger debit; opening advance is ledger credit plus `account_credit(..., 'customer_advance')` (`tests/customer_advance_accounts_test.php`).
- Morning HRM advance draft does not change `advance_balance` or cash; close is settle/post (`tests/morning_advance_draft_test.php`).
- Statement display signs do not change arithmetic (`tests/statement_sign_test.php`).
- Purchase stamp invariant remains in `tools/test_purchase_balance_invariant.php`.

## Duplicate transactions

Easy Update and money handlers already claim idempotency tokens inside the same InnoDB transaction (see `docs/SAFE_UPDATE_AND_MODULE_ISOLATION.md`). Draft-advance replay uses `idempotency_token`. This audit did not add a second posting path.

## Customer/supplier ledger match on staging

Requires the shop database. After install, use Daily Audit / ledger pages. Do not import the removed live dumps onto a new domain.
