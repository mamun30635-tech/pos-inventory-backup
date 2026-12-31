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

## Standard UI Rules

1. **Color Theme:** Primary green (`#15803d`), hover (`#166534`), active (`#14532d`), solid white/light gray backgrounds (`#ffffff` / `#f8fafc`), and red only for dues/alerts.
2. **Full-Width Layout:** `width: 100%`, `max-width: none`, balanced minimal padding, and no unnecessary empty side gaps.
3. **Clean Interface:** Remove duplicate or redundant buttons (e.g., extra Home/Share/Download cards when top navigation already exists).
4. **Mobile Responsive & Table Layout:** Use compact 2x2 grids or wrapped toolbars on mobile; avoid inner vertical scrolling (`overflow-y: auto`) on ledger/statement tables so all rows expand naturally; keep receipt/memo PNG capture fixed width (`540px`) with bold typography.
5. **Reference Match:** Follow the finalized `modules/suppliers/statement.php`, `modules/suppliers/ledger.php`, and `#PAY-010068` receipt style.
