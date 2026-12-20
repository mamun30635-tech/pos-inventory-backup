# Performance report — APONSHOP POS 10.98.1248

Existing SPEED.txt rules remain in force (gzip, POS CSS only on POS, image caps, keep-warm, no caching of sales/stock/ledger).

## Indexes

`ame_perf_index_list()` covers sales, items, customers, suppliers, products, payments, workshop, and now shop-rent charge/agreement lookup. Indexes are created only when missing (`SHOW INDEX` first).

## What was not rewritten

N+1 query hunts inside locked sales/purchase modules were not refactored: changing those queries can move money. Large report timing needs a Hostinger staging database.

## Checks in CI/QA

`tests/pos_speed_test.php` asserts SPEED.txt, mod_deflate, core indexes, and that sale-desk-lock CSS is not linked from the global header.
