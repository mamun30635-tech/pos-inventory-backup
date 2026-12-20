# Partner Statement — Money Invariants (APONSHOP)

**Module:** `modules/accounts/partner_sales_share.php` (print/share/PDF).  
**Engine:** `includes/partner_accounting.php` — all amounts are server-side.

## Single source of truth

| UI area | Amount source |
|---------|----------------|
| Opening, profit, expense, draw, balance per partner | `pa_statement_period_summary()` / multi-month book aggregate |
| Expense voucher lines + tab grand total | `pa_expense_lines()` + reconcile via `pa_statement_expense_grand()` |
| Sales/purchase detail tabs | `pa_ledger_*_lines()`; footers use `pa_period_totals()` when rows truncated (`more`) |
| Partner column splits on lines | `pa_share_cuts()` + `pa_split_rows()` with ledger targets (last row absorbs paisa gap) |
| Carry / net pills | `pa_statement_derived_totals()` |

## Formulas (must match everywhere)

- **মুখ্য যোগফল** = opening Σ + profit Σ (`pa_money`, 2 decimals).
- **নিট ফান্ড মোট (`fund_net`)** = মুখ্য যোগফল − canonical expense = সাবেক + লাভ − খরচ (ফান্ড সমাপনী; primary UI).
- **নিট মোট (carry net)** = same as `fund_net`.
- **Period net** = profit Σ − expense Σ (ledger cuts).
- **সর্বমোট** = Σ partner month-end book `total` (includes draw / capital adjustments in `other`).
- **Gold / month-close formula** must show **all** terms: `open + profit − expense − draw ± other = total` via `pa_statement_grand_formula_parts()` (never omit capital adjustment when profit is shown).

Per partner: `total ≈ open + profit − exp − draw + other` (tolerance ≤ 0.03 for rounding).

## Rounding

- All money: `pa_money()` → 2 decimal places.
- 50/50 (or configured %): last partner absorbs remainder in `pa_share_cuts()`.
- Display: Bengali digits optional; signs via `−` prefix for negatives.

## What this page must NOT do

- POST or mutate `partner_acct_expenses`, sales, capital tables.
- Accept client-calculated totals.
- Use `zip -j` for patch paths (unrelated but protects deploy).

## Regression checks

- CLI: `php tools/test_partner_statement_integrity.php` (split + derived math).
- Runtime: `pa_statement_integrity_report()` logs warnings to `error_log` (read-only).

## UI contract (1049+)

- Tabs: sales / expense / purchase share `pst-table` layout.
- Summary carry pills: opening → profit → carry; then carry − expense → net + grand.
- Empty expense: message row, zero amounts — no fake vouchers.