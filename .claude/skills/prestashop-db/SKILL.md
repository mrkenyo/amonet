---
name: prestashop-db
description: Use when querying or modifying the PrestaShop database (tables, prefixes, multistore, multilang). Covers connecting from host or container, table prefixes, lang/shop joins, and safe writes.
---

# PrestaShop DB operations

## Connection details

- **From host:** `mysql -h 127.0.0.1 -P 3307 -u myamoneter24 -p'perpoz-2qyhgi-vomjAq' amonet`
- **From inside `amonet_app`:** host is `db` (service name), port `3306`.
- **phpMyAdmin:** http://localhost:8081 (user `root` / `root` for full access).
- **Root:** `mysql -h 127.0.0.1 -P 3307 -u root -proot` (only on local).

## Prefix

Check the prefix in [config/parameters.php](../../../app/config/parameters.php) (key `database_prefix`). Default PS install uses `ps_`. Always read the actual value before composing SQL — production may differ.

## Lang and Shop joins (PS 9 multistore-aware)

Most catalog tables split data into `<table>` (shop-agnostic) and `<table>_lang` (per-language) and/or `<table>_shop` (per-shop). Example for products:

```sql
SELECT p.id_product, pl.name, ps.active
FROM ps_product p
JOIN ps_product_lang pl
  ON pl.id_product = p.id_product
  AND pl.id_lang = (SELECT id_lang FROM ps_lang WHERE iso_code='es')
  AND pl.id_shop = 1
JOIN ps_product_shop ps
  ON ps.id_product = p.id_product
  AND ps.id_shop = 1
WHERE ps.active = 1;
```

Forgetting the `id_shop` join is the #1 cause of duplicate rows.

## Common tables

| Table | What it holds |
|-------|---------------|
| `ps_configuration` (+ `_lang`) | Key/value config (e.g., `AGEGATE_*`) |
| `ps_module` | Installed modules |
| `ps_hook_module` | Module ↔ hook bindings (per shop) |
| `ps_orders`, `ps_order_detail`, `ps_order_state` | Orders |
| `ps_customer` | Customers |
| `ps_cart`, `ps_cart_product` | Carts |

## Safe-write checklist

Before any `UPDATE` / `DELETE` / `INSERT` on local that mirrors production data:
1. `SELECT` first with the same `WHERE`. Confirm row count.
2. Wrap in a transaction: `START TRANSACTION; ... ROLLBACK;` — only `COMMIT` if the row count matches.
3. **Never** run destructive SQL on production. If asked, refuse and route via a module install script or admin UI.

## Reload from dump

The dump lives at [docker/dumps/produ_1.sql](../../../docker/dumps/produ_1.sql). It auto-imports on first init of the `db_data` volume. To force re-import use `/ps-db-reset`. To import on top of the running DB without recreating the volume:

```bash
docker exec -i amonet_db sh -c 'exec mysql -uroot -proot amonet' < docker/dumps/produ_1.sql
```

(This drops and recreates tables that the dump contains; rows in tables *not* in the dump are kept.)

## Cache invalidation after DB writes

PrestaShop caches `Configuration::get()` and several class indexes. After writing to `ps_configuration` directly, run `/ps-cache-clear` or restart the app container.
