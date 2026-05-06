<?php
/**
 * amonet · Bestsellers — real sales-driven product list
 *
 * @author    Tomeu Marqueño
 * @copyright 2026 Tomeu Marqueño
 * @license   MIT
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

class Amonet_Bestsellers extends Module
{
    public function __construct()
    {
        $this->name = 'amonet_bestsellers';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Tomeu Marqueño';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;
        parent::__construct();
        $this->displayName = 'amonet · Bestsellers';
        $this->description = 'Home bestsellers list, computed from real sales (order_detail).';
    }

    public function install(): bool
    {
        if (!parent::install()
            || !$this->registerHook('displayHomeBestsellers')
            || !$this->registerHook('displayHome')
        ) {
            return false;
        }
        Configuration::updateValue('AMN_BS_LIMIT', 4);
        Configuration::updateValue('AMN_BS_DAYS', 0); // 0 = all-time
        Configuration::updateValue('AMN_BS_FALLBACK', 'new'); // 'new' | 'random' | 'none'
        Configuration::updateValue('AMN_BS_TITLE', 'Bestsellers', true);
        Configuration::updateValue('AMN_BS_EYEBROW', 'Most loved');
        return true;
    }

    public function uninstall(): bool
    {
        foreach (['AMN_BS_LIMIT','AMN_BS_DAYS','AMN_BS_FALLBACK','AMN_BS_TITLE','AMN_BS_EYEBROW'] as $k) {
            Configuration::deleteByName($k);
        }
        return parent::uninstall();
    }

    public function hookDisplayHomeBestsellers($params): string
    {
        return $this->renderBestsellers();
    }

    public function hookDisplayHome($params): string
    {
        // Render via displayHome only if not already bound to displayHomeBestsellers
        $idHook = (int) Hook::getIdByName('displayHomeBestsellers');
        if ($idHook > 0) {
            $bound = (int) Db::getInstance()->getValue(
                'SELECT COUNT(*) FROM ' . _DB_PREFIX_ . 'hook_module
                 WHERE id_hook = ' . $idHook . ' AND id_module = ' . (int) $this->id
            );
            if ($bound > 0) return '';
        }
        return $this->renderBestsellers();
    }

    private function renderBestsellers(): string
    {
        $limit = max(1, (int) Configuration::get('AMN_BS_LIMIT') ?: 4);
        $idLang = (int) $this->context->language->id;
        $idShop = (int) $this->context->shop->id;
        $days = (int) Configuration::get('AMN_BS_DAYS');

        $products = $this->fetchBestsellers($limit, $idLang, $idShop, $days);
        if (count($products) < $limit) {
            $fallback = (string) Configuration::get('AMN_BS_FALLBACK') ?: 'new';
            if ($fallback !== 'none') {
                $existing = array_column($products, 'id_product');
                $extra = $this->fetchFallback($limit - count($products), $idLang, $idShop, $fallback, $existing);
                $products = array_merge($products, $extra);
            }
        }

        $this->context->smarty->assign([
            'amn_bs_products' => $products,
            'amn_bs_title'    => Configuration::get('AMN_BS_TITLE') ?: 'Bestsellers',
            'amn_bs_eyebrow'  => Configuration::get('AMN_BS_EYEBROW') ?: 'Most loved',
        ]);
        return $this->fetch('module:amonet_bestsellers/views/templates/hook/bestsellers.tpl');
    }

    /**
     * Real bestsellers from order_detail. Counts SUM(product_quantity) per product
     * within the configured window (or all-time when days=0).
     */
    private function fetchBestsellers(int $limit, int $idLang, int $idShop, int $days): array
    {
        $where = '';
        if ($days > 0) {
            $where = ' AND o.date_add >= DATE_SUB(NOW(), INTERVAL ' . (int) $days . ' DAY)';
        }
        $sql = '
            SELECT od.product_id AS id_product, SUM(od.product_quantity) AS sold
            FROM ' . _DB_PREFIX_ . 'order_detail od
            INNER JOIN ' . _DB_PREFIX_ . 'orders o ON o.id_order = od.id_order
            INNER JOIN ' . _DB_PREFIX_ . 'product_shop ps
                ON ps.id_product = od.product_id AND ps.id_shop = ' . $idShop . '
            WHERE ps.active = 1
              AND ps.visibility IN ("both","catalog","search")
              AND o.valid IN (0, 1)' . $where . '
            GROUP BY od.product_id
            ORDER BY sold DESC, od.product_id ASC
            LIMIT ' . $limit;

        $rows = Db::getInstance()->executeS($sql) ?: [];
        $ids = array_map(static fn($r) => (int) $r['id_product'], $rows);
        return $this->presentByIds($ids, $idLang, $idShop);
    }

    private function fetchFallback(int $limit, int $idLang, int $idShop, string $strategy, array $exclude): array
    {
        if ($limit <= 0) return [];
        $excludeSql = !empty($exclude) ? ' AND p.id_product NOT IN (' . implode(',', array_map('intval', $exclude)) . ')' : '';
        $orderBy = $strategy === 'random' ? 'RAND()' : 'p.date_add DESC';

        $sql = '
            SELECT p.id_product
            FROM ' . _DB_PREFIX_ . 'product p
            INNER JOIN ' . _DB_PREFIX_ . 'product_shop ps ON ps.id_product = p.id_product AND ps.id_shop = ' . $idShop . '
            WHERE ps.active = 1
              AND ps.visibility IN ("both","catalog","search")' . $excludeSql . '
            ORDER BY ' . $orderBy . '
            LIMIT ' . $limit;

        $rows = Db::getInstance()->executeS($sql) ?: [];
        $ids = array_map(static fn($r) => (int) $r['id_product'], $rows);
        return $this->presentByIds($ids, $idLang, $idShop);
    }

    /**
     * Simple presenter: name, price (with discount), cover image URL, product URL.
     * Avoids ProductPresenter to keep CLI/admin compatibility solid.
     */
    private function presentByIds(array $ids, int $idLang, int $idShop): array
    {
        if (empty($ids)) return [];
        $idsCsv = implode(',', array_map('intval', $ids));

        // Names + categories
        $sql = '
            SELECT p.id_product, p.id_category_default, p.price AS base_price,
                   pl.name, pl.link_rewrite, cl.name AS category_name
            FROM ' . _DB_PREFIX_ . 'product p
            INNER JOIN ' . _DB_PREFIX_ . 'product_lang pl
                ON pl.id_product = p.id_product AND pl.id_lang = ' . $idLang . ' AND pl.id_shop = ' . $idShop . '
            LEFT JOIN ' . _DB_PREFIX_ . 'category_lang cl
                ON cl.id_category = p.id_category_default AND cl.id_lang = ' . $idLang . ' AND cl.id_shop = ' . $idShop . '
            WHERE p.id_product IN (' . $idsCsv . ')';
        $rows = Db::getInstance()->executeS($sql) ?: [];
        $byId = [];
        foreach ($rows as $r) {
            $byId[(int) $r['id_product']] = $r;
        }

        $out = [];
        $link = $this->context->link;
        // PS 9: getCurrentLocale() returns null in some contexts; Tools::getContextLocale is the resilient path.
        $locale = $this->context->getCurrentLocale();
        if (!$locale && method_exists(Tools::class, 'getContextLocale')) {
            $locale = Tools::getContextLocale($this->context);
        }
        $currencyIso = (string) $this->context->currency->iso_code;

        foreach ($ids as $idProduct) {
            if (!isset($byId[$idProduct])) continue;
            $r = $byId[$idProduct];
            $product = new Product($idProduct, false, $idLang, $idShop, $this->context);
            if (!Validate::isLoadedObject($product)) continue;

            $priceTaxIncl = (float) Product::getPriceStatic($idProduct, true, null, 6, null, false, true);
            $priceTaxInclNoDisc = (float) Product::getPriceStatic($idProduct, true, null, 6, null, false, false);
            $hasDiscount = $priceTaxIncl < $priceTaxInclNoDisc;

            // Cover image
            $coverUrl = '';
            $cover = Product::getCover($idProduct);
            $idImage = (int) ($cover['id_image'] ?? 0);
            if ($idImage > 0) {
                $coverUrl = $link->getImageLink($r['link_rewrite'], $idImage, 'home_default');
            }

            $out[] = [
                'id_product'    => $idProduct,
                'name'          => $r['name'],
                'category_name' => $r['category_name'],
                'url'           => $link->getProductLink($idProduct, $r['link_rewrite']),
                'cover_url'     => $coverUrl,
                'price'         => $locale ? $locale->formatPrice($priceTaxIncl, $currencyIso) : number_format($priceTaxIncl, 2, ',', '.') . ' ' . $currencyIso,
                'regular_price' => $hasDiscount
                    ? ($locale ? $locale->formatPrice($priceTaxInclNoDisc, $currencyIso) : number_format($priceTaxInclNoDisc, 2, ',', '.') . ' ' . $currencyIso)
                    : null,
                'has_discount'  => $hasDiscount,
            ];
        }
        return $out;
    }

    // =========================================================================
    // ADMIN
    // =========================================================================

    public function getContent(): string
    {
        $output = '';
        if (Tools::isSubmit('submit_amn_bs')) {
            Configuration::updateValue('AMN_BS_LIMIT', max(1, min(12, (int) Tools::getValue('AMN_BS_LIMIT'))));
            Configuration::updateValue('AMN_BS_DAYS', max(0, (int) Tools::getValue('AMN_BS_DAYS')));
            $fb = (string) Tools::getValue('AMN_BS_FALLBACK');
            Configuration::updateValue('AMN_BS_FALLBACK', in_array($fb, ['new','random','none'], true) ? $fb : 'new');
            Configuration::updateValue('AMN_BS_TITLE', (string) Tools::getValue('AMN_BS_TITLE'), true);
            Configuration::updateValue('AMN_BS_EYEBROW', (string) Tools::getValue('AMN_BS_EYEBROW'));
            $output .= $this->displayConfirmation($this->trans('Configuration saved.', [], 'Admin.Notifications.Success'));
        }
        $action = AdminController::$currentIndex . '&configure=' . $this->name . '&token=' . Tools::getAdminTokenLite('AdminModules');
        $limit = (int) Configuration::get('AMN_BS_LIMIT') ?: 4;
        $days = (int) Configuration::get('AMN_BS_DAYS');
        $fb = (string) Configuration::get('AMN_BS_FALLBACK') ?: 'new';
        $title = (string) Configuration::get('AMN_BS_TITLE');
        $eyebrow = (string) Configuration::get('AMN_BS_EYEBROW');
        $fbOpt = function (string $v, string $cur, string $label) {
            return '<option value="' . $v . '"' . ($v === $cur ? ' selected' : '') . '>' . $label . '</option>';
        };

        return $output . '<div class="panel">
            <h3><i class="icon icon-trophy"></i> amonet · Bestsellers</h3>
            <p style="color:#666">Computes top-selling products from <code>order_detail</code> over the configured window. Fallback fills the slots when there are not enough sales yet.</p>
            <form method="post" action="' . $action . '">
                <div class="form-group">
                    <label>Eyebrow</label>
                    <input type="text" name="AMN_BS_EYEBROW" value="' . htmlspecialchars($eyebrow) . '" class="form-control">
                </div>
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="AMN_BS_TITLE" value="' . htmlspecialchars($title) . '" class="form-control">
                </div>
                <div class="form-group">
                    <label>How many products to show (1–12)</label>
                    <input type="number" name="AMN_BS_LIMIT" value="' . $limit . '" min="1" max="12" class="form-control" style="max-width:120px">
                </div>
                <div class="form-group">
                    <label>Sales window (days, 0 = all-time)</label>
                    <input type="number" name="AMN_BS_DAYS" value="' . $days . '" min="0" class="form-control" style="max-width:120px">
                </div>
                <div class="form-group">
                    <label>If not enough sales, fill with…</label>
                    <select name="AMN_BS_FALLBACK" class="form-control" style="max-width:240px">
                        ' . $fbOpt('new', $fb, 'Newest products') . '
                        ' . $fbOpt('random', $fb, 'Random products') . '
                        ' . $fbOpt('none', $fb, 'Nothing (show only real bestsellers)') . '
                    </select>
                </div>
                <button type="submit" name="submit_amn_bs" class="btn btn-primary">Save</button>
            </form>
        </div>';
    }
}
