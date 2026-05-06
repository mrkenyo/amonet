<?php
/**
 * amonet · Universes — bento category grid (real PS categories with cover images)
 *
 * @author    Tomeu Marqueño
 * @copyright 2026 Tomeu Marqueño
 * @license   MIT
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

class Amonet_Universes extends Module
{
    /** Number of cells in the bento (1 hero + N small). */
    public const CELL_COUNT = 5;

    public function __construct()
    {
        $this->name = 'amonet_universes';
        $this->tab = 'front_office_features';
        $this->version = '1.1.0';
        $this->author = 'Tomeu Marqueño';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;
        parent::__construct();
        $this->displayName = 'amonet · Universes';
        $this->description = 'Bento category grid using real PrestaShop categories and their cover images.';
    }

    public function install(): bool
    {
        if (!parent::install() || !$this->registerHook('displayHome')) {
            return false;
        }
        // Default: leave empty — admin picks. Tones cycle by position.
        Configuration::updateValue('AMN_UNIVERSES_CATEGORIES', json_encode([]));
        Configuration::updateValue('AMN_UNIVERSES_TITLE', 'Explora por <em>categoría</em>', true);
        Configuration::updateValue('AMN_UNIVERSES_EYEBROW', 'Universos');
        return true;
    }

    public function uninstall(): bool
    {
        Configuration::deleteByName('AMN_UNIVERSES_CATEGORIES');
        Configuration::deleteByName('AMN_UNIVERSES_TITLE');
        Configuration::deleteByName('AMN_UNIVERSES_EYEBROW');
        return parent::uninstall();
    }

    public function hookDisplayHome($params): string
    {
        $idLang = (int) $this->context->language->id;
        $idShop = (int) $this->context->shop->id;
        $rootCat = (int) Configuration::get('PS_HOME_CATEGORY');

        $picked = json_decode((string) Configuration::get('AMN_UNIVERSES_CATEGORIES'), true) ?: [];
        $tones = ['rose', 'warm', 'sand', 'rose', 'warm'];

        // Fallback: if admin didn't pick, auto-select up to CELL_COUNT children of the home category.
        if (empty($picked)) {
            $auto = Category::getChildren($rootCat, $idLang, true, $idShop);
            $picked = array_slice(array_map(static fn($r) => (int) $r['id_category'], $auto ?: []), 0, self::CELL_COUNT);
        }

        $cells = [];
        foreach ($picked as $i => $idCategory) {
            $cat = new Category((int) $idCategory, $idLang, $idShop);
            if (!Validate::isLoadedObject($cat) || (int) $cat->active !== 1) {
                continue;
            }
            $imgUrl = $this->getCategoryImageUrl($cat, $idLang);
            $cells[] = [
                'id'    => (int) $cat->id,
                'title' => $cat->name,
                'count' => (int) $this->countActiveProducts((int) $cat->id, $idLang, $idShop),
                'tone'  => $tones[$i % count($tones)],
                'url'   => $this->context->link->getCategoryLink($cat),
                'img'   => $imgUrl,
            ];
            if (count($cells) >= self::CELL_COUNT) {
                break;
            }
        }

        $this->context->smarty->assign([
            'amn_uni_cells' => $cells,
            'amn_uni_title' => Configuration::get('AMN_UNIVERSES_TITLE') ?: 'Explora por <em>categoría</em>',
            'amn_uni_eyebrow' => Configuration::get('AMN_UNIVERSES_EYEBROW') ?: 'Universos',
        ]);
        return $this->fetch('module:amonet_universes/views/templates/hook/universes.tpl');
    }

    /** Resolve a category cover image URL, or '' if none set. */
    private function getCategoryImageUrl(Category $cat, int $idLang): string
    {
        $idCategory = (int) $cat->id;
        // Prefer the modern getCategoryImageLink which respects image type definitions.
        try {
            // PS 9 file-based image (img/c/{id}.jpg)
            $diskPath = _PS_CAT_IMG_DIR_ . $idCategory . '.jpg';
            if (is_file($diskPath)) {
                return $this->context->link->getCatImageLink(
                    Tools::link_rewrite($cat->name),
                    $idCategory,
                    'category_default'
                );
            }
        } catch (Throwable $e) {
            // ignore — fall through to empty
        }
        return '';
    }

    /** Active product count, robust against multistore. */
    private function countActiveProducts(int $idCategory, int $idLang, int $idShop): int
    {
        $sql = '
            SELECT COUNT(DISTINCT cp.id_product)
            FROM ' . _DB_PREFIX_ . 'category_product cp
            INNER JOIN ' . _DB_PREFIX_ . 'product_shop ps
                ON ps.id_product = cp.id_product AND ps.id_shop = ' . $idShop . '
            WHERE cp.id_category = ' . $idCategory . ' AND ps.active = 1';
        return (int) Db::getInstance()->getValue($sql);
    }

    // =========================================================================
    // ADMIN
    // =========================================================================

    public function getContent(): string
    {
        $output = '';
        if (Tools::isSubmit('submit_amn_universes')) {
            $title = (string) Tools::getValue('AMN_UNIVERSES_TITLE');
            $eyebrow = (string) Tools::getValue('AMN_UNIVERSES_EYEBROW');
            $picked = (array) Tools::getValue('AMN_UNIVERSES_CATEGORIES', []);
            $picked = array_values(array_unique(array_map('intval', $picked)));
            $picked = array_filter($picked, static fn($v) => $v > 0);

            Configuration::updateValue('AMN_UNIVERSES_TITLE', $title, true);
            Configuration::updateValue('AMN_UNIVERSES_EYEBROW', $eyebrow);
            Configuration::updateValue('AMN_UNIVERSES_CATEGORIES', json_encode(array_slice($picked, 0, self::CELL_COUNT)));
            $output .= $this->displayConfirmation($this->trans('Configuration saved.', [], 'Admin.Notifications.Success'));
        }
        return $output . $this->renderForm();
    }

    private function renderForm(): string
    {
        $idLang = (int) $this->context->language->id;
        $rootCat = (int) Configuration::get('PS_HOME_CATEGORY');
        $picked = json_decode((string) Configuration::get('AMN_UNIVERSES_CATEGORIES'), true) ?: [];

        // Get a flat list of categories (depth ≤ 3) to keep the picker manageable.
        $allCats = Category::getCategories($idLang, true, false);

        $title = (string) Configuration::get('AMN_UNIVERSES_TITLE');
        $eyebrow = (string) Configuration::get('AMN_UNIVERSES_EYEBROW');
        $action = AdminController::$currentIndex . '&configure=' . $this->name . '&token=' . Tools::getAdminTokenLite('AdminModules');

        $rows = '';
        foreach ($allCats as $c) {
            $id = (int) $c['id_category'];
            if ($id === $rootCat) continue;
            $checked = in_array($id, $picked, true) ? 'checked' : '';
            $diskPath = _PS_CAT_IMG_DIR_ . $id . '.jpg';
            $hasImg = is_file($diskPath) ? '✓' : '—';
            $rows .= sprintf(
                '<tr>
                    <td><input type="checkbox" name="AMN_UNIVERSES_CATEGORIES[]" value="%d" %s></td>
                    <td>%d</td>
                    <td>%s</td>
                    <td style="text-align:center">%s</td>
                </tr>',
                $id, $checked, $id, htmlspecialchars((string) $c['name']), $hasImg
            );
        }

        return '<div class="panel">
            <h3><i class="icon icon-th"></i> amonet · Universes</h3>
            <p style="color:#666">
                Pick up to ' . self::CELL_COUNT . ' categories (the first acts as the bento hero).
                Each cell shows the category cover image (set it in <strong>Catalog → Categories → [edit] → Cover image</strong>).
                If a category has no cover, the editorial gradient placeholder is used.
            </p>
            <form method="post" action="' . $action . '">
                <div class="form-group">
                    <label>Eyebrow</label>
                    <input type="text" name="AMN_UNIVERSES_EYEBROW" value="' . htmlspecialchars($eyebrow) . '" class="form-control">
                </div>
                <div class="form-group">
                    <label>Title (HTML allowed, use &lt;em&gt; for accent)</label>
                    <input type="text" name="AMN_UNIVERSES_TITLE" value="' . htmlspecialchars($title) . '" class="form-control">
                </div>
                <div class="form-group">
                    <label>Categories shown in the bento (max ' . self::CELL_COUNT . ')</label>
                    <table class="table" style="max-width:600px">
                        <thead><tr><th></th><th>ID</th><th>Name</th><th>Has cover?</th></tr></thead>
                        <tbody>' . $rows . '</tbody>
                    </table>
                    <p style="color:#888;font-size:12px">
                        Tick categories in the order you want them displayed.
                        Browser submission preserves checkbox order from top-to-bottom in this table.
                    </p>
                </div>
                <button type="submit" name="submit_amn_universes" class="btn btn-primary">Save</button>
            </form>
        </div>';
    }
}
