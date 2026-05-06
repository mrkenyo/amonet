<?php
/**
 * amonet · deploy — installer / hook swapper
 *
 * Author: Tomeu Marqueño
 *
 * Idempotent script that:
 *   1. Copies (if missing) the amonet_boutique theme + amonet_* modules from /altres/ into
 *      themes/ and modules/ respectively.
 *   2. Installs every amonet_* module that is not yet installed.
 *   3. Detaches the legacy modules listed in $detachMap from the hooks the new theme uses.
 *   4. Attaches the amonet_* modules to their target hooks (and optional position).
 *   5. Optionally activates the amonet_boutique theme (--activate).
 *
 * Run inside the app container:
 *   docker exec amonet_app php altres/tools/amonet-deploy.php
 *   docker exec amonet_app php altres/tools/amonet-deploy.php --activate
 *   docker exec amonet_app php altres/tools/amonet-deploy.php --dry-run
 *
 * Re-running is safe: every step checks current state before mutating.
 */

declare(strict_types=1);

// --- Bootstrap PrestaShop ----------------------------------------------------
$psRoot = realpath(__DIR__ . '/../..');
if ($psRoot === false || !is_file($psRoot . '/config/config.inc.php')) {
    fwrite(STDERR, "ERROR: PrestaShop config not found. Expected at {$psRoot}/config/config.inc.php\n");
    exit(1);
}

define('_PS_ADMIN_DIR_', $psRoot . '/admin541nrkyryybqg03nvdp');
require $psRoot . '/config/config.inc.php';

// --- Args --------------------------------------------------------------------
$args = $_SERVER['argv'] ?? [];
$dryRun  = in_array('--dry-run', $args, true);
$activate = in_array('--activate', $args, true);
$verbose = in_array('-v', $args, true) || in_array('--verbose', $args, true);

function info(string $msg): void { fwrite(STDOUT, "[ok]   $msg\n"); }
function warn(string $msg): void { fwrite(STDOUT, "[warn] $msg\n"); }
function step(string $msg): void { fwrite(STDOUT, "\n=== $msg ===\n"); }
function dbg(bool $v, string $msg): void { if ($v) fwrite(STDOUT, "[..]   $msg\n"); }

// =============================================================================
// CONFIG — what to deploy
// =============================================================================

$themeName = 'amonet_boutique';

// Modules we ship and want enabled+attached.
$amonetModules = [
    'amonet_utilitybar',
    'amonet_hero',
    'amonet_valuebar',
    'amonet_universes',
    'amonet_bestsellers',
    'amonet_manifesto',
    'amonet_diario',
    'amonet_reassurance',
];

// Hook map: hook => [module, module, ...] (in order).
// The script registers each module to its hook AFTER detaching legacy ones below.
$attachMap = [
    'displayNav1' => [
        'amonet_utilitybar',
    ],
    'displayHome' => [
        'amonet_hero',
        'amonet_valuebar',
        'amonet_universes',
        'amonet_bestsellers',
        'amonet_manifesto',
        'amonet_diario',
    ],
    'displayProductAdditionalInfo' => [
        'amonet_reassurance',
    ],
    'displayShoppingCartFooter' => [
        'amonet_reassurance',
    ],
];

// Hooks where we want a clean slate of legacy/3rd-party modules.
// For each hook, every module NOT in $amonetModules gets unhooked.
// Hooks not listed here are left untouched.
$cleanHooks = [
    'displayNav1',
    'displayHome',
    'displayHomeHero',
];

// Specific legacy modules to remove from specific hooks (more surgical).
// Use this when you want to preserve OTHER modules on the same hook
// but only kick out the listed ones.
$detachMap = [
    'displayProductAdditionalInfo' => [
        'blockreassurance', // it's the official one — we replace it with amonet_reassurance
    ],
    'displayShoppingCartFooter' => [
        'blockreassurance',
    ],
    'displayHome' => [
        'welcome',
        'gamification',
    ],
];

// Modules to fully disable (all their hooks).
$modulesToDisable = [
    'welcome',
    'gamification',
    'ps_distributionapiclient',
];

// =============================================================================
// HELPERS
// =============================================================================

