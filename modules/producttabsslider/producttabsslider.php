<?php
/**
 * Product Tabs Slider for PrestaShop 8.x / 9.x
 *
 * Displays multiple tabs on the home page, each with a slider of products.
 * Each tab can show: a category, new products, bestsellers, discounted, or featured.
 *
 * @author    Bartomeu
 * @copyright 2026
 * @license   AFL-3.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class Producttabsslider extends Module implements PrestaShop\PrestaShop\Core\Module\WidgetInterface
{
    const TABLE_TABS = 'producttabsslider_tab';
    const TABLE_TABS_LANG = 'producttabsslider_tab_lang';

    const TYPE_CATEGORY = 'category';
    const TYPE_NEW = 'new';
    const TYPE_BESTSELLERS = 'bestsellers';
    const TYPE_DISCOUNTED = 'discounted';
    const TYPE_FEATURED = 'featured';

    public function __construct()
    {
        $this->name = 'producttabsslider';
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

        $this->displayName = $this->trans('Product Tabs Slider', [], 'Modules.Producttabsslider.Admin');
        $this->description = $this->trans(
            'Mostra pestanyes a la home amb sliders de productes (novetats, més venuts, ofertes, destacats o categories).',
            [],
            'Modules.Producttabsslider.Admin'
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
            'actionProductSave',
            'actionProductDelete',
            'actionCategoryUpdate',
        ];

        foreach ($hooks as $hook) {
            if (!$this->registerHook($hook)) {
                return false;
            }
        }

        if (!$this->installDb()) {
            return false;
        }

        $this->installDefaults();
        $this->installSampleTabs();

        return true;
    }

    public function uninstall()
    {
        $configs = [
            'PTSLIDER_TITLE', 'PTSLIDER_SUBTITLE',
            'PTSLIDER_VISIBLE_DESKTOP', 'PTSLIDER_VISIBLE_TABLET', 'PTSLIDER_VISIBLE_MOBILE',
            'PTSLIDER_AUTOPLAY', 'PTSLIDER_AUTOPLAY_SPEED',
        ];
        foreach ($configs as $key) {
            Configuration::deleteByName($key);
        }

        $this->_clearCache('*');

        return $this->uninstallDb() && parent::uninstall();
    }

    protected function installDb()
    {
        $sql1 = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE_TABS . '` (
            `id_tab` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `type` VARCHAR(32) NOT NULL DEFAULT "category",
            `id_category` INT UNSIGNED NOT NULL DEFAULT 0,
            `order_by` VARCHAR(32) NOT NULL DEFAULT "sales",
            `nb_products` INT UNSIGNED NOT NULL DEFAULT 12,
            `position` INT UNSIGNED NOT NULL DEFAULT 0,
            `active` TINYINT(1) NOT NULL DEFAULT 1,
            `id_shop` INT UNSIGNED NOT NULL DEFAULT 1,
            PRIMARY KEY (`id_tab`),
            KEY `idx_position` (`position`),
            KEY `idx_active` (`active`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

        $sql2 = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE_TABS_LANG . '` (
            `id_tab` INT UNSIGNED NOT NULL,
            `id_lang` INT UNSIGNED NOT NULL,
            `title` VARCHAR(128) NOT NULL DEFAULT "",
            PRIMARY KEY (`id_tab`, `id_lang`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

        return Db::getInstance()->execute($sql1) && Db::getInstance()->execute($sql2);
    }

    protected function uninstallDb()
    {
        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE_TABS . '`')
            && Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE_TABS_LANG . '`');
    }

    protected function installDefaults()
    {
        $defaults = [
            'PTSLIDER_VISIBLE_DESKTOP' => 4,
            'PTSLIDER_VISIBLE_TABLET' => 2,
            'PTSLIDER_VISIBLE_MOBILE' => 1,
            'PTSLIDER_AUTOPLAY' => 0,
            'PTSLIDER_AUTOPLAY_SPEED' => 5000,
        ];
        foreach ($defaults as $key => $value) {
            Configuration::updateValue($key, $value);
        }

        $languages = Language::getLanguages(false);

        $titles = [
            'ca' => 'Els nostres productes',
            'es' => 'Nuestros productos',
            'en' => 'Our products',
            'fr' => 'Nos produits',
        ];
        $subtitles = [
            'ca' => 'Descobreix la nostra selecció',
            'es' => 'Descubre nuestra selección',
            'en' => 'Discover our selection',
            'fr' => 'Découvrez notre sélection',
        ];

        $titleValues = [];
        $subtitleValues = [];
        foreach ($languages as $lang) {
            $iso = $lang['iso_code'];
            $titleValues[$lang['id_lang']] = $titles[$iso] ?? $titles['en'];
            $subtitleValues[$lang['id_lang']] = $subtitles[$iso] ?? $subtitles['en'];
        }
        Configuration::updateValue('PTSLIDER_TITLE', $titleValues);
        Configuration::updateValue('PTSLIDER_SUBTITLE', $subtitleValues);
    }

    protected function installSampleTabs()
    {
        $languages = Language::getLanguages(false);
        $idShop = (int) Context::getContext()->shop->id;

        $sample = [
            [
                'type' => self::TYPE_NEW,
                'order_by' => 'date_add',
                'titles' => [
                    'ca' => 'Novetats',
                    'es' => 'Novedades',
                    'en' => 'New',
                    'fr' => 'Nouveautés',
                ],
            ],
            [
                'type' => self::TYPE_BESTSELLERS,
                'order_by' => 'sales',
                'titles' => [
                    'ca' => 'Més venuts',
                    'es' => 'Más vendidos',
                    'en' => 'Bestsellers',
                    'fr' => 'Meilleures ventes',
                ],
            ],
            [
                'type' => self::TYPE_DISCOUNTED,
                'order_by' => 'date_add',
                'titles' => [
                    'ca' => 'Ofertes',
                    'es' => 'Ofertas',
                    'en' => 'On sale',
                    'fr' => 'Promotions',
                ],
            ],
            [
                'type' => self::TYPE_FEATURED,
                'order_by' => 'position',
                'titles' => [
                    'ca' => 'Destacats',
                    'es' => 'Destacados',
                    'en' => 'Featured',
                    'fr' => 'Coups de coeur',
                ],
            ],
        ];

        $position = 0;
        foreach ($sample as $tab) {
            $idTab = (int) Db::getInstance()->insert(self::TABLE_TABS, [
                'type' => pSQL($tab['type']),
                'id_category' => 0,
                'order_by' => pSQL($tab['order_by']),
                'nb_products' => 12,
                'position' => $position++,
                'active' => 1,
                'id_shop' => $idShop,
            ]) ? (int) Db::getInstance()->Insert_ID() : 0;

            if ($idTab > 0) {
                foreach ($languages as $lang) {
                    $iso = $lang['iso_code'];
                    Db::getInstance()->insert(self::TABLE_TABS_LANG, [
                        'id_tab' => $idTab,
                        'id_lang' => (int) $lang['id_lang'],
                        'title' => pSQL($tab['titles'][$iso] ?? $tab['titles']['en']),
                    ]);
                }
            }
        }
    }

    /**
     * Backoffice
     */
    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitPTSliderGeneral')) {
            $output .= $this->postProcessGeneral();
        }
        if (Tools::isSubmit('submitPTSliderTab')) {
            $output .= $this->postProcessTab();
        }
        if (Tools::getValue('action') === 'deleteTab') {
            $output .= $this->postProcessDeleteTab();
        }
        if (Tools::getValue('action') === 'editTab') {
            return $output . $this->renderTabForm();
        }
        if (Tools::getValue('action') === 'newTab') {
            return $output . $this->renderTabForm();
        }

        return $output . $this->renderGeneralForm() . $this->renderTabsList();
    }

    protected function postProcessGeneral()
    {
        $intFields = [
            'PTSLIDER_VISIBLE_DESKTOP', 'PTSLIDER_VISIBLE_TABLET',
            'PTSLIDER_VISIBLE_MOBILE', 'PTSLIDER_AUTOPLAY_SPEED',
        ];
        foreach ($intFields as $key) {
            Configuration::updateValue($key, (int) Tools::getValue($key));
        }
        Configuration::updateValue('PTSLIDER_AUTOPLAY', (int) (bool) Tools::getValue('PTSLIDER_AUTOPLAY'));

        $languages = Language::getLanguages(false);
        $titleValues = [];
        $subtitleValues = [];
        foreach ($languages as $lang) {
            $titleValues[$lang['id_lang']] = Tools::getValue('PTSLIDER_TITLE_' . $lang['id_lang'], '');
            $subtitleValues[$lang['id_lang']] = Tools::getValue('PTSLIDER_SUBTITLE_' . $lang['id_lang'], '');
        }
        Configuration::updateValue('PTSLIDER_TITLE', $titleValues);
        Configuration::updateValue('PTSLIDER_SUBTITLE', $subtitleValues);

        $this->_clearCache('*');

        return $this->displayConfirmation(
            $this->trans('Configuració general desada.', [], 'Modules.Producttabsslider.Admin')
        );
    }

    protected function postProcessTab()
    {
        $idTab = (int) Tools::getValue('id_tab');
        $type = Tools::getValue('type');
        $allowedTypes = [self::TYPE_CATEGORY, self::TYPE_NEW, self::TYPE_BESTSELLERS, self::TYPE_DISCOUNTED, self::TYPE_FEATURED];
        if (!in_array($type, $allowedTypes, true)) {
            $type = self::TYPE_CATEGORY;
        }

        $orderBy = Tools::getValue('order_by');
        $allowedOrders = ['sales', 'date_add', 'random', 'position', 'name'];
        if (!in_array($orderBy, $allowedOrders, true)) {
            $orderBy = 'sales';
        }

        $data = [
            'type' => pSQL($type),
            'id_category' => (int) Tools::getValue('id_category'),
            'order_by' => pSQL($orderBy),
            'nb_products' => max(1, (int) Tools::getValue('nb_products')),
            'active' => (int) (bool) Tools::getValue('active'),
            'id_shop' => (int) $this->context->shop->id,
        ];

        $languages = Language::getLanguages(false);

        if ($idTab > 0) {
            // Update
            Db::getInstance()->update(self::TABLE_TABS, $data, '`id_tab` = ' . $idTab);
            Db::getInstance()->delete(self::TABLE_TABS_LANG, '`id_tab` = ' . $idTab);
        } else {
            // Create — assign next position
            $maxPos = (int) Db::getInstance()->getValue('SELECT MAX(`position`) FROM `' . _DB_PREFIX_ . self::TABLE_TABS . '`');
            $data['position'] = $maxPos + 1;
            Db::getInstance()->insert(self::TABLE_TABS, $data);
            $idTab = (int) Db::getInstance()->Insert_ID();
        }

        foreach ($languages as $lang) {
            $title = Tools::getValue('title_' . $lang['id_lang'], '');
            Db::getInstance()->insert(self::TABLE_TABS_LANG, [
                'id_tab' => $idTab,
                'id_lang' => (int) $lang['id_lang'],
                'title' => pSQL($title),
            ]);
        }

        $this->_clearCache('*');

        return $this->displayConfirmation(
            $this->trans('Pestanya desada.', [], 'Modules.Producttabsslider.Admin')
        );
    }

    protected function postProcessDeleteTab()
    {
        $idTab = (int) Tools::getValue('id_tab');
        if ($idTab > 0) {
            Db::getInstance()->delete(self::TABLE_TABS, '`id_tab` = ' . $idTab);
            Db::getInstance()->delete(self::TABLE_TABS_LANG, '`id_tab` = ' . $idTab);
            $this->_clearCache('*');
            return $this->displayConfirmation(
                $this->trans('Pestanya eliminada.', [], 'Modules.Producttabsslider.Admin')
            );
        }
        return '';
    }

    protected function renderGeneralForm()
    {
        $languages = Language::getLanguages(false);

        $fieldsForm = [
            'form' => [
                'legend' => [
                    'title' => $this->trans('Configuració general', [], 'Modules.Producttabsslider.Admin'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    [
                        'type' => 'text',
                        'label' => $this->trans('Títol del bloc', [], 'Modules.Producttabsslider.Admin'),
                        'name' => 'PTSLIDER_TITLE',
                        'lang' => true,
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Subtítol del bloc', [], 'Modules.Producttabsslider.Admin'),
                        'name' => 'PTSLIDER_SUBTITLE',
                        'lang' => true,
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Productes visibles - Escriptori', [], 'Modules.Producttabsslider.Admin'),
                        'name' => 'PTSLIDER_VISIBLE_DESKTOP',
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Productes visibles - Tauleta', [], 'Modules.Producttabsslider.Admin'),
                        'name' => 'PTSLIDER_VISIBLE_TABLET',
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Productes visibles - Mòbil', [], 'Modules.Producttabsslider.Admin'),
                        'name' => 'PTSLIDER_VISIBLE_MOBILE',
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Autoplay', [], 'Modules.Producttabsslider.Admin'),
                        'name' => 'PTSLIDER_AUTOPLAY',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'ap_on', 'value' => 1, 'label' => $this->trans('Sí', [], 'Modules.Producttabsslider.Admin')],
                            ['id' => 'ap_off', 'value' => 0, 'label' => $this->trans('No', [], 'Modules.Producttabsslider.Admin')],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Velocitat autoplay (ms)', [], 'Modules.Producttabsslider.Admin'),
                        'name' => 'PTSLIDER_AUTOPLAY_SPEED',
                        'class' => 'fixed-width-sm',
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Desar', [], 'Modules.Producttabsslider.Admin'),
                    'class' => 'btn btn-default pull-right',
                    'name' => 'submitPTSliderGeneral',
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->table = 'configuration';
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitPTSliderGeneral';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');

        $titleByLang = [];
        $subtitleByLang = [];
        foreach ($languages as $lang) {
            $titleByLang[$lang['id_lang']] = Configuration::get('PTSLIDER_TITLE', (int) $lang['id_lang']);
            $subtitleByLang[$lang['id_lang']] = Configuration::get('PTSLIDER_SUBTITLE', (int) $lang['id_lang']);
        }

        $helper->tpl_vars = [
            'fields_value' => [
                'PTSLIDER_TITLE' => $titleByLang,
                'PTSLIDER_SUBTITLE' => $subtitleByLang,
                'PTSLIDER_VISIBLE_DESKTOP' => Configuration::get('PTSLIDER_VISIBLE_DESKTOP'),
                'PTSLIDER_VISIBLE_TABLET' => Configuration::get('PTSLIDER_VISIBLE_TABLET'),
                'PTSLIDER_VISIBLE_MOBILE' => Configuration::get('PTSLIDER_VISIBLE_MOBILE'),
                'PTSLIDER_AUTOPLAY' => Configuration::get('PTSLIDER_AUTOPLAY'),
                'PTSLIDER_AUTOPLAY_SPEED' => Configuration::get('PTSLIDER_AUTOPLAY_SPEED'),
            ],
            'languages' => $languages,
            'id_language' => $this->context->language->id,
        ];

        return $helper->generateForm([$fieldsForm]);
    }

    protected function renderTabsList()
    {
        $tabs = $this->getAllTabs((int) $this->context->language->id);
        $baseUrl = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;

        $typeLabels = [
            self::TYPE_CATEGORY => 'Categoria',
            self::TYPE_NEW => 'Novetats',
            self::TYPE_BESTSELLERS => 'Més venuts',
            self::TYPE_DISCOUNTED => 'Ofertes',
            self::TYPE_FEATURED => 'Destacats',
        ];

        $html = '<div class="panel"><div class="panel-heading"><i class="icon-th-list"></i> '
            . $this->trans('Pestanyes', [], 'Modules.Producttabsslider.Admin')
            . ' <a href="' . $baseUrl . '&action=newTab" class="btn btn-primary pull-right"><i class="icon-plus"></i> '
            . $this->trans('Afegir pestanya', [], 'Modules.Producttabsslider.Admin') . '</a></div>'
            . '<div class="panel-body">';

        if (empty($tabs)) {
            $html .= '<p>' . $this->trans('No hi ha pestanyes definides.', [], 'Modules.Producttabsslider.Admin') . '</p>';
        } else {
            $html .= '<table class="table"><thead><tr>'
                . '<th>#</th>'
                . '<th>' . $this->trans('Títol', [], 'Modules.Producttabsslider.Admin') . '</th>'
                . '<th>' . $this->trans('Tipus', [], 'Modules.Producttabsslider.Admin') . '</th>'
                . '<th>' . $this->trans('Productes', [], 'Modules.Producttabsslider.Admin') . '</th>'
                . '<th>' . $this->trans('Activa', [], 'Modules.Producttabsslider.Admin') . '</th>'
                . '<th></th>'
                . '</tr></thead><tbody>';

            foreach ($tabs as $tab) {
                $editUrl = $baseUrl . '&action=editTab&id_tab=' . (int) $tab['id_tab'];
                $deleteUrl = $baseUrl . '&action=deleteTab&id_tab=' . (int) $tab['id_tab'];
                $html .= '<tr>'
                    . '<td>' . (int) $tab['position'] . '</td>'
                    . '<td>' . htmlspecialchars($tab['title'], ENT_QUOTES, 'UTF-8') . '</td>'
                    . '<td>' . ($typeLabels[$tab['type']] ?? $tab['type']) . '</td>'
                    . '<td>' . (int) $tab['nb_products'] . '</td>'
                    . '<td>' . ($tab['active'] ? '✅' : '❌') . '</td>'
                    . '<td>'
                    . '<a href="' . $editUrl . '" class="btn btn-default btn-sm"><i class="icon-edit"></i></a> '
                    . '<a href="' . $deleteUrl . '" class="btn btn-danger btn-sm" onclick="return confirm(\'' . $this->trans('Eliminar?', [], 'Modules.Producttabsslider.Admin') . '\');"><i class="icon-trash"></i></a>'
                    . '</td>'
                    . '</tr>';
            }
            $html .= '</tbody></table>';
        }

        $html .= '</div></div>';

        return $html;
    }

    protected function renderTabForm()
    {
        $idTab = (int) Tools::getValue('id_tab');
        $tab = null;
        $titles = [];

        if ($idTab > 0) {
            $tab = Db::getInstance()->getRow(
                'SELECT * FROM `' . _DB_PREFIX_ . self::TABLE_TABS . '` WHERE `id_tab` = ' . $idTab
            );
            $rows = Db::getInstance()->executeS(
                'SELECT * FROM `' . _DB_PREFIX_ . self::TABLE_TABS_LANG . '` WHERE `id_tab` = ' . $idTab
            );
            foreach ($rows as $row) {
                $titles[(int) $row['id_lang']] = $row['title'];
            }
        }

        $rootCategoryId = (int) Configuration::get('PS_ROOT_CATEGORY');
        $categories = Category::getNestedCategories($rootCategoryId, (int) $this->context->language->id, true);
        $categoryOptions = [['id' => 0, 'name' => '-- ' . $this->trans('Cap (només per tipus Categoria)', [], 'Modules.Producttabsslider.Admin') . ' --']];
        $this->flattenCategories($categories, $categoryOptions);

        $languages = Language::getLanguages(false);

        $fieldsForm = [
            'form' => [
                'legend' => [
                    'title' => $idTab > 0
                        ? $this->trans('Editar pestanya', [], 'Modules.Producttabsslider.Admin')
                        : $this->trans('Nova pestanya', [], 'Modules.Producttabsslider.Admin'),
                    'icon' => 'icon-edit',
                ],
                'input' => [
                    ['type' => 'hidden', 'name' => 'id_tab'],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Títol', [], 'Modules.Producttabsslider.Admin'),
                        'name' => 'title',
                        'lang' => true,
                        'required' => true,
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Tipus', [], 'Modules.Producttabsslider.Admin'),
                        'name' => 'type',
                        'options' => [
                            'query' => [
                                ['id' => self::TYPE_NEW, 'name' => $this->trans('Novetats', [], 'Modules.Producttabsslider.Admin')],
                                ['id' => self::TYPE_BESTSELLERS, 'name' => $this->trans('Més venuts', [], 'Modules.Producttabsslider.Admin')],
                                ['id' => self::TYPE_DISCOUNTED, 'name' => $this->trans('Ofertes / Descomptes', [], 'Modules.Producttabsslider.Admin')],
                                ['id' => self::TYPE_FEATURED, 'name' => $this->trans('Destacats (Inicio)', [], 'Modules.Producttabsslider.Admin')],
                                ['id' => self::TYPE_CATEGORY, 'name' => $this->trans('Categoria concreta', [], 'Modules.Producttabsslider.Admin')],
                            ],
                            'id' => 'id', 'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Categoria', [], 'Modules.Producttabsslider.Admin'),
                        'desc' => $this->trans('Només s\'aplica si el tipus és "Categoria concreta".', [], 'Modules.Producttabsslider.Admin'),
                        'name' => 'id_category',
                        'options' => ['query' => $categoryOptions, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Ordre', [], 'Modules.Producttabsslider.Admin'),
                        'name' => 'order_by',
                        'options' => [
                            'query' => [
                                ['id' => 'sales', 'name' => $this->trans('Més venuts', [], 'Modules.Producttabsslider.Admin')],
                                ['id' => 'date_add', 'name' => $this->trans('Més recents', [], 'Modules.Producttabsslider.Admin')],
                                ['id' => 'random', 'name' => $this->trans('Aleatori', [], 'Modules.Producttabsslider.Admin')],
                                ['id' => 'position', 'name' => $this->trans('Posició manual', [], 'Modules.Producttabsslider.Admin')],
                                ['id' => 'name', 'name' => $this->trans('Nom A-Z', [], 'Modules.Producttabsslider.Admin')],
                            ],
                            'id' => 'id', 'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Nombre de productes', [], 'Modules.Producttabsslider.Admin'),
                        'name' => 'nb_products',
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Activa', [], 'Modules.Producttabsslider.Admin'),
                        'name' => 'active',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'a_on', 'value' => 1, 'label' => $this->trans('Sí', [], 'Modules.Producttabsslider.Admin')],
                            ['id' => 'a_off', 'value' => 0, 'label' => $this->trans('No', [], 'Modules.Producttabsslider.Admin')],
                        ],
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Desar', [], 'Modules.Producttabsslider.Admin'),
                    'class' => 'btn btn-default pull-right',
                    'name' => 'submitPTSliderTab',
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->table = 'configuration';
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitPTSliderTab';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');

        $titleValues = [];
        foreach ($languages as $lang) {
            $titleValues[$lang['id_lang']] = $titles[(int) $lang['id_lang']] ?? '';
        }

        $helper->tpl_vars = [
            'fields_value' => [
                'id_tab' => $idTab,
                'title' => $titleValues,
                'type' => $tab['type'] ?? self::TYPE_NEW,
                'id_category' => $tab['id_category'] ?? 0,
                'order_by' => $tab['order_by'] ?? 'sales',
                'nb_products' => $tab['nb_products'] ?? 12,
                'active' => $tab['active'] ?? 1,
            ],
            'languages' => $languages,
            'id_language' => $this->context->language->id,
        ];

        $backUrl = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;

        return '<a href="' . $backUrl . '" class="btn btn-default" style="margin-bottom:10px;"><i class="icon-arrow-left"></i> '
            . $this->trans('Tornar', [], 'Modules.Producttabsslider.Admin') . '</a>'
            . $helper->generateForm([$fieldsForm]);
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
     * Get all tabs with their titles in the requested language.
     */
    protected function getAllTabs($idLang, $onlyActive = false)
    {
        $sql = 'SELECT t.*, tl.`title`
            FROM `' . _DB_PREFIX_ . self::TABLE_TABS . '` t
            LEFT JOIN `' . _DB_PREFIX_ . self::TABLE_TABS_LANG . '` tl
                ON tl.`id_tab` = t.`id_tab` AND tl.`id_lang` = ' . (int) $idLang . '
            WHERE t.`id_shop` = ' . (int) $this->context->shop->id;
        if ($onlyActive) {
            $sql .= ' AND t.`active` = 1';
        }
        $sql .= ' ORDER BY t.`position` ASC, t.`id_tab` ASC';

        return Db::getInstance()->executeS($sql) ?: [];
    }

    /**
     * Hook: media
     */
    public function hookActionFrontControllerSetMedia($params)
    {
        if (!$this->isOnHomePage()) {
            return;
        }

        $this->context->controller->registerStylesheet(
            'modules-producttabsslider',
            'modules/' . $this->name . '/views/css/slider.css',
            ['media' => 'all', 'priority' => 200]
        );

        $this->context->controller->registerJavascript(
            'modules-producttabsslider',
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
     * WidgetInterface
     */
    public function renderWidget($hookName, array $configuration)
    {
        $cacheId = $this->getCacheId(
            'producttabsslider|' . (int) $this->context->language->id . '|' . (int) $this->context->shop->id
        );

        if (!$this->isCached('module:producttabsslider/views/templates/hook/tabs.tpl', $cacheId)) {
            $this->smarty->assign($this->getWidgetVariables($hookName, $configuration));
        }

        return $this->fetch('module:producttabsslider/views/templates/hook/tabs.tpl', $cacheId);
    }

    public function getWidgetVariables($hookName, array $configuration)
    {
        $idLang = (int) $this->context->language->id;
        $tabs = $this->getAllTabs($idLang, true);

        $tabsData = [];
        foreach ($tabs as $tab) {
            $products = $this->getProductsForTab($tab, $idLang);
            if (empty($products)) {
                continue; // skip empty tabs
            }
            $tabsData[] = [
                'id_tab' => (int) $tab['id_tab'],
                'title' => $tab['title'] ?: $tab['type'],
                'products' => $products,
            ];
        }

        return [
            'pts_title' => Configuration::get('PTSLIDER_TITLE', $idLang),
            'pts_subtitle' => Configuration::get('PTSLIDER_SUBTITLE', $idLang),
            'pts_tabs' => $tabsData,
            'pts_visible_desktop' => max(1, (int) Configuration::get('PTSLIDER_VISIBLE_DESKTOP')),
            'pts_visible_tablet' => max(1, (int) Configuration::get('PTSLIDER_VISIBLE_TABLET')),
            'pts_visible_mobile' => max(1, (int) Configuration::get('PTSLIDER_VISIBLE_MOBILE')),
            'pts_autoplay' => (bool) Configuration::get('PTSLIDER_AUTOPLAY'),
            'pts_autoplay_speed' => max(1000, (int) Configuration::get('PTSLIDER_AUTOPLAY_SPEED')),
        ];
    }

    /**
     * Build the products list for a given tab definition.
     */
    protected function getProductsForTab(array $tab, $idLang)
    {
        $idShop = (int) $this->context->shop->id;
        $limit = max(1, (int) $tab['nb_products']);
        $type = $tab['type'];
        $orderBy = $tab['order_by'];

        $where = 'p.`active` = 1 AND p.`visibility` IN ("both", "catalog")';
        $joins = '';
        $orderClause = '';
        $extraWhere = '';

        switch ($type) {
            case self::TYPE_NEW:
                $nbDays = (int) Configuration::get('PS_NB_DAYS_NEW_PRODUCT');
                if ($nbDays <= 0) $nbDays = 20;
                $extraWhere = ' AND p.`date_add` > (NOW() - INTERVAL ' . $nbDays . ' DAY)';
                break;

            case self::TYPE_BESTSELLERS:
                $joins .= ' LEFT JOIN `' . _DB_PREFIX_ . 'product_sale` ps ON ps.`id_product` = p.`id_product`';
                if ($orderBy === 'sales') {
                    $orderClause = ' ORDER BY ps.`quantity` DESC, p.`id_product` DESC';
                }
                break;

            case self::TYPE_DISCOUNTED:
                // products with active specific price
                $joins .= ' INNER JOIN `' . _DB_PREFIX_ . 'specific_price` sp
                    ON sp.`id_product` = p.`id_product`
                    AND (sp.`from` = "0000-00-00 00:00:00" OR sp.`from` <= NOW())
                    AND (sp.`to` = "0000-00-00 00:00:00" OR sp.`to` >= NOW())
                    AND (sp.`id_shop` = 0 OR sp.`id_shop` = ' . $idShop . ')';
                break;

            case self::TYPE_FEATURED:
                $homeCategoryId = (int) Configuration::get('PS_HOME_CATEGORY');
                $joins .= ' INNER JOIN `' . _DB_PREFIX_ . 'category_product` cp_feat
                    ON cp_feat.`id_product` = p.`id_product`
                    AND cp_feat.`id_category` = ' . $homeCategoryId;
                if ($orderBy === 'position') {
                    $orderClause = ' ORDER BY cp_feat.`position` ASC';
                }
                break;

            case self::TYPE_CATEGORY:
                $idCategory = (int) $tab['id_category'];
                if ($idCategory <= 0) return [];
                $joins .= ' INNER JOIN `' . _DB_PREFIX_ . 'category_product` cp
                    ON cp.`id_product` = p.`id_product`
                    AND cp.`id_category` = ' . $idCategory;
                if ($orderBy === 'position') {
                    $orderClause = ' ORDER BY cp.`position` ASC';
                }
                if ($orderBy === 'sales') {
                    $joins .= ' LEFT JOIN `' . _DB_PREFIX_ . 'product_sale` ps ON ps.`id_product` = p.`id_product`';
                    $orderClause = ' ORDER BY ps.`quantity` DESC, p.`id_product` DESC';
                }
                break;
        }

        if (empty($orderClause)) {
            switch ($orderBy) {
                case 'date_add':
                    $orderClause = ' ORDER BY p.`date_add` DESC'; break;
                case 'random':
                    $orderClause = ' ORDER BY RAND()'; break;
                case 'name':
                    $joins .= ' INNER JOIN `' . _DB_PREFIX_ . 'product_lang` pl_o
                        ON pl_o.`id_product` = p.`id_product` AND pl_o.`id_lang` = ' . (int) $idLang
                        . ' AND pl_o.`id_shop` = ' . $idShop;
                    $orderClause = ' ORDER BY pl_o.`name` ASC'; break;
                case 'position':
                    $orderClause = ' ORDER BY p.`id_product` ASC'; break;
                case 'sales':
                default:
                    if (strpos($joins, 'product_sale') === false) {
                        $joins .= ' LEFT JOIN `' . _DB_PREFIX_ . 'product_sale` ps ON ps.`id_product` = p.`id_product`';
                    }
                    $orderClause = ' ORDER BY ps.`quantity` DESC, p.`id_product` DESC';
                    break;
            }
        }

        $sql = 'SELECT DISTINCT p.`id_product`
            FROM `' . _DB_PREFIX_ . 'product_shop` p ' . $joins . '
            WHERE ' . $where . ' AND p.`id_shop` = ' . $idShop . $extraWhere
            . $orderClause
            . ' LIMIT ' . $limit;

        $rows = Db::getInstance()->executeS($sql);
        if (empty($rows)) return [];

        $presenterFactory = new ProductPresenterFactory($this->context);
        $presentationSettings = $presenterFactory->getPresentationSettings();
        $presenter = $presenterFactory->getPresenter();

        $products = [];
        foreach ($rows as $row) {
            $idProduct = (int) $row['id_product'];
            $rawProduct = (array) (new Product($idProduct, true, $idLang))->getFields();
            $rawProduct['id_product'] = $idProduct;
            $product = Product::getProductProperties($idLang, $rawProduct);
            if (!$product || empty($product['id_product'])) continue;
            $products[] = $presenter->present($presentationSettings, $product, $this->context->language);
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
        parent::_clearCache('module:producttabsslider/views/templates/hook/tabs.tpl');
    }
}
