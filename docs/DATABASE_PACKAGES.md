# Database packages

## Canonical installer (new shop)

`database/schema.sql` — 247 `CREATE TABLE` statements, **0 INSERT** of shop rows. Same bytes as `sql/aponshop_empty_tables.sql` (alias for old notes).

`install.php` creates tables on an empty database and writes `.env`. Prefer that path.

## Additive (existing shop)

`sql/aponshop_full_schema.sql` — older additive `CREATE TABLE IF NOT EXISTS` / column adds. Does not drop or truncate. Not for a blank install.

`migrations/*.sql` — versioned additive patches. Easy Update still requires a SQL dump first.

## Reference only

`database/schema-reference.sql` — 2026-10-02 structure snapshot. Do not import over production.

`data/old_pos_schema_only.sql` — table shapes from the 2026-09-25 legacy POS dump (`old_pos_20260925.sql`). Original file had 72 CREATE + **580 INSERT** (sale, sale_item, customer, purchase, user_info). Rows were live shop history, not seed data. Removed from the installer.

`sql/legacy_hostinger_schema_reference.sql` — table shapes from Hostinger database `u718102670_aponshop_hrm` (account used on mavo12.online). Original file had 244 CREATE + **1,092 INSERT** including `sales`, `sale_items`, `customers`, `customer_ledger`, `users`, `login_attempts`, `sms_log`. Removed from the installer.

## Private migration archive (not in this ZIP)

Keep the original dumps only if you must rebuild that specific shop:

- `data/old_pos_20260925.sql` — previous POS recovery
- `sql/u718102670_aponshop_hrm.sql` — mavo12.online / Hostinger user `u718102670` live snapshot

Store them outside the web root, never in a public installer ZIP.
