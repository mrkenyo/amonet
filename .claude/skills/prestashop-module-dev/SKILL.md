---
name: prestashop-module-dev
description: Use when creating or modifying a PrestaShop 9 module (hooks, install/uninstall, getContent admin form, AJAX, multilanguage config, upgrades). Covers manifest, hooks, configuration storage, ajax controllers and CSRF.
---

# Building / modifying PrestaShop 9 modules

Reference the existing custom module [altres/ps_agegate/](../../../altres/ps_agegate/) — it already implements the full pattern (install, hooks, multilang config, AJAX with CSRF, asset injection, upgrade scripts).

## Anatomy of a compliant PS 9 module

```
my_module/
├── config.xml                # display name, version, author, tab
├── my_module.php             # main class (extends Module)
├── controllers/front/*.php   # public controllers (FrontController)
├── controllers/admin/*.php   # back-office controllers (AdminController)
├── views/templates/{hook,front,admin}/*.tpl
├── views/{css,js,img}/
├── upgrade/upgrade-X.Y.Z.php # one file per version bump
├── translations/             # XLF translations
└── README.md
```

## Required boilerplate in `*.php`

```php
if (!defined('_PS_VERSION_')) { exit; }

class My_Module extends Module
{
    public function __construct() {
        $this->name = 'my_module';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Tomeu Marqueño';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;
        parent::__construct();
        $this->displayName = $this->trans('...', [], 'Modules.MyModule.Admin');
        $this->description = $this->trans('...', [], 'Modules.MyModule.Admin');
    }

    public function install() {
        return parent::install()
            && $this->registerHook('displayHeader')
            && $this->registerHook('displayBeforeBodyClosingTag')
            && Configuration::updateValue('MYMOD_KEY', 'default');
    }

    public function uninstall() {
        return parent::uninstall() && Configuration::deleteByName('MYMOD_KEY');
    }
}
```

## Hooks commonly used in this project

- `displayHeader` — inject CSS/JS in `<head>`.
- `displayBeforeBodyClosingTag` — inject HTML/JS just before `</body>` (used by `ps_agegate`).
- `actionFrontControllerSetMedia` — preferred way to register `$this->context->controller->registerStylesheet(...)` / `registerJavascript(...)` in PS 9.
- `displayProductListFunctionalButtons`, `displayProductAdditionalInfo` — product page injection.

## Multilanguage config (pattern from ps_agegate)

```php
protected const LANG_KEYS = ['MYMOD_TITLE', 'MYMOD_MESSAGE'];

// Save:
foreach (Language::getLanguages(false) as $lang) {
    Configuration::updateValue('MYMOD_TITLE', [$lang['id_lang'] => Tools::getValue('MYMOD_TITLE_'.$lang['id_lang'])], true);
}

// Read in front:
$title = Configuration::get('MYMOD_TITLE', $this->context->language->id);
```

## AJAX endpoints (PS 9 style)

Front controller in `controllers/front/confirm.php`:

```php
class MyModuleConfirmModuleFrontController extends ModuleFrontController
{
    public $ajax = true;
    public function postProcess() {
        if (!Tools::getIsset('token') || !Tools::getValue('token') === Tools::getToken(false)) {
            $this->ajaxRender(json_encode(['error' => 'invalid token']));
            return;
        }
        // ... do work ...
        $this->ajaxRender(json_encode(['ok' => true]));
    }
}
```

Front-end calls it via `prestashop.urls.pages.module/<module>/<controller>` — never hardcode the URL.

## Upgrade scripts

When bumping `$this->version`, create `upgrade/upgrade-1.0.1.php`:

```php
function upgrade_module_1_0_1($module) {
    return Configuration::updateValue('MYMOD_NEWFLAG', 0);
}
```

Triggered automatically when the admin clicks "Upgrade module".

## After editing module code

1. From back office: **Modules → Module Manager → my_module → Reset / Upgrade**.
2. Or CLI: `docker exec amonet_app php -r "require 'config/config.inc.php'; Module::getInstanceByName('my_module')->reset();"` (rare).
3. Clear cache (see `prestashop-safe-edit` skill).
