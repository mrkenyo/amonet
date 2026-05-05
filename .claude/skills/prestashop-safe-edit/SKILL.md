---
name: prestashop-safe-edit
description: Use when the user asks to modify PrestaShop behavior (controllers, classes, hooks, templates) so changes survive core upgrades. Routes the change to override/, a module, or the active theme — never the core.
---

# PrestaShop safe-edit routing

PrestaShop 9.0.2 is upgraded by replacing core files. **Direct edits to the core are wiped on every upgrade.** Route every change to one of these layers:

## Decision tree

1. **Frontend HTML/CSS/JS only?** → Edit the active theme `themes/thecosmetic/` (templates, `assets/`, `_dev/`). For shared partials, copy from `themes/classic/` only the file you need to override.
2. **New behavior tied to a hook, AJAX endpoint, or admin screen?** → Add or extend a module under `modules/` (or extend the custom one in `altres/ps_agegate/`).
3. **Tweak to an existing PrestaShop class or controller?** → Create the override under `override/classes/...` or `override/controllers/...`. The class extends the core class with the same name; only declare the methods you change. After creating an override, delete `var/cache/prod/class_index.php` so the autoloader picks it up.
4. **Schema change (new table, new column)?** → Do it in a module's `install()` / `upgrade-X.Y.Z.php` so it's reproducible. Never `ALTER TABLE` by hand on prod.
5. **Configuration value (text, toggle, URL)?** → Use `Configuration::updateValue()` / `Configuration::get()`, surfaced from a module's `getContent()`. Never hardcode.

## Forbidden paths (treat as read-only)

- `classes/`, `controllers/`, `src/PrestaShopBundle/**`, `src/Adapter/**`, `src/Core/**`
- `admin541nrkyryybqg03nvdp/themes/default/**` (admin theme)
- `vendor/**`, `tools/**`, `app/AppKernel.php`

If a change *must* touch one of these, stop and ask the user — likely the right move is a module hook or a Symfony service decoration instead.

## After any change

1. Clear cache: `docker exec amonet_app sh -c 'rm -rf var/cache/* cache/smarty/compile/* cache/smarty/cache/*'`
2. If you added an override: also delete `var/cache/prod/class_index.php`.
3. Reload the affected page locally (http://localhost:8080) and confirm no 500 in `docker logs amonet_app`.

## Existing customizations in this repo

- [override/classes/controller/ProductListingFrontController.php](../../../override/classes/controller/ProductListingFrontController.php) — already overridden once. Extend it before adding a new override at the same path.
- [altres/ps_agegate/](../../../altres/ps_agegate/) — custom age-gate module. Lives outside `modules/` on purpose; copy or symlink into `modules/ps_agegate/` for local install.
