<?php
/**
 * Category Bestsellers Slider for PrestaShop 8.x / 9.x
 *
 * @author    Bartomeu
 * @copyright 2026
 * @license   AFL-3.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class Categorybestsellersslider extends Module implements PrestaShop\PrestaShop\Core\Module\WidgetInterface
{
    public function __construct()
    {
        $this->name = 'categorybestsellersslider';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Bartomeu';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '8.0.0',
            'max' => '9.99.99',
        ];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('Category Bestsellers Slider', [], 'Modules.Categorybestsellersslider.Admin');
        $this->description = $this->trans(
            'Mostra un slider amb els productes més venuts d\'una categoria a la home.',
            [],
            'Modules.Categorybestsellersslider.Admin'
        );
    }

    public function install()
    {
        if (!parent::install()) {
            return false;
        }

        $hooks = [
            'displayHome',
            'actionFrontControllerSetMedia',
            'actionProductDelete',
            'actionProductSave',
            'actionCategoryUpdate',
        ];

        foreach ($hooks as $hook) {
            if (!$this->registerHook($hook)) {
                return false;
            }
        }

        // Default config
        $defaults = [
            'CATBSLIDER_CATEGORY_ID' => 0,
            'CATBSLIDER_PRODUCTS_TOTAL' => 12,
            'CATBSLIDER_VISIBLE_DESKTOP' => 4,
            'CATBSLIDER_VISIBLE_TABLET' => 2,
            'CATBSLIDER_VISIBLE_MOBILE' => 1,
            'CATBSLIDER_AUTOPLAY' => 1,
            'CATBSLIDER_AUTOPLAY_SPEED' => 5000,
            'CATBSLIDER_SHOW_VIEW_ALL' => 1,
        ];

        foreach ($defaults as $key => $value) {
            Configuration::updateValue($key, $value);
        }

        // Multilingual title
        $languages = Language::getLanguages(false);
        $titles = [
            'ca' => 'Els més venuts',
            'es' => 'Los más vendidos',
            'en' => 'Bestsellers',
            'fr' => 'Meilleures ventes',
        ];
        $values = [];
        foreach ($languages as $lang) {
            $values[$lang['id_lang']] = $titles[$lang['iso_code']] ?? $titles['en'];
        }
        Configuration::updateValue('CATBSLIDER_TITLE', $values);

        return true;
    }

    public function uninstall()
    {
        $configs = [
            'CATBSLIDER_CATEGORY_ID', 'CATBSLIDER_PRODUCTS_TOTAL',
            'CATBSLIDER_VISIBLE_DESKTOP', 'CATBSLIDER_VISIBLE_TABLET',
            'CATBSLIDER_VISIBLE_MOBILE', 'CATBSLIDER_AUTOPLAY',
            'CATBSLIDER_AUTOPLAY_SPEED', 'CATBSLIDER_SHOW_VIEW_ALL',
            'CATBSLIDER_TITLE',
        ];
        foreach ($configs as $key) {
            Configuration::deleteByName($key);
        }

        $this->_clearCache('*');

        return parent::uninstall();
    }

    /**
     * Backoffice configuration
     */
    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitCatBSlider')) {
            $output .= $this->postProcess();
        }

        return $output . $this->renderForm();
    }

    protected function postProcess()
    {
        $fields = [
            'CATBSLIDER_CATEGORY_ID' => 'int',
            'CATBSLIDER_PRODUCTS_TOTAL' => 'int',
            'CATBSLIDER_VISIBLE_DESKTOP' => 'int',
            'CATBSLIDER_VISIBLE_TABLET' => 'int',
            'CATBSLIDER_VISIBLE_MOBILE' => 'int',
            'CATBSLIDER_AUTOPLAY' => 'bool',
            'CATBSLIDER_AUTOPLAY_SPEED' => 'int',
            'CATBSLIDER_SHOW_VIEW_ALL' => 'bool',
        ];

        foreach ($fields as $key => $type) {
            $value = Tools::getValue($key);
            if ($type === 'int') {
                $value = (int) $value;
            } elseif ($type === 'bool') {
                $value = (int) (bool) $value;
            }
            Configuration::updateValue($key, $value);
        }

        // Multilingual title
        $languages = Language::getLanguages(false);
        $values = [];
        foreach ($languages as $lang) {
            $values[$lang['id_lang']] = Tools::getValue('CATBSLIDER_TITLE_' . $lang['id_lang'], '');
        }
        Configuration::updateValue('CATBSLIDER_TITLE', $values);

        // Clear cache
        $this->_clearCache('*');

        return $this->displayConfirmation(
            $this->trans('Configuració desada.', [], 'Modules.Categorybestsellersslider.Admin')
        );
    }

    protected function renderForm()
    {
        // Build category options recursively
        $rootCategoryId = (int) Configuration::get('PS_ROOT_CATEGORY');
        $categories = Category::getNestedCategories(
            $rootCategoryId,
            (int) $this->context->language->id,
            true
        );
        $categoryOptions = [['id' => 0, 'name' => '-- ' . $this->trans('Selecciona una categoria', [], 'Modules.Categorybestsellersslider.Admin') . ' --']];
        $this->flattenCategories($categories, $categoryOptions);

        $languages = Language::getLanguages(false);

        $fieldsForm = [
            'form' => [
                'legend' => [
                    'title' => $this->trans('Configuració del slider', [], 'Modules.Categorybestsellersslider.Admin'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    [
                        'type' => 'text',
                        'label' => $this->trans('Títol del bloc', [], 'Modules.Categorybestsellersslider.Admin'),
                        'name' => 'CATBSLIDER_TITLE',
                        'lang' => true,
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Categoria', [], 'Modules.Categorybestsellersslider.Admin'),
                        'desc' => $this->trans('La categoria de la qual es mostraran els productes més venuts.', [], 'Modules.Categorybestsellersslider.Admin'),
                        'name' => 'CATBSLIDER_CATEGORY_ID',
                        'options' => ['query' => $categoryOptions, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Total de productes a carregar', [], 'Modules.Categorybestsellersslider.Admin'),
                        'desc' => $this->trans('Quants productes (els més venuts) es carregaran al slider.', [], 'Modules.Categorybestsellersslider.Admin'),
                        'name' => 'CATBSLIDER_PRODUCTS_TOTAL',
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Productes visibles - Escriptori', [], 'Modules.Categorybestsellersslider.Admin'),
                        'name' => 'CATBSLIDER_VISIBLE_DESKTOP',
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Productes visibles - Tauleta', [], 'Modules.Categorybestsellersslider.Admin'),
                        'name' => 'CATBSLIDER_VISIBLE_TABLET',
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Productes visibles - Mòbil', [], 'Modules.Categorybestsellersslider.Admin'),
                        'name' => 'CATBSLIDER_VISIBLE_MOBILE',
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Autoplay', [], 'Modules.Categorybestsellersslider.Admin'),
                        'name' => 'CATBSLIDER_AUTOPLAY',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'autoplay_on', 'value' => 1, 'label' => $this->trans('Sí', [], 'Modules.Categorybestsellersslider.Admin')],
                            ['id' => 'autoplay_off', 'value' => 0, 'label' => $this->trans('No', [], 'Modules.Categorybestsellersslider.Admin')],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Velocitat autoplay (ms)', [], 'Modules.Categorybestsellersslider.Admin'),
                        'desc' => $this->trans('Mil·lisegons entre transicions automàtiques. 5000 = 5 segons.', [], 'Modules.Categorybestsellersslider.Admin'),
                        'name' => 'CATBSLIDER_AUTOPLAY_SPEED',
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Mostrar botó "Veure tots"', [], 'Modules.Categorybestsellersslider.Admin'),
                        'name' => 'CATBSLIDER_SHOW_VIEW_ALL',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'va_on', 'value' => 1, 'label' => $this->trans('Sí', [], 'Modules.Categorybestsellersslider.Admin')],
                            ['id' => 'va_off', 'value' => 0, 'label' => $this->trans('No', [], 'Modules.Categorybestsellersslider.Admin')],
                        ],
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Desar', [], 'Modules.Categorybestsellersslider.Admin'),
                    'class' => 'btn btn-default pull-right',
                    'name' => 'submitCatBSlider',
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->table = 'configuration';
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitCatBSlider';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');

        // Build fields_value with multilang title
        $fieldsValue = [
            'CATBSLIDER_CATEGORY_ID' => Configuration::get('CATBSLIDER_CATEGORY_ID'),
            'CATBSLIDER_PRODUCTS_TOTAL' => Configuration::get('CATBSLIDER_PRODUCTS_TOTAL'),
            'CATBSLIDER_VISIBLE_DESKTOP' => Configuration::get('CATBSLIDER_VISIBLE_DESKTOP'),
            'CATBSLIDER_VISIBLE_TABLET' => Configuration::get('CATBSLIDER_VISIBLE_TABLET'),
            'CATBSLIDER_VISIBLE_MOBILE' => Configuration::get('CATBSLIDER_VISIBLE_MOBILE'),
            'CATBSLIDER_AUTOPLAY' => Configuration::get('CATBSLIDER_AUTOPLAY'),
            'CATBSLIDER_AUTOPLAY_SPEED' => Configuration::get('CATBSLIDER_AUTOPLAY_SPEED'),
            'CATBSLIDER_SHOW_VIEW_ALL' => Configuration::get('CATBSLIDER_SHOW_VIEW_ALL'),
        ];

        $titleByLang = [];
        foreach ($languages as $lang) {
            $titleByLang[$lang['id_lang']] = Configuration::get('CATBSLIDER_TITLE', (int) $lang['id_lang']);
        }
        $fieldsValue['CATBSLIDER_TITLE'] = $titleByLang;

        $helper->tpl_vars = ['fields_value' => $fieldsValue, 'languages' => $languages, 'id_language' => $this->context->language->id];

        return $helper->generateForm([$fieldsForm]);
    }

    protected function flattenCategories($categories, &$result, $depth = 0)
    {
        foreach ($categories as $category) {
            $prefix = str_repeat('— ', $depth);
            $result[] = [
                'id' => (int) $category['id_category'],
                'name' => $prefix . $category['name'],
            ];
            if (!empty($category['children'])) {
                $this->flattenCategories($category['children'], $result, $depth + 1);
            }
        }
    }

    /**
     * Hook: load assets
     */
    public function hookActionFrontControllerSetMedia($params)
    {
        if (!$this->isOnHomePage()) {
            return;
        }

        $this->context->controller->registerStylesheet(
            'modules-categorybestsellersslider',
            'modules/' . $this->name . '/views/css/slider.css',
            ['media' => 'all', 'priority' => 200]
        );

        $this->context->controller->registerJavascript(
            'modules-categorybestsellersslider',
            'modules/' . $this->name . '/views/js/slider.js',
            ['priority' => 200]
        );
    }

    protected function isOnHomePage()
    {
        return ($this->context->controller instanceof IndexController)
            || (Tools::getValue('controller') === 'index');
    }

    /**
     * WidgetInterface::renderWidget
     */
    public function renderWidget($hookName, array $configuration)
    {
        $cacheId = $this->getCacheId(
            'categorybestsellersslider|' . (int) Configuration::get('CATBSLIDER_CATEGORY_ID')
            . '|' . (int) $this->context->language->id
            . '|' . (int) $this->context->shop->id
        );

        if (!$this->isCached('module:categorybestsellersslider/views/templates/hook/slider.tpl', $cacheId)) {
            $this->smarty->assign($this->getWidgetVariables($hookName, $configuration));
        }

        return $this->fetch('module:categorybestsellersslider/views/templates/hook/slider.tpl', $cacheId);
    }

    /**
     * WidgetInterface::getWidgetVariables
     */
    public function getWidgetVariables($hookName, array $configuration)
    {
        $idCategory = (int) Configuration::get('CATBSLIDER_CATEGORY_ID');
        $limit = max(1, (int) Configuration::get('CATBSLIDER_PRODUCTS_TOTAL'));
        $idLang = (int) $this->context->language->id;
        $idShop = (int) $this->context->shop->id;

        $products = [];
        $categoryName = '';
        $categoryUrl = '';

        if ($idCategory > 0) {
            $category = new Category($idCategory, $idLang);
            if (Validate::isLoadedObject($category) && $category->active) {
                $categoryName = $category->name;
                $categoryUrl = $this->context->link->getCategoryLink($category);
                $products = $this->getBestsellersInCategory($idCategory, $idLang, $idShop, $limit);
            }
        }

        $title = Configuration::get('CATBSLIDER_TITLE', $idLang);
        if (empty($title)) {
            $title = $this->trans('Bestsellers', [], 'Modules.Categorybestsellersslider.Shop');
        }

        return [
            'cbs_title' => $title,
            'cbs_products' => $products,
            'cbs_category_name' => $categoryName,
            'cbs_category_url' => $categoryUrl,
            'cbs_show_view_all' => (bool) Configuration::get('CATBSLIDER_SHOW_VIEW_ALL'),
            'cbs_visible_desktop' => max(1, (int) Configuration::get('CATBSLIDER_VISIBLE_DESKTOP')),
            'cbs_visible_tablet' => max(1, (int) Configuration::get('CATBSLIDER_VISIBLE_TABLET')),
            'cbs_visible_mobile' => max(1, (int) Configuration::get('CATBSLIDER_VISIBLE_MOBILE')),
            'cbs_autoplay' => (bool) Configuration::get('CATBSLIDER_AUTOPLAY'),
            'cbs_autoplay_speed' => max(1000, (int) Configuration::get('CATBSLIDER_AUTOPLAY_SPEED')),
        ];
    }

    /**
     * Get bestseller products of a category, limited.
     * Uses ps_product_sale (sales counter table) joined with category_product.
     */
    protected function getBestsellersInCategory($idCategory, $idLang, $idShop, $limit)
    {
        $sql = '
            SELECT p.id_product, ps.quantity AS sales
            FROM `' . _DB_PREFIX_ . 'product_shop` p
            INNER JOIN `' . _DB_PREFIX_ . 'category_product` cp ON cp.id_product = p.id_product
            LEFT JOIN `' . _DB_PREFIX_ . 'product_sale` ps ON ps.id_product = p.id_product
            WHERE cp.id_category = ' . (int) $idCategory . '
                AND p.id_shop = ' . (int) $idShop . '
                AND p.active = 1
                AND p.visibility IN ("both", "catalog")
            ORDER BY ps.quantity DESC, p.id_product DESC
            LIMIT ' . (int) $limit;

        $rows = Db::getInstance()->executeS($sql);
        if (empty($rows)) {
            return [];
        }

        // Build presented products using core ProductPresenter (handles price, links, images, labels).
        $presenterFactory = new ProductPresenterFactory($this->context);
        $presentationSettings = $presenterFactory->getPresentationSettings();
        $presenter = $presenterFactory->getPresenter();

        $products = [];
        foreach ($rows as $row) {
            $rawProduct = (array) (new Product((int) $row['id_product'], true, $idLang))->getFields();
            $rawProduct['id_product'] = (int) $row['id_product'];
            $product = Product::getProductProperties($idLang, $rawProduct);
            if (!$product || empty($product['id_product'])) {
                continue;
            }
            $presented = $presenter->present($presentationSettings, $product, $this->context->language);
            $products[] = $presented;
        }

        return $products;
    }

    /**
     * Cache invalidation
     */
    public function hookActionProductSave($params) { $this->_clearCache('*'); }
    public function hookActionProductDelete($params) { $this->_clearCache('*'); }
    public function hookActionCategoryUpdate($params) { $this->_clearCache('*'); }

    public function _clearCache($template, $cache_id = null, $compile_id = null)
    {
        parent::_clearCache('module:categorybestsellersslider/views/templates/hook/slider.tpl');
    }
}
