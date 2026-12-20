# Security audit — APONSHOP POS 10.98.1248

Static review of this tree. Hostinger staging login was not exercised from this environment.

## Authentication and sessions

- Login throttle: `includes/login_lockout.php` (per user and IP, durable table — not cookie-only).
- Session cookies set in `includes/config.php` with HTTPS detection; `FORCE_HTTPS` from `.env`.
- CSRF: `csrf_verify()` uses `hash_equals`. JSON APIs get a 403 envelope.
- Password hashing uses `password_hash`. Installer no longer documents a shared default password.
- `install.php` refuses to stay open once tables exist; `.env` is chmod 0600.

## Injection and XSS

- Money and party writes in sales/purchase/returns generally use mysqli prepared statements.
- Output helpers (`ame_memo_h`, `shop_rent_e`, `htmlspecialchars`) exist; not every legacy echo is guaranteed escaped — treat remaining `echo $var` in old pages as follow-up, not a formula change.
- File uploads on customer create check MIME via `finfo` and cap size.

## Authorization

- Module circuit breaker: `module_controls` + Settings → Module protection.
- `MODULE_LOCK.txt` + `php tools/module_lock_check.php` block unapproved edits to finished money modules.
- Easy Update skips `.env`, `includes/db.php`, `uploads/`, `logs/`, ledger lock files, sealed POS layout.

## Data exposure (this release)

- Removed live INSERT dumps from the installer (phones, names, activity logs, login_attempts).
- `sql/` and `tests/` deny HTTP via `.htaccess`.
- `.env` is gitignored and not in the ZIP.

## Residual risk

- Public marketing pages still have shop-identity fallbacks for the original workshop when settings are empty.
- `login_reset.pending` is a powerful flag; keep `storage/` unreadable on the web.
- Full SQL injection/XSS proof of every endpoint needs authenticated staging traffic (Part 04 of the audit spec).
