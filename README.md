# APONSHOP POS

Shop POS, purchase, stock, ledgers, HRM, and accounts. Version **10.98.1248**.

This tree is an installer for a **new** shop. It does not contain live customer, sales, SMS, or user rows.

## Install

See `INSTALL.txt` / `INSTALL_BN.txt`.

1. Extract `Aponshop_POS_STACK_UPDATE.zip` so `public_html/` is the web root.
2. Create an empty MySQL/MariaDB database.
3. Open `/install.php` and enter this domain plus database credentials. That writes `.env` (mode 0600) and creates tables from the master schema.
4. Sign in with the admin created on that form. Change the password immediately.
5. Optional local run (after `.env` exists):

```bash
cp .env.example .env
# set DB_NAME / DB_USER / DB_PASS / APP_URL
php -S 127.0.0.1:3847 server.php
```

Do **not** import `sql/u718102670_aponshop_hrm.sql` or `data/old_pos_20260925.sql` — those dumps are not in this package. Schema-only stand-ins are documented in `docs/DATABASE_PACKAGES.md`.

## QA before staging

```bash
php tools/qa_staging_check.php
php tools/module_lock_check.php
php tools/syntax_check.php
```

## Updates

Settings → Easy Update. ZIP root must be `public_html/`. `.env`, `uploads/`, and `logs/` are never overwritten. A database dump is required before apply; failure rolls files back.

Finished money modules are listed in `MODULE_LOCK.txt`. Unlock one folder in `MODULE_UNLOCK.txt` for a single job, then delete that file (never commit it).