function copyTreeIfMissing(string $src, string $dst, bool $dryRun): bool
{
    if (!is_dir($src)) {
        warn("source missing: $src");
        return false;
    }
    if (is_dir($dst)) {
        info("already present: " . basename($dst));
        return true;
    }
    if ($dryRun) {
        info("would copy: $src → $dst");
        return true;
    }

    @mkdir($dst, 0755, true);
    $iter = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($src, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($iter as $item) {
        $rel = substr($item->getPathname(), strlen($src) + 1);
        $target = $dst . DIRECTORY_SEPARATOR . $rel;
        if ($item->isDir()) {
            @mkdir($target, 0755, true);
        } else {
            copy($item->getPathname(), $target);
            @chmod($target, 0644);
        }
    }
    info("copied: $src → $dst");
    return true;
}

function moduleIsInstalled(string $name): bool
{
    // PS 9 deprecated Module::isInstalled() — query the module table directly.
    return (int) Db::getInstance()->getValue(
        'SELECT id_module FROM ' . _DB_PREFIX_ . 'module WHERE name = "' . pSQL($name) . '"'
    ) > 0;
}

function installIfMissing(string $name, bool $dryRun): bool
{
    if (moduleIsInstalled($name)) {
        $m = Module::getInstanceByName($name);
        if ($m && !(int) $m->active) {
            if ($dryRun) {
                info("would enable: $name");
                return true;
            }
            $m->enable();
            info("enabled: $name");
            return true;
        }
        info("installed: $name");
        return true;
    }
    if ($dryRun) {
        info("would install: $name");
        return true;
    }
    $m = Module::getInstanceByName($name);
    if (!$m) {
        warn("module dir not found in modules/: $name (run copy step first)");
        return false;
    }
    try {
        $ok = $m->install();
    } catch (Throwable $e) {
        // PS 9 in CLI sometimes throws "Call to a member function get() on null"
        // from SymfonyContainer::getInstance() during the post-install lang sync.
        // The row in {prefix}_module is usually written before the throw, so the
        // module is effectively registered — step 7b will seed Configuration
        // defaults that the truncated install() never reached.
        warn("install threw (CLI quirk, likely benign): $name — " . $e->getMessage());
        warn("   → defaults will be seeded in step 7b");
        return false;
    }
    if (!$ok) {
        warn("install returned false: $name (check module install() body)");
        return false;
    }
    info("installed: $name");
    return true;
}

/**
 * Detach a module from a hook (idempotent, multistore-aware for current shop).
 */
function detachModule(string $moduleName, string $hookName, bool $dryRun): bool
{
    $idModule = (int) Module::getModuleIdByName($moduleName);
    if ($idModule <= 0) {
        return false; // module not installed, nothing to detach
    }
    $idHook = (int) Hook::getIdByName($hookName);
    if ($idHook <= 0) {
        return false;
    }
    $idShop = (int) Context::getContext()->shop->id;
    $exists = (int) Db::getInstance()->getValue(
        'SELECT COUNT(*) FROM ' . _DB_PREFIX_ . 'hook_module
         WHERE id_module = ' . $idModule . ' AND id_hook = ' . $idHook . ' AND id_shop = ' . $idShop
    );
    if ($exists === 0) {
        return false;
    }
    if ($dryRun) {
        info("would detach: $moduleName from $hookName");
        return true;
    }
    Db::getInstance()->delete(
        'hook_module',
        'id_module = ' . $idModule . ' AND id_hook = ' . $idHook . ' AND id_shop = ' . $idShop
    );
    info("detached: $moduleName from $hookName");
    return true;
}

function attachModule(string $moduleName, string $hookName, int $position, bool $dryRun): bool
{
    $m = Module::getInstanceByName($moduleName);
    if (!$m) {
        warn("attach skipped (module missing): $moduleName");
        return false;
    }
    $idHook = (int) Hook::getIdByName($hookName);
    if ($idHook <= 0) {
        warn("attach skipped (hook unknown): $hookName");
        return false;
    }
    $idShop = (int) Context::getContext()->shop->id;
    $exists = (int) Db::getInstance()->getValue(
        'SELECT COUNT(*) FROM ' . _DB_PREFIX_ . 'hook_module
         WHERE id_module = ' . (int) $m->id . ' AND id_hook = ' . $idHook . ' AND id_shop = ' . $idShop
    );
    if ($exists > 0) {
        // already attached — just re-position
        if ($dryRun) {
            info("would reposition: $moduleName on $hookName at #$position");
            return true;
        }
        Db::getInstance()->update(
            'hook_module',
            ['position' => $position],
            'id_module = ' . (int) $m->id . ' AND id_hook = ' . $idHook . ' AND id_shop = ' . $idShop
        );
        info("repositioned: $moduleName on $hookName at #$position");
        return true;
    }
    if ($dryRun) {
        info("would attach: $moduleName on $hookName at #$position");
        return true;
    }
    if (!$m->registerHook($hookName)) {
        warn("registerHook failed: $moduleName on $hookName");
        return false;
    }
    Db::getInstance()->update(
        'hook_module',
        ['position' => $position],
        'id_module = ' . (int) $m->id . ' AND id_hook = ' . $idHook . ' AND id_shop = ' . $idShop
    );
    info("attached: $moduleName on $hookName at #$position");
    return true;
}

function listModulesOnHook(string $hookName): array
{
    $idHook = (int) Hook::getIdByName($hookName);
    if ($idHook <= 0) return [];
    $idShop = (int) Context::getContext()->shop->id;
    $rows = Db::getInstance()->executeS(
        'SELECT m.name FROM ' . _DB_PREFIX_ . 'hook_module hm
         JOIN ' . _DB_PREFIX_ . 'module m ON m.id_module = hm.id_module
         WHERE hm.id_hook = ' . $idHook . ' AND hm.id_shop = ' . $idShop . '
         ORDER BY hm.position'
    );
    return array_map(static fn($r) => $r['name'], $rows ?: []);
}

// =============================================================================
// MAIN
// =============================================================================

step('Pre-flight');
echo "  shop:        " . Context::getContext()->shop->name . " (id=" . Context::getContext()->shop->id . ")\n";
echo "  ps version:  " . _PS_VERSION_ . "\n";
echo "  prefix:      " . _DB_PREFIX_ . "\n";
echo "  dry-run:     " . ($dryRun ? 'yes' : 'no') . "\n";
echo "  activate:    " . ($activate ? 'yes' : 'no') . "\n";

// 1. Copy artefacts from altres/ into the live tree
step('1 · Copying theme + modules from altres/ into PrestaShop tree');

$src = $psRoot . '/altres';
copyTreeIfMissing($src . '/themes/' . $themeName, $psRoot . '/themes/' . $themeName, $dryRun);
foreach ($amonetModules as $mod) {
    copyTreeIfMissing($src . '/modules/' . $mod, $psRoot . '/modules/' . $mod, $dryRun);
}
// ps_agegate too (lives in altres/ in this repo)
copyTreeIfMissing($src . '/ps_agegate', $psRoot . '/modules/ps_agegate', $dryRun);

// 2. Install modules
step('2 · Installing amonet_* modules (and ps_agegate)');
foreach (array_merge($amonetModules, ['ps_agegate']) as $mod) {
    installIfMissing($mod, $dryRun);
}

// 3. Disable legacy modules entirely
step('3 · Disabling legacy modules');
foreach ($modulesToDisable as $mod) {
    if (!moduleIsInstalled($mod)) {
        info("not installed (skip): $mod");
        continue;
    }
    $m = Module::getInstanceByName($mod);
    if ($m && (int) $m->active === 1) {
        if ($dryRun) {
            info("would disable: $mod");
            continue;
        }
        $m->disable();
        info("disabled: $mod");
    } else {
        info("already disabled: $mod");
    }
}

// 4. Clean hooks (kick out everything that is not amonet on the listed hooks)
step('4 · Cleaning hooks (removing non-amonet modules)');
foreach ($cleanHooks as $hook) {
    $current = listModulesOnHook($hook);
    if (!$current) {
        info("$hook: empty");
        continue;
    }
    foreach ($current as $modName) {
        if (in_array($modName, $amonetModules, true)) continue;
        detachModule($modName, $hook, $dryRun);
    }
}

// 5. Surgical detach of specific legacy modules from specific hooks
step('5 · Surgical detach (legacy → hook)');
foreach ($detachMap as $hook => $mods) {
    foreach ($mods as $mod) {
        detachModule($mod, $hook, $dryRun);
    }
}

// 6. Attach amonet_* modules to their target hooks (in order)
step('6 · Attaching amonet_* modules in order');
foreach ($attachMap as $hook => $mods) {
    $pos = 1;
    foreach ($mods as $mod) {
        attachModule($mod, $hook, $pos, $dryRun);
        $pos++;
    }
}

// 7. Activate theme
if ($activate) {
    step('7 · Activating theme amonet_boutique');
    if ($dryRun) {
        info("would activate theme: $themeName");
    } else {
        // PS 9 stores the active theme name on the shop row itself.
        // Bypass ThemeManager (its bootstrap is fragile in CLI) and write directly.
        $idShop = (int) Context::getContext()->shop->id;
        Db::getInstance()->update(
            'shop',
            ['theme_name' => pSQL($themeName)],
            'id_shop = ' . $idShop
        );
        $current = Db::getInstance()->getValue(
            'SELECT theme_name FROM ' . _DB_PREFIX_ . 'shop WHERE id_shop = ' . $idShop
        );
        if ($current === $themeName) {
            info("theme enabled: $themeName (shop.theme_name updated)");
        } else {
            warn("theme activation may have failed (shop.theme_name = $current)");
            warn("→ activate manually from Back Office → Design → Theme & Logo");
        }
    }
}

// 7b. Seed module Configuration defaults
// PS 9 has a CLI bug where the first parent::install() throws on
// SymfonyContainer::getInstance()->get(...) before the install body runs its
// Configuration::updateValue() seeding. The module ends up registered but
// without defaults. Re-running install() doesn't help (isInstalled() short-circuits).
// So we seed explicitly here, idempotently (only writes if the key is empty).
step('7b · Seeding module Configuration defaults (only if empty)');
if (!$dryRun) {
    $langs = Language::getLanguages(false);
    $idLang = (int) Context::getContext()->language->id;
    $seedLang = function (string $key, string $value, bool $html = true) use ($langs, $idLang) {
        if (Configuration::get($key, $idLang)) return false;
        $values = [];
        foreach ($langs as $l) $values[$l['id_lang']] = $value;
        Configuration::updateValue($key, $values, $html);
        return true;
    };
    $seed = function (string $key, string $value, bool $html = false) {
        if (Configuration::get($key)) return false;
        Configuration::updateValue($key, $value, $html);
        return true;
    };

    // amonet_utilitybar
    $seedLang('AMN_UB_MSG_1', '· ENVÍO DISCRETO en pedidos +60€');
    $seedLang('AMN_UB_MSG_2', '· Devoluciones gratuitas 30 días');
    $seedLang('AMN_UB_MSG_3', '· Atención 24/7');
    $seed('AMN_UB_ENABLED', '1');
    $seed('AMN_UB_RIGHT_TEXT', 'ES · €');

    // amonet_hero
    $heroLang = [
        'AMN_HERO_EYEBROW' => 'Colección Otoño · 2026',
        'AMN_HERO_TITLE_1' => 'El placer',
        'AMN_HERO_TITLE_EM' => 'como ritual',
        'AMN_HERO_TITLE_3' => 'íntimo.',
        'AMN_HERO_LEDE' => 'Una selección curada de objetos diseñados para reconectar con el cuerpo. Materiales nobles, estética sosegada, envío 100% discreto.',
        'AMN_HERO_CTA_PRIMARY' => 'Descubrir colección',
        'AMN_HERO_CTA_SECONDARY' => 'Guía íntima',
        'AMN_HERO_AWARD' => 'Premio diseño · 2025',
        'AMN_HERO_FLOAT_TITLE' => 'Vibrador Lila · Silicona',
        'AMN_HERO_FLOAT_PRICE' => '€89',
        'AMN_HERO_FLOAT_OLD' => '€110',
        'AMN_HERO_FLOAT_LABEL' => 'EDITORIAL · CAMPAIGN 03',
    ];
    foreach ($heroLang as $k => $v) $seedLang($k, $v);
    $seed('AMN_HERO_CTA_PRIMARY_URL', '#');
    $seed('AMN_HERO_CTA_SECONDARY_URL', '#');
    $seed('AMN_HERO_FLOAT_URL', '#');

    // amonet_universes
    $seed('AMN_UNIVERSES_CELLS', json_encode([
        ['title' => 'Para ella', 'count' => 27, 'tone' => 'rose', 'url' => '#'],
        ['title' => 'Para él',    'count' => 18, 'tone' => 'warm', 'url' => '#'],
        ['title' => 'Para parejas','count' => 22, 'tone' => 'sand', 'url' => '#'],
        ['title' => 'Lencería',   'count' => 41, 'tone' => 'rose', 'url' => '#'],
        ['title' => 'Bienestar',  'count' => 16, 'tone' => 'warm', 'url' => '#'],
    ]));
    $seed('AMN_UNIVERSES_TITLE', 'Explora por <em>categoría</em>', true);
    $seed('AMN_UNIVERSES_EYEBROW', 'Universos');

    // amonet_manifesto
    $seedLang('AMN_MAN_EYEBROW', 'Manifiesto');
    $seedLang('AMN_MAN_TITLE', 'Reescribimos el<br>vocabulario del <em>deseo</em>.');
    $seedLang('AMN_MAN_BODY', 'Creemos que la intimidad no necesita disculparse. Cada objeto en amonet ha sido elegido por su diseño, sus materiales y la ética de quien lo fabrica. Sin tabúes. Sin pudor. Sólo cuidado.');
    $seed('AMN_MAN_STATS', json_encode([
        ['n' => '12k', 'l' => 'clientes felices'],
        ['n' => '98%', 'l' => 'valoración positiva'],
        ['n' => '100%', 'l' => 'envío discreto'],
    ]));

    // amonet_diario
    $seed('AMN_DIA_ARTICLES', json_encode([
        ['title' => 'Cómo elegir tu primer juguete', 'cat' => 'Guía', 'read' => '6 min', 'tone' => 'rose', 'url' => '#'],
        ['title' => 'Materiales body-safe: lo que debes saber', 'cat' => 'Bienestar', 'read' => '4 min', 'tone' => 'warm', 'url' => '#'],
        ['title' => 'Conversaciones íntimas con la sexóloga A. Ríos', 'cat' => 'Entrevista', 'read' => '12 min', 'tone' => 'sand', 'url' => '#'],
    ]));

    info('configuration seeded');
}

// 7c. Activate hooks the script registered (PS sometimes leaves them inactive)
step('7c · Ensuring used hooks are active');
if (!$dryRun) {
    $hooksToActivate = array_unique(array_merge(
        array_keys($attachMap),
        ['displayTop', 'displayFooter', 'displayLeftColumn']
    ));
    foreach ($hooksToActivate as $hookName) {
        $idHook = (int) Hook::getIdByName($hookName);
        if ($idHook <= 0) continue;
        $isActive = (int) Db::getInstance()->getValue('SELECT active FROM ' . _DB_PREFIX_ . 'hook WHERE id_hook = ' . $idHook);
        if ($isActive === 1) continue;
        Db::getInstance()->update('hook', ['active' => 1], 'id_hook = ' . $idHook);
        info("activated hook: $hookName");
    }
}

// 8. Cache clear
step('8 · Clearing PrestaShop caches');
if ($dryRun) {
    info('would clear var/cache + cache/smarty/{compile,cache}');
} else {
    foreach ([
        $psRoot . '/var/cache',
        $psRoot . '/cache/smarty/compile',
        $psRoot . '/cache/smarty/cache',
    ] as $dir) {
        if (!is_dir($dir)) continue;
        $iter = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iter as $f) {
            if ($f->isDir()) @rmdir($f->getPathname()); else @unlink($f->getPathname());
        }
    }
    info('caches cleared');
}

step('Done');
echo "Next: open http://localhost:8080 and verify the home renders the editorial layout.\n";
echo "If anything looks off, run again with --dry-run to see the diff before mutating.\n";
