# বিক্রয় ফেরত — All-in-One

## Canonical entry point

`/modules/returns/index.php` → `/modules/returns/v2/dashboard.php`

The dashboard loads `unified_dashboard.php`. It contains:

1. the unified multi-item return/exchange form;
2. dashboard KPI cards;
3. the current and legacy transaction register.

No Sales Return tab bar is rendered. Old bookmarked `workspace.php` and
`add.php` routes redirect to the unified form.

## Active files

- `v2/unified_dashboard.php` — server-rendered page and register data
- `v2/unified-return.css` — responsive, high-contrast presentation
- `v2/unified-return.js` — customer/product search and client calculation
- `v2/actions/save_unified_return.php` — transactional save endpoint
- `v2/actions/search_*.php` — unified lookup endpoints
- `v2/view.php` — return memo/detail
- `return_report.php` — printable report
- `includes/return_v2_functions.php` — stock and existing customer-ledger logic

Registered customers must continue through the existing customer-ledger
Receivable adjustment path. Do not duplicate that accounting logic in UI code.

## Compatibility

The older v2 form pages and actions remain temporarily available for direct
bookmarks and old POST fallbacks, but they are not linked by the unified page.
The obsolete v1 form fragments and iframe/tab workspace partials were removed.
