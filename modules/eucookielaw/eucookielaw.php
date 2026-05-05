<?php
/**
 * EU Cookie Law Compliance Module for PrestaShop 9.x
 *
 * @author    Bartomeu
 * @copyright 2026
 * @license   AFL-3.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class Eucookielaw extends Module
{
    /** @var array Default cookie categories */
    public static $defaultCategories = [
        'necessary' => [
            'name' => 'Necessàries',
            'description' => 'Cookies essencials pel funcionament del lloc web. No es poden desactivar.',
            'required' => true,
        ],
        'preferences' => [
            'name' => 'Preferències',
            'description' => 'Cookies que recorden les vostres preferències (idioma, regió, etc.).',
            'required' => false,
        ],
        'analytics' => [
            'name' => 'Analítiques',
            'description' => 'Cookies que ens ajuden a entendre com els visitants utilitzen el lloc web.',
            'required' => false,
        ],
        'marketing' => [
            'name' => 'Marketing',
            'description' => 'Cookies utilitzades per mostrar publicitat rellevant i mesurar campanyes.',
            'required' => false,
        ],
    ];

    public function __construct()
    {
        $this->name = 'eucookielaw';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'Bartomeu';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '8.0.0',
            'max' => '9.99.99',
        ];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('EU Cookie Law Compliance', [], 'Modules.Eucookielaw.Admin');
        $this->description = $this->trans(
            'Compleix amb la normativa europea RGPD i ePrivacy. Mostra un banner de consentiment, gestiona categories de cookies i bloqueja scripts fins al consentiment.',
            [],
            'Modules.Eucookielaw.Admin'
        );
        $this->confirmUninstall = $this->trans(
            'Esteu segur que voleu desinstal·lar el mòdul? Es perdrà la configuració i els consentiments registrats.',
            [],
            'Modules.Eucookielaw.Admin'
        );
    }

    /**
     * Install module: register hooks, create config, create DB tables
     */
    public function install()
    {
        if (!parent::install()) {
            return false;
        }

        // Register hooks
        $hooks = [
            'displayHeader',
            'displayBeforeBodyClosingTag',
            'actionFrontControllerSetMedia',
            'displayFooter',
        ];

        foreach ($hooks as $hook) {
            if (!$this->registerHook($hook)) {
                return false;
            }
        }

        // Default configuration
        $defaults = [
            'EUCOOKIELAW_ENABLED' => 1,
            'EUCOOKIELAW_POSITION' => 'bottom',
            'EUCOOKIELAW_LAYOUT' => 'banner',
            'EUCOOKIELAW_THEME' => 'light',
            'EUCOOKIELAW_LIFETIME' => 180,
            'EUCOOKIELAW_REVISION' => 1,
            'EUCOOKIELAW_BLOCK_SCRIPTS' => 1,
            'EUCOOKIELAW_REJECT_BTN' => 1,
            'EUCOOKIELAW_SETTINGS_BTN' => 1,
            'EUCOOKIELAW_PRIVACY_CMS_ID' => 0,
            'EUCOOKIELAW_COOKIE_CMS_ID' => 0,
            'EUCOOKIELAW_CATEGORIES' => json_encode(self::$defaultCategories),
            'EUCOOKIELAW_SCRIPTS' => json_encode([]),
        ];

        foreach ($defaults as $key => $value) {
            Configuration::updateValue($key, $value);
        }

        // Multilingual default texts
        $languages = Language::getLanguages(false);
        $texts = [
            'EUCOOKIELAW_TITLE' => [
                'ca' => 'Utilitzem cookies',
                'es' => 'Utilizamos cookies',
                'en' => 'We use cookies',
                'fr' => 'Nous utilisons des cookies',
            ],
            'EUCOOKIELAW_MESSAGE' => [
                'ca' => 'Aquest lloc web utilitza cookies pròpies i de tercers per millorar la vostra experiència. Podeu acceptar-les totes, rebutjar-les o configurar-les segons les vostres preferències.',
                'es' => 'Este sitio web utiliza cookies propias y de terceros para mejorar su experiencia. Puede aceptarlas todas, rechazarlas o configurarlas según sus preferencias.',
                'en' => 'This website uses own and third-party cookies to improve your experience. You can accept all, reject them or configure them according to your preferences.',
                'fr' => 'Ce site utilise des cookies propres et tiers pour améliorer votre expérience. Vous pouvez les accepter tous, les refuser ou les configurer.',
            ],
            'EUCOOKIELAW_ACCEPT_LABEL' => [
                'ca' => 'Acceptar totes',
                'es' => 'Aceptar todas',
                'en' => 'Accept all',
                'fr' => 'Tout accepter',
            ],
            'EUCOOKIELAW_REJECT_LABEL' => [
                'ca' => 'Rebutjar totes',
                'es' => 'Rechazar todas',
                'en' => 'Reject all',
                'fr' => 'Tout refuser',
            ],
            'EUCOOKIELAW_SETTINGS_LABEL' => [
                'ca' => 'Configurar',
                'es' => 'Configurar',
                'en' => 'Settings',
                'fr' => 'Paramètres',
            ],
            'EUCOOKIELAW_SAVE_LABEL' => [
                'ca' => 'Desar preferències',
                'es' => 'Guardar preferencias',
                'en' => 'Save preferences',
                'fr' => 'Enregistrer',
            ],
        ];

        foreach ($texts as $key => $translations) {
            $values = [];
            foreach ($languages as $lang) {
                $iso = $lang['iso_code'];
                $values[$lang['id_lang']] = $translations[$iso] ?? $translations['en'];
            }
            Configuration::updateValue($key, $values);
        }

        // Create DB table for consent logs (proof of consent - required by GDPR)
        return $this->installDb();
    }

    public function uninstall()
    {
        $configs = [
            'EUCOOKIELAW_ENABLED', 'EUCOOKIELAW_POSITION', 'EUCOOKIELAW_LAYOUT',
            'EUCOOKIELAW_THEME', 'EUCOOKIELAW_LIFETIME', 'EUCOOKIELAW_REVISION',
            'EUCOOKIELAW_BLOCK_SCRIPTS', 'EUCOOKIELAW_REJECT_BTN', 'EUCOOKIELAW_SETTINGS_BTN',
            'EUCOOKIELAW_PRIVACY_CMS_ID', 'EUCOOKIELAW_COOKIE_CMS_ID',
            'EUCOOKIELAW_CATEGORIES', 'EUCOOKIELAW_SCRIPTS',
            'EUCOOKIELAW_TITLE', 'EUCOOKIELAW_MESSAGE',
            'EUCOOKIELAW_ACCEPT_LABEL', 'EUCOOKIELAW_REJECT_LABEL',
            'EUCOOKIELAW_SETTINGS_LABEL', 'EUCOOKIELAW_SAVE_LABEL',
        ];

        foreach ($configs as $key) {
            Configuration::deleteByName($key);
        }

        $this->uninstallDb();

        return parent::uninstall();
    }

    protected function installDb()
    {
        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'eucookielaw_consent` (
            `id_consent` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `consent_uuid` VARCHAR(64) NOT NULL,
            `id_customer` INT UNSIGNED DEFAULT NULL,
            `id_shop` INT UNSIGNED NOT NULL DEFAULT 1,
            `ip_hash` VARCHAR(64) NOT NULL,
            `user_agent` VARCHAR(255) DEFAULT NULL,
            `categories` TEXT NOT NULL,
            `revision` INT UNSIGNED NOT NULL DEFAULT 1,
            `action` VARCHAR(20) NOT NULL,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_consent`),
            KEY `idx_uuid` (`consent_uuid`),
            KEY `idx_customer` (`id_customer`),
            KEY `idx_date` (`date_add`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

        return Db::getInstance()->execute($sql);
    }

    protected function uninstallDb()
    {
        return Db::getInstance()->execute(
            'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'eucookielaw_consent`;'
        );
    }

    /**
     * Backoffice configuration page
     */
    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitEucookielawSettings')) {
            $output .= $this->postProcessSettings();
        }

        if (Tools::isSubmit('submitEucookielawTexts')) {
            $output .= $this->postProcessTexts();
        }

        if (Tools::isSubmit('submitEucookielawCategories')) {
            $output .= $this->postProcessCategories();
        }

        if (Tools::isSubmit('submitEucookielawScripts')) {
            $output .= $this->postProcessScripts();
        }

        return $output
            . $this->renderSettingsForm()
            . $this->renderTextsForm()
            . $this->renderCategoriesForm()
            . $this->renderScriptsForm()
            . $this->renderConsentLogs();
    }

    protected function postProcessSettings()
    {
        $fields = [
            'EUCOOKIELAW_ENABLED' => 'bool',
            'EUCOOKIELAW_POSITION' => 'string',
            'EUCOOKIELAW_LAYOUT' => 'string',
            'EUCOOKIELAW_THEME' => 'string',
            'EUCOOKIELAW_LIFETIME' => 'int',
            'EUCOOKIELAW_REVISION' => 'int',
            'EUCOOKIELAW_BLOCK_SCRIPTS' => 'bool',
            'EUCOOKIELAW_REJECT_BTN' => 'bool',
            'EUCOOKIELAW_SETTINGS_BTN' => 'bool',
            'EUCOOKIELAW_PRIVACY_CMS_ID' => 'int',
            'EUCOOKIELAW_COOKIE_CMS_ID' => 'int',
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

        return $this->displayConfirmation(
            $this->trans('Configuració desada.', [], 'Modules.Eucookielaw.Admin')
        );
    }

    protected function postProcessTexts()
    {
        $languages = Language::getLanguages(false);
        $keys = [
            'EUCOOKIELAW_TITLE', 'EUCOOKIELAW_MESSAGE',
            'EUCOOKIELAW_ACCEPT_LABEL', 'EUCOOKIELAW_REJECT_LABEL',
            'EUCOOKIELAW_SETTINGS_LABEL', 'EUCOOKIELAW_SAVE_LABEL',
        ];

        foreach ($keys as $key) {
            $values = [];
            foreach ($languages as $lang) {
                $values[$lang['id_lang']] = Tools::getValue($key . '_' . $lang['id_lang'], '');
            }
            Configuration::updateValue($key, $values, true);
        }

        // Increment revision so existing consents are re-requested
        Configuration::updateValue(
            'EUCOOKIELAW_REVISION',
            (int) Configuration::get('EUCOOKIELAW_REVISION') + 1
        );

        return $this->displayConfirmation(
            $this->trans('Textos actualitzats. Revisió incrementada.', [], 'Modules.Eucookielaw.Admin')
        );
    }

    protected function postProcessCategories()
    {
        $categories = self::$defaultCategories;
        $languages = Language::getLanguages(false);

        // Allow editing category names/descriptions per language could be future work
        foreach ($categories as $key => &$cat) {
            $cat['name'] = Tools::getValue('cat_name_' . $key, $cat['name']);
            $cat['description'] = Tools::getValue('cat_desc_' . $key, $cat['description']);
        }

        Configuration::updateValue('EUCOOKIELAW_CATEGORIES', json_encode($categories));
        Configuration::updateValue(
            'EUCOOKIELAW_REVISION',
            (int) Configuration::get('EUCOOKIELAW_REVISION') + 1
        );

        return $this->displayConfirmation(
            $this->trans('Categories actualitzades.', [], 'Modules.Eucookielaw.Admin')
        );
    }

    protected function postProcessScripts()
    {
        $scriptsRaw = Tools::getValue('scripts_json', '[]');
        $decoded = json_decode($scriptsRaw, true);

        if (!is_array($decoded)) {
            return $this->displayError(
                $this->trans('JSON no vàlid.', [], 'Modules.Eucookielaw.Admin')
            );
        }

        // Sanitize each entry
        $clean = [];
        foreach ($decoded as $entry) {
            if (empty($entry['category']) || empty($entry['code'])) {
                continue;
            }
            $clean[] = [
                'name' => isset($entry['name']) ? Tools::safeOutput($entry['name']) : '',
                'category' => preg_replace('/[^a-z0-9_]/i', '', $entry['category']),
                'code' => $entry['code'], // Raw script - admin responsibility
                'position' => in_array(($entry['position'] ?? 'header'), ['header', 'footer']) ? $entry['position'] : 'header',
            ];
        }

        Configuration::updateValue('EUCOOKIELAW_SCRIPTS', json_encode($clean));

        return $this->displayConfirmation(
            $this->trans('Scripts desats.', [], 'Modules.Eucookielaw.Admin')
        );
    }

    protected function renderSettingsForm()
    {
        $cmsPages = CMS::listCms($this->context->language->id);
        $cmsOptions = [['id' => 0, 'name' => '-- ' . $this->trans('Cap', [], 'Modules.Eucookielaw.Admin') . ' --']];
        foreach ($cmsPages as $cms) {
            $cmsOptions[] = ['id' => $cms['id_cms'], 'name' => $cms['meta_title']];
        }

        $fieldsForm = [
            'form' => [
                'legend' => [
                    'title' => $this->trans('Configuració general', [], 'Modules.Eucookielaw.Admin'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Activar mòdul', [], 'Modules.Eucookielaw.Admin'),
                        'name' => 'EUCOOKIELAW_ENABLED',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'enabled_on', 'value' => 1, 'label' => $this->trans('Sí', [], 'Modules.Eucookielaw.Admin')],
                            ['id' => 'enabled_off', 'value' => 0, 'label' => $this->trans('No', [], 'Modules.Eucookielaw.Admin')],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Bloquejar scripts fins al consentiment', [], 'Modules.Eucookielaw.Admin'),
                        'desc' => $this->trans('Important per complir amb el RGPD: els scripts no s\'executen fins que l\'usuari accepta.', [], 'Modules.Eucookielaw.Admin'),
                        'name' => 'EUCOOKIELAW_BLOCK_SCRIPTS',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'block_on', 'value' => 1, 'label' => $this->trans('Sí', [], 'Modules.Eucookielaw.Admin')],
                            ['id' => 'block_off', 'value' => 0, 'label' => $this->trans('No', [], 'Modules.Eucookielaw.Admin')],
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Posició del banner', [], 'Modules.Eucookielaw.Admin'),
                        'name' => 'EUCOOKIELAW_POSITION',
                        'options' => [
                            'query' => [
                                ['id' => 'bottom', 'name' => $this->trans('Inferior', [], 'Modules.Eucookielaw.Admin')],
                                ['id' => 'top', 'name' => $this->trans('Superior', [], 'Modules.Eucookielaw.Admin')],
                                ['id' => 'center', 'name' => $this->trans('Centre (modal)', [], 'Modules.Eucookielaw.Admin')],
                            ],
                            'id' => 'id', 'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Disseny', [], 'Modules.Eucookielaw.Admin'),
                        'name' => 'EUCOOKIELAW_LAYOUT',
                        'options' => [
                            'query' => [
                                ['id' => 'banner', 'name' => $this->trans('Banner', [], 'Modules.Eucookielaw.Admin')],
                                ['id' => 'box', 'name' => $this->trans('Caixa', [], 'Modules.Eucookielaw.Admin')],
                                ['id' => 'modal', 'name' => $this->trans('Modal complet', [], 'Modules.Eucookielaw.Admin')],
                            ],
                            'id' => 'id', 'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Tema', [], 'Modules.Eucookielaw.Admin'),
                        'name' => 'EUCOOKIELAW_THEME',
                        'options' => [
                            'query' => [
                                ['id' => 'light', 'name' => $this->trans('Clar', [], 'Modules.Eucookielaw.Admin')],
                                ['id' => 'dark', 'name' => $this->trans('Fosc', [], 'Modules.Eucookielaw.Admin')],
                            ],
                            'id' => 'id', 'name' => 'name',
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Mostrar botó "Rebutjar totes"', [], 'Modules.Eucookielaw.Admin'),
                        'desc' => $this->trans('Recomanat: l\'AEPD requereix que rebutjar sigui tan fàcil com acceptar.', [], 'Modules.Eucookielaw.Admin'),
                        'name' => 'EUCOOKIELAW_REJECT_BTN',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'rej_on', 'value' => 1, 'label' => $this->trans('Sí', [], 'Modules.Eucookielaw.Admin')],
                            ['id' => 'rej_off', 'value' => 0, 'label' => $this->trans('No', [], 'Modules.Eucookielaw.Admin')],
                        ],
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->trans('Mostrar botó "Configurar"', [], 'Modules.Eucookielaw.Admin'),
                        'name' => 'EUCOOKIELAW_SETTINGS_BTN',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'set_on', 'value' => 1, 'label' => $this->trans('Sí', [], 'Modules.Eucookielaw.Admin')],
                            ['id' => 'set_off', 'value' => 0, 'label' => $this->trans('No', [], 'Modules.Eucookielaw.Admin')],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->trans('Durada del consentiment (dies)', [], 'Modules.Eucookielaw.Admin'),
                        'desc' => $this->trans('Màxim recomanat: 180 dies (6 mesos), segons l\'AEPD.', [], 'Modules.Eucookielaw.Admin'),
                        'name' => 'EUCOOKIELAW_LIFETIME',
                        'class' => 'fixed-width-sm',
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Pàgina CMS de Política de Privacitat', [], 'Modules.Eucookielaw.Admin'),
                        'name' => 'EUCOOKIELAW_PRIVACY_CMS_ID',
                        'options' => ['query' => $cmsOptions, 'id' => 'id', 'name' => 'name'],
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->trans('Pàgina CMS de Política de Cookies', [], 'Modules.Eucookielaw.Admin'),
                        'name' => 'EUCOOKIELAW_COOKIE_CMS_ID',
                        'options' => ['query' => $cmsOptions, 'id' => 'id', 'name' => 'name'],
                    ],
                ],
                'submit' => [
                    'title' => $this->trans('Desar', [], 'Modules.Eucookielaw.Admin'),
                    'class' => 'btn btn-default pull-right',
                    'name' => 'submitEucookielawSettings',
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->table = 'configuration';
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitEucookielawSettings';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->tpl_vars = [
            'fields_value' => [
                'EUCOOKIELAW_ENABLED' => Configuration::get('EUCOOKIELAW_ENABLED'),
                'EUCOOKIELAW_BLOCK_SCRIPTS' => Configuration::get('EUCOOKIELAW_BLOCK_SCRIPTS'),
                'EUCOOKIELAW_POSITION' => Configuration::get('EUCOOKIELAW_POSITION'),
                'EUCOOKIELAW_LAYOUT' => Configuration::get('EUCOOKIELAW_LAYOUT'),
                'EUCOOKIELAW_THEME' => Configuration::get('EUCOOKIELAW_THEME'),
                'EUCOOKIELAW_REJECT_BTN' => Configuration::get('EUCOOKIELAW_REJECT_BTN'),
                'EUCOOKIELAW_SETTINGS_BTN' => Configuration::get('EUCOOKIELAW_SETTINGS_BTN'),
                'EUCOOKIELAW_LIFETIME' => Configuration::get('EUCOOKIELAW_LIFETIME'),
                'EUCOOKIELAW_PRIVACY_CMS_ID' => Configuration::get('EUCOOKIELAW_PRIVACY_CMS_ID'),
                'EUCOOKIELAW_COOKIE_CMS_ID' => Configuration::get('EUCOOKIELAW_COOKIE_CMS_ID'),
            ],
        ];

        return $helper->generateForm([$fieldsForm]);
    }

    protected function renderTextsForm()
    {
        $languages = Language::getLanguages(false);
        $textKeys = [
            'EUCOOKIELAW_TITLE' => $this->trans('Títol del banner', [], 'Modules.Eucookielaw.Admin'),
            'EUCOOKIELAW_MESSAGE' => $this->trans('Missatge', [], 'Modules.Eucookielaw.Admin'),
            'EUCOOKIELAW_ACCEPT_LABEL' => $this->trans('Botó acceptar', [], 'Modules.Eucookielaw.Admin'),
            'EUCOOKIELAW_REJECT_LABEL' => $this->trans('Botó rebutjar', [], 'Modules.Eucookielaw.Admin'),
            'EUCOOKIELAW_SETTINGS_LABEL' => $this->trans('Botó configurar', [], 'Modules.Eucookielaw.Admin'),
            'EUCOOKIELAW_SAVE_LABEL' => $this->trans('Botó desar preferències', [], 'Modules.Eucookielaw.Admin'),
        ];

        $html = '<form method="post" action="" class="defaultForm form-horizontal">'
            . '<div class="panel"><div class="panel-heading"><i class="icon-language"></i> '
            . $this->trans('Textos del banner', [], 'Modules.Eucookielaw.Admin')
            . '</div>';

        foreach ($textKeys as $key => $label) {
            $html .= '<div class="form-group"><label class="control-label col-lg-3">' . $label . '</label><div class="col-lg-9">';
            foreach ($languages as $lang) {
                $value = Configuration::get($key, (int) $lang['id_lang']);
                $isMessage = ($key === 'EUCOOKIELAW_MESSAGE');
                $html .= '<div style="margin-bottom:5px;"><span class="badge" style="margin-right:5px;">'
                    . Tools::strtoupper($lang['iso_code']) . '</span>';
                if ($isMessage) {
                    $html .= '<textarea name="' . $key . '_' . (int) $lang['id_lang']
                        . '" rows="3" style="width:80%;">' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '</textarea>';
                } else {
                    $html .= '<input type="text" name="' . $key . '_' . (int) $lang['id_lang']
                        . '" value="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '" style="width:80%;" />';
                }
                $html .= '</div>';
            }
            $html .= '</div></div>';
        }

        $html .= '<div class="panel-footer"><button type="submit" name="submitEucookielawTexts" class="btn btn-default pull-right">'
            . '<i class="process-icon-save"></i> ' . $this->trans('Desar', [], 'Modules.Eucookielaw.Admin')
            . '</button></div></div></form>';

        return $html;
    }

    protected function renderCategoriesForm()
    {
        $categories = json_decode(Configuration::get('EUCOOKIELAW_CATEGORIES'), true);
        if (!is_array($categories)) {
            $categories = self::$defaultCategories;
        }

        $html = '<form method="post" action="" class="defaultForm">'
            . '<div class="panel"><div class="panel-heading"><i class="icon-list"></i> '
            . $this->trans('Categories de cookies', [], 'Modules.Eucookielaw.Admin')
            . '</div><div class="panel-body">';

        foreach ($categories as $key => $cat) {
            $html .= '<fieldset style="margin-bottom:15px;padding:10px;border:1px solid #ddd;">'
                . '<legend>' . htmlspecialchars($key) . ($cat['required'] ? ' <span class="badge badge-danger">'
                    . $this->trans('Obligatòria', [], 'Modules.Eucookielaw.Admin') . '</span>' : '') . '</legend>'
                . '<div class="form-group"><label>' . $this->trans('Nom', [], 'Modules.Eucookielaw.Admin') . '</label>'
                . '<input type="text" name="cat_name_' . htmlspecialchars($key) . '" value="'
                . htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') . '" class="form-control" /></div>'
                . '<div class="form-group"><label>' . $this->trans('Descripció', [], 'Modules.Eucookielaw.Admin') . '</label>'
                . '<textarea name="cat_desc_' . htmlspecialchars($key) . '" class="form-control" rows="2">'
                . htmlspecialchars($cat['description'], ENT_QUOTES, 'UTF-8') . '</textarea></div>'
                . '</fieldset>';
        }

        $html .= '</div><div class="panel-footer">'
            . '<button type="submit" name="submitEucookielawCategories" class="btn btn-default pull-right">'
            . '<i class="process-icon-save"></i> ' . $this->trans('Desar', [], 'Modules.Eucookielaw.Admin')
            . '</button></div></div></form>';

        return $html;
    }

    protected function renderScriptsForm()
    {
        $scripts = Configuration::get('EUCOOKIELAW_SCRIPTS') ?: '[]';
        $categories = json_decode(Configuration::get('EUCOOKIELAW_CATEGORIES'), true);
        $catKeys = $categories ? array_keys($categories) : array_keys(self::$defaultCategories);

        $html = '<form method="post" action="" class="defaultForm">'
            . '<div class="panel"><div class="panel-heading"><i class="icon-code"></i> '
            . $this->trans('Scripts gestionats', [], 'Modules.Eucookielaw.Admin')
            . '</div><div class="panel-body">'
            . '<div class="alert alert-info">'
            . $this->trans('Afegiu scripts (Google Analytics, Meta Pixel, etc.) en format JSON. Només s\'executaran si l\'usuari accepta la categoria corresponent.', [], 'Modules.Eucookielaw.Admin')
            . '<br><strong>' . $this->trans('Categories disponibles:', [], 'Modules.Eucookielaw.Admin') . '</strong> '
            . implode(', ', $catKeys) . '</div>'
            . '<p><strong>' . $this->trans('Format JSON:', [], 'Modules.Eucookielaw.Admin') . '</strong></p>'
            . '<pre style="background:#f5f5f5;padding:10px;font-size:11px;">'
            . htmlspecialchars('[
  {
    "name": "Google Analytics 4",
    "category": "analytics",
    "position": "header",
    "code": "<script async src=\"https://www.googletagmanager.com/gtag/js?id=G-XXXXX\"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag(\"js\",new Date());gtag(\"config\",\"G-XXXXX\");</script>"
  },
  {
    "name": "Meta Pixel",
    "category": "marketing",
    "position": "header",
    "code": "<script>!function(f,b,e,v,n,t,s){...}</script>"
  }
]')
            . '</pre>'
            . '<textarea name="scripts_json" rows="12" style="width:100%;font-family:monospace;font-size:12px;">'
            . htmlspecialchars($scripts, ENT_QUOTES, 'UTF-8')
            . '</textarea>'
            . '</div><div class="panel-footer">'
            . '<button type="submit" name="submitEucookielawScripts" class="btn btn-default pull-right">'
            . '<i class="process-icon-save"></i> ' . $this->trans('Desar scripts', [], 'Modules.Eucookielaw.Admin')
            . '</button></div></div></form>';

        return $html;
    }

    protected function renderConsentLogs()
    {
        $stats = Db::getInstance()->executeS(
            'SELECT `action`, COUNT(*) as `total` FROM `' . _DB_PREFIX_ . 'eucookielaw_consent`
             WHERE `date_add` > DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY `action`'
        );

        $html = '<div class="panel"><div class="panel-heading"><i class="icon-bar-chart"></i> '
            . $this->trans('Estadístiques de consentiment (últims 30 dies)', [], 'Modules.Eucookielaw.Admin')
            . '</div><div class="panel-body">';

        if (empty($stats)) {
            $html .= '<p>' . $this->trans('Encara no hi ha consentiments registrats.', [], 'Modules.Eucookielaw.Admin') . '</p>';
        } else {
            $html .= '<table class="table"><thead><tr><th>' . $this->trans('Acció', [], 'Modules.Eucookielaw.Admin')
                . '</th><th>' . $this->trans('Total', [], 'Modules.Eucookielaw.Admin') . '</th></tr></thead><tbody>';
            foreach ($stats as $row) {
                $html .= '<tr><td>' . htmlspecialchars($row['action']) . '</td><td>' . (int) $row['total'] . '</td></tr>';
            }
            $html .= '</tbody></table>';
        }

        $total = (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'eucookielaw_consent`'
        );
        $html .= '<p><strong>' . $this->trans('Total registres:', [], 'Modules.Eucookielaw.Admin') . '</strong> ' . $total . '</p>';
        $html .= '</div></div>';

        return $html;
    }

    /**
     * Hook: load assets
     */
    public function hookActionFrontControllerSetMedia($params)
    {
        if (!Configuration::get('EUCOOKIELAW_ENABLED')) {
            return;
        }

        $this->context->controller->registerStylesheet(
            'modules-eucookielaw',
            'modules/' . $this->name . '/views/css/eucookielaw.css',
            ['media' => 'all', 'priority' => 200]
        );

        $this->context->controller->registerJavascript(
            'modules-eucookielaw',
            'modules/' . $this->name . '/views/js/eucookielaw.js',
            ['position' => 'head', 'priority' => 50]
        );
    }

    /**
     * Hook: inject configuration in <head> so JS knows what to do
     */
    public function hookDisplayHeader($params)
    {
        if (!Configuration::get('EUCOOKIELAW_ENABLED')) {
            return '';
        }

        $idLang = (int) $this->context->language->id;
        $categories = json_decode(Configuration::get('EUCOOKIELAW_CATEGORIES'), true) ?: self::$defaultCategories;
        $scripts = json_decode(Configuration::get('EUCOOKIELAW_SCRIPTS'), true) ?: [];

        $privacyUrl = '';
        $cookieUrl = '';
        if ($cmsId = (int) Configuration::get('EUCOOKIELAW_PRIVACY_CMS_ID')) {
            $privacyUrl = $this->context->link->getCMSLink($cmsId);
        }
        if ($cmsId = (int) Configuration::get('EUCOOKIELAW_COOKIE_CMS_ID')) {
            $cookieUrl = $this->context->link->getCMSLink($cmsId);
        }

        $config = [
            'enabled' => true,
            'position' => Configuration::get('EUCOOKIELAW_POSITION'),
            'layout' => Configuration::get('EUCOOKIELAW_LAYOUT'),
            'theme' => Configuration::get('EUCOOKIELAW_THEME'),
            'lifetime' => (int) Configuration::get('EUCOOKIELAW_LIFETIME'),
            'revision' => (int) Configuration::get('EUCOOKIELAW_REVISION'),
            'blockScripts' => (bool) Configuration::get('EUCOOKIELAW_BLOCK_SCRIPTS'),
            'showReject' => (bool) Configuration::get('EUCOOKIELAW_REJECT_BTN'),
            'showSettings' => (bool) Configuration::get('EUCOOKIELAW_SETTINGS_BTN'),
            'categories' => $categories,
            'scripts' => $scripts,
            'urls' => [
                'privacy' => $privacyUrl,
                'cookies' => $cookieUrl,
                'consent' => $this->context->link->getModuleLink($this->name, 'consent'),
            ],
            'texts' => [
                'title' => Configuration::get('EUCOOKIELAW_TITLE', $idLang),
                'message' => Configuration::get('EUCOOKIELAW_MESSAGE', $idLang),
                'accept' => Configuration::get('EUCOOKIELAW_ACCEPT_LABEL', $idLang),
                'reject' => Configuration::get('EUCOOKIELAW_REJECT_LABEL', $idLang),
                'settings' => Configuration::get('EUCOOKIELAW_SETTINGS_LABEL', $idLang),
                'save' => Configuration::get('EUCOOKIELAW_SAVE_LABEL', $idLang),
            ],
        ];

        return '<script>window.eucookielawConfig = ' . json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . ';</script>';
    }

    /**
     * Hook: render banner before </body>
     */
    public function hookDisplayBeforeBodyClosingTag($params)
    {
        if (!Configuration::get('EUCOOKIELAW_ENABLED')) {
            return '';
        }

        return $this->fetch('module:' . $this->name . '/views/templates/hook/banner.tpl');
    }

    /**
     * Hook: footer link to reopen settings
     */
    public function hookDisplayFooter($params)
    {
        if (!Configuration::get('EUCOOKIELAW_ENABLED')) {
            return '';
        }

        return '<div class="eucookielaw-footer-link">'
            . '<a href="#" onclick="if(window.EUCookieLaw){window.EUCookieLaw.openSettings();}return false;">'
            . $this->trans('Configuració de cookies', [], 'Modules.Eucookielaw.Shop')
            . '</a></div>';
    }
}
