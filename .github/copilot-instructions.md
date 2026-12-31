# LOCKED MODULES

The memo system, purchase system, and supplier payment/live-balance system are locked. Do NOT modify, refactor, or otherwise alter these modules in any future task unless the user explicitly unlocks them.

The locked files are:
- `includes/purchase_functions.php`
- `includes/supplier_settlement.php`
- `includes/purchase_memo_sheet.php`

The following files are also **LOCKED**. Never edit, reformat, or refactor
any of them unless the user explicitly says `UNLOCK: <filename>` for that file:

- `includes/purchase_memo_sheet.php`
- `modules/suppliers/statement.php`
- `modules/suppliers/ledger.php`

An `[UNLOCK]` PR title permits the automated check to pass, but does not replace
the user's explicit file-specific unlock instruction for AI sessions.
