<?php
/**
 * Age Gate Module for PrestaShop 9.0.2
 *
 * @author    Tomeu Marqueño
 * @copyright 2026
 * @license   MIT
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

class Ps_AgeGate extends Module
{
    /**
     * Configuration keys that store one value per language.
     */
    protected const LANG_KEYS = [
        'AGEGATE_TITLE',
        'AGEGATE_MESSAGE',
        'AGEGATE_CONFIRM_TEXT',
        'AGEGATE_DENY_TEXT',
    ];

    public function __construct()
    {
        $this->name = 'ps_agegate';
        $this->tab = 'front_office_features';
        $this->version = '1.0.1';
        $this->author = 'Tomeu Marqueño';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '9.0.0',
            'max' => _PS_VERSION_,
        ];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Age Verification Gate');
        $this->description = $this->l('Displays a configurable age confirmation banner. Visitors must confirm they are of legal age to enter the site. Confirmation is stored in session for 7 days.');
        $this->confirmUninstall = $this->l('Are you sure you want to uninstall this module?');
    }

    public function install(): bool
    {
        if (!parent::install()) {
            return false;
        }

        // Single-value (non-translatable) defaults
        $defaults = [
            'AGEGATE_ENABLED' => '1',
            'AGEGATE_MIN_AGE' => '18',
            'AGEGATE_COOKIE_DAYS' => '7',
            'AGEGATE_DENIED_URL' => 'https://www.google.com',
            'AGEGATE_BG_COLOR' => '#000000',
            'AGEGATE_OVERLAY_OPACITY' => '0.85',
            'AGEGATE_MODAL_BG' => '#ffffff',
            'AGEGATE_TEXT_COLOR' => '#222222',
            'AGEGATE_CONFIRM_COLOR' => '#2fb5d2',
            'AGEGATE_DENY_COLOR' => '#cccccc',
            'AGEGATE_LOGO' => '',
        ];

        foreach ($defaults as $key => $value) {
            if (!Configuration::updateValue($key, $value)) {
                return false;
            }
        }

        // Multi-language defaults (ES / EN / DE; falls back to EN for any other installed language)
        $langDefaults = $this->getLangDefaults();
        $perKey = array_fill_keys(self::LANG_KEYS, []);
        foreach (Language::getLanguages(false) as $lang) {
            $iso = strtolower((string) $lang['iso_code']);
            $set = $langDefaults[$iso] ?? $langDefaults['en'];
            foreach (self::LANG_KEYS as $key) {
                $perKey[$key][(int) $lang['id_lang']] = $set[$key];
            }
        }
        foreach ($perKey as $key => $values) {
            if (!Configuration::updateValue($key, $values)) {
                return false;
            }
        }

        // Hooks required for the banner to work site-wide
        return $this->registerHook('displayHeader')
            && $this->registerHook('displayBeforeBodyClosingTag')
            && $this->registerHook('actionFrontControllerSetMedia');
    }

    public function uninstall(): bool
    {
        $keys = [
            'AGEGATE_ENABLED', 'AGEGATE_MIN_AGE', 'AGEGATE_COOKIE_DAYS',
            'AGEGATE_TITLE', 'AGEGATE_MESSAGE', 'AGEGATE_CONFIRM_TEXT',
            'AGEGATE_DENY_TEXT', 'AGEGATE_DENIED_URL', 'AGEGATE_BG_COLOR',
            'AGEGATE_OVERLAY_OPACITY', 'AGEGATE_MODAL_BG', 'AGEGATE_TEXT_COLOR',
            'AGEGATE_CONFIRM_COLOR', 'AGEGATE_DENY_COLOR', 'AGEGATE_LOGO',
        ];

        foreach ($keys as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    /**
     * Admin configuration form.
     */
    public function getContent(): string
    {
        $output = '';

        if (Tools::isSubmit('submit' . $this->name)) {
            $errors = [];

            $minAge = (int) Tools::getValue('AGEGATE_MIN_AGE');
            if ($minAge < 1 || $minAge > 120) {
                $errors[] = $this->l('Minimum age must be between 1 and 120.');
            }

            $days = (int) Tools::getValue('AGEGATE_COOKIE_DAYS');
            if ($days < 1 || $days > 365) {
                $errors[] = $this->l('Session duration must be between 1 and 365 days.');
            }

            $deniedUrl = trim((string) Tools::getValue('AGEGATE_DENIED_URL'));
            if ($deniedUrl !== '' && !filter_var($deniedUrl, FILTER_VALIDATE_URL)) {
                $errors[] = $this->l('Denied URL is not a valid URL.');
            }

            if (!empty($errors)) {
                $output .= $this->displayError(implode('<br>', $errors));
            } else {
                // Save all configuration values
                Configuration::updateValue('AGEGATE_ENABLED', (bool) Tools::getValue('AGEGATE_ENABLED') ? '1' : '0');
                Configuration::updateValue('AGEGATE_MIN_AGE', $minAge);
                Configuration::updateValue('AGEGATE_COOKIE_DAYS', $days);

                // Multilingual fields: collect one value per installed language
                $languages = Language::getLanguages(false);
                foreach (self::LANG_KEYS as $key) {
                    $values = [];
                    foreach ($languages as $lang) {
                        $idLang = (int) $lang['id_lang'];
                        $values[$idLang] = (string) Tools::getValue($key . '_' . $idLang, '');
                    }
                    Configuration::updateValue($key, $values);
                }

                Configuration::updateValue('AGEGATE_DENIED_URL', $deniedUrl);
                Configuration::updateValue('AGEGATE_BG_COLOR', Tools::getValue('AGEGATE_BG_COLOR'));
                Configuration::updateValue('AGEGATE_OVERLAY_OPACITY', Tools::getValue('AGEGATE_OVERLAY_OPACITY'));
                Configuration::updateValue('AGEGATE_MODAL_BG', Tools::getValue('AGEGATE_MODAL_BG'));
                Configuration::updateValue('AGEGATE_TEXT_COLOR', Tools::getValue('AGEGATE_TEXT_COLOR'));
                Configuration::updateValue('AGEGATE_CONFIRM_COLOR', Tools::getValue('AGEGATE_CONFIRM_COLOR'));
                Configuration::updateValue('AGEGATE_DENY_COLOR', Tools::getValue('AGEGATE_DENY_COLOR'));

                // Handle logo upload
                $this->handleLogoUpload();

                $output .= $this->displayConfirmation($this->l('Settings updated.'));
            }
        }

        if (Tools::isSubmit('deletelogo' . $this->name)) {
            $this->deleteLogo();
            $output .= $this->displayConfirmation($this->l('Logo deleted.'));
        }

        return $output . $this->renderForm();
    }

    protected function handleLogoUpload(): void
    {
        if (!isset($_FILES['AGEGATE_LOGO']) || (int) $_FILES['AGEGATE_LOGO']['error'] === UPLOAD_ERR_NO_FILE) {
            return;
        }

        $file = $_FILES['AGEGATE_LOGO'];
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            return;
        }

        $allowed = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/svg+xml'];
        $mime = @mime_content_type($file['tmp_name']);
        if (!in_array($mime, $allowed, true)) {
            return;
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $ext = preg_replace('/[^a-zA-Z0-9]/', '', (string) $ext);
        $filename = 'agegate_logo_' . time() . '.' . strtolower($ext);
        $dest = _PS_IMG_DIR_ . $filename;

        if (move_uploaded_file($file['tmp_name'], $dest)) {
            // Delete previous logo
            $this->deleteLogo();
            Configuration::updateValue('AGEGATE_LOGO', $filename);
        }
    }

    protected function deleteLogo(): void
    {
        $existing = Configuration::get('AGEGATE_LOGO');
        if ($existing && file_exists(_PS_IMG_DIR_ . $existing)) {
            @unlink(_PS_IMG_DIR_ . $existing);
        }
        Configuration::updateValue('AGEGATE_LOGO', '');
    }

    protected function renderForm(): string
    {
        $fieldsForm = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Age Gate Settings'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->l('Enable age gate'),
                        'name' => 'AGEGATE_ENABLED',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'active_on', 'value' => 1, 'label' => $this->l('Enabled')],
                            ['id' => 'active_off', 'value' => 0, 'label' => $this->l('Disabled')],
                        ],
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Minimum age'),
                        'name' => 'AGEGATE_MIN_AGE',
                        'class' => 'fixed-width-xs',
                        'desc' => $this->l('The minimum age required to enter the site (e.g. 18).'),
                        'required' => true,
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Session duration (days)'),
                        'name' => 'AGEGATE_COOKIE_DAYS',
                        'class' => 'fixed-width-xs',
                        'desc' => $this->l('How long the confirmation is remembered (default 7 days).'),
                        'required' => true,
                    ],
                    [
                        'type' => 'file',
                        'label' => $this->l('Logo'),
                        'name' => 'AGEGATE_LOGO',
                        'desc' => $this->l('Optional logo displayed on top of the banner.'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Banner title'),
                        'name' => 'AGEGATE_TITLE',
                        'lang' => true,
                        'required' => true,
                    ],
                    [
                        'type' => 'textarea',
                        'label' => $this->l('Banner message'),
                        'name' => 'AGEGATE_MESSAGE',
                        'lang' => true,
                        'rows' => 4,
                        'cols' => 40,
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Confirm button text'),
                        'name' => 'AGEGATE_CONFIRM_TEXT',
                        'lang' => true,
                        'required' => true,
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Deny button text'),
                        'name' => 'AGEGATE_DENY_TEXT',
                        'lang' => true,
                        'required' => true,
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Redirect URL on denial'),
                        'name' => 'AGEGATE_DENIED_URL',
                        'desc' => $this->l('Where under-age visitors are redirected. Must be a full URL.'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->l('Overlay background color'),
                        'name' => 'AGEGATE_BG_COLOR',
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Overlay opacity'),
                        'name' => 'AGEGATE_OVERLAY_OPACITY',
                        'class' => 'fixed-width-xs',
                        'desc' => $this->l('Value between 0 and 1 (e.g. 0.85).'),
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->l('Modal background'),
                        'name' => 'AGEGATE_MODAL_BG',
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->l('Text color'),
                        'name' => 'AGEGATE_TEXT_COLOR',
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->l('Confirm button color'),
                        'name' => 'AGEGATE_CONFIRM_COLOR',
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->l('Deny button color'),
                        'name' => 'AGEGATE_DENY_COLOR',
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Save'),
                    'class' => 'btn btn-default pull-right',
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submit' . $this->name;
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name
            . '&tab_module=' . $this->tab
            . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->tpl_vars = [
            'fields_value' => $this->getConfigFieldsValues(),
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        ];

        $formHtml = $helper->generateForm([$fieldsForm]);

        // Append current logo preview and delete control outside the generated form
        $logo = Configuration::get('AGEGATE_LOGO');
        $extra = '';
        if ($logo && file_exists(_PS_IMG_DIR_ . $logo)) {
            $logoUrl = _PS_IMG_ . $logo;
            $deleteUrl = $helper->currentIndex . '&deletelogo' . $this->name . '=1&token=' . $helper->token;
            $extra = '<div class="panel"><div class="panel-body">'
                . '<p><strong>' . $this->l('Current logo:') . '</strong></p>'
                . '<img src="' . $logoUrl . '" style="max-height:80px;margin-bottom:10px;" alt="logo"><br>'
                . '<a href="' . $deleteUrl . '" class="btn btn-danger btn-sm">'
                . $this->l('Delete logo') . '</a>'
                . '</div></div>';
        }

        return $formHtml . $extra;
    }

    protected function getConfigFieldsValues(): array
    {
        $values = [
            'AGEGATE_ENABLED' => Tools::getValue('AGEGATE_ENABLED', Configuration::get('AGEGATE_ENABLED')),
            'AGEGATE_MIN_AGE' => Tools::getValue('AGEGATE_MIN_AGE', Configuration::get('AGEGATE_MIN_AGE')),
            'AGEGATE_COOKIE_DAYS' => Tools::getValue('AGEGATE_COOKIE_DAYS', Configuration::get('AGEGATE_COOKIE_DAYS')),
            'AGEGATE_DENIED_URL' => Tools::getValue('AGEGATE_DENIED_URL', Configuration::get('AGEGATE_DENIED_URL')),
            'AGEGATE_BG_COLOR' => Tools::getValue('AGEGATE_BG_COLOR', Configuration::get('AGEGATE_BG_COLOR')),
            'AGEGATE_OVERLAY_OPACITY' => Tools::getValue('AGEGATE_OVERLAY_OPACITY', Configuration::get('AGEGATE_OVERLAY_OPACITY')),
            'AGEGATE_MODAL_BG' => Tools::getValue('AGEGATE_MODAL_BG', Configuration::get('AGEGATE_MODAL_BG')),
            'AGEGATE_TEXT_COLOR' => Tools::getValue('AGEGATE_TEXT_COLOR', Configuration::get('AGEGATE_TEXT_COLOR')),
            'AGEGATE_CONFIRM_COLOR' => Tools::getValue('AGEGATE_CONFIRM_COLOR', Configuration::get('AGEGATE_CONFIRM_COLOR')),
            'AGEGATE_DENY_COLOR' => Tools::getValue('AGEGATE_DENY_COLOR', Configuration::get('AGEGATE_DENY_COLOR')),
        ];

        // Per-language values — the HelperForm expects ['KEY' => [id_lang => value, ...]]
        foreach (self::LANG_KEYS as $key) {
            $perLang = [];
            foreach (Language::getLanguages(false) as $lang) {
                $idLang = (int) $lang['id_lang'];
                $perLang[$idLang] = Tools::getValue(
                    $key . '_' . $idLang,
                    Configuration::get($key, $idLang)
                );
            }
            $values[$key] = $perLang;
        }

        return $values;
    }

    /**
     * Determines if the banner should be shown to the current visitor.
     */
    protected function shouldShowBanner(): bool
    {
        if (!Configuration::get('AGEGATE_ENABLED')) {
            return false;
        }

        // Do not show on AJAX/module controller requests that belong to this module
        $controller = Tools::getValue('controller');
        if ($controller === 'confirm') {
            return false;
        }

        // Check persistent cookie (survives across sessions up to configured days)
        if (isset($_COOKIE['ps_agegate_confirmed']) && $_COOKIE['ps_agegate_confirmed'] === '1') {
            return false;
        }

        // Fallback: PrestaShop cookie
        if ($this->context->cookie && $this->context->cookie->__isset('agegate_confirmed')
            && (int) $this->context->cookie->agegate_confirmed === 1) {
            $expires = (int) $this->context->cookie->__get('agegate_expires');
            if ($expires > time()) {
                return false;
            }
        }

        return true;
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        if (!$this->shouldShowBanner()) {
            return;
        }

        $this->context->controller->registerStylesheet(
            'module-ps_agegate-style',
            'modules/' . $this->name . '/views/css/agegate.css',
            ['media' => 'all', 'priority' => 200]
        );

        $this->context->controller->registerJavascript(
            'module-ps_agegate-script',
            'modules/' . $this->name . '/views/js/agegate.js',
            ['position' => 'bottom', 'priority' => 200]
        );
    }

    public function hookDisplayHeader(): string
    {
        // Kept for compatibility; actual rendering happens before body closes.
        return '';
    }

    public function hookDisplayBeforeBodyClosingTag(): string
    {
        if (!$this->shouldShowBanner()) {
            return '';
        }

        $logo = Configuration::get('AGEGATE_LOGO');
        $logoUrl = ($logo && file_exists(_PS_IMG_DIR_ . $logo)) ? _PS_IMG_ . $logo : '';

        $idLang = (int) $this->context->language->id;

        $this->context->smarty->assign([
            'agegate_title' => Configuration::get('AGEGATE_TITLE', $idLang),
            'agegate_message' => Configuration::get('AGEGATE_MESSAGE', $idLang),
            'agegate_confirm_text' => Configuration::get('AGEGATE_CONFIRM_TEXT', $idLang),
            'agegate_deny_text' => Configuration::get('AGEGATE_DENY_TEXT', $idLang),
            'agegate_min_age' => (int) Configuration::get('AGEGATE_MIN_AGE'),
            'agegate_cookie_days' => (int) Configuration::get('AGEGATE_COOKIE_DAYS'),
            'agegate_denied_url' => Configuration::get('AGEGATE_DENIED_URL'),
            'agegate_bg_color' => Configuration::get('AGEGATE_BG_COLOR'),
            'agegate_overlay_opacity' => Configuration::get('AGEGATE_OVERLAY_OPACITY'),
            'agegate_modal_bg' => Configuration::get('AGEGATE_MODAL_BG'),
            'agegate_text_color' => Configuration::get('AGEGATE_TEXT_COLOR'),
            'agegate_confirm_color' => Configuration::get('AGEGATE_CONFIRM_COLOR'),
            'agegate_deny_color' => Configuration::get('AGEGATE_DENY_COLOR'),
            'agegate_logo_url' => $logoUrl,
            'agegate_confirm_url' => $this->context->link->getModuleLink(
                $this->name,
                'confirm',
                [],
                Tools::usingSecureMode()
            ),
            'agegate_token' => Tools::getToken(false),
        ]);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/banner.tpl');
    }

    /**
     * Default texts per ISO code. Used to seed the multilingual configuration
     * keys on install. Any language whose ISO is not listed falls back to 'en'.
     */
    protected function getLangDefaults(): array
    {
        return [
            'es' => [
                'AGEGATE_TITLE' => 'Verificación de edad',
                'AGEGATE_MESSAGE' => 'Debes tener al menos 18 años para acceder a este sitio. Por favor, confirma tu edad para continuar.',
                'AGEGATE_CONFIRM_TEXT' => 'Tengo 18 años o más',
                'AGEGATE_DENY_TEXT' => 'Soy menor de 18 años',
            ],
            'en' => [
                'AGEGATE_TITLE' => 'Age Verification',
                'AGEGATE_MESSAGE' => 'You must be at least 18 years old to enter this site. Please confirm your age to continue.',
                'AGEGATE_CONFIRM_TEXT' => 'I am 18 or older',
                'AGEGATE_DENY_TEXT' => 'I am under 18',
            ],
            'de' => [
                'AGEGATE_TITLE' => 'Altersverifizierung',
                'AGEGATE_MESSAGE' => 'Sie müssen mindestens 18 Jahre alt sein, um diese Website zu betreten. Bitte bestätigen Sie Ihr Alter, um fortzufahren.',
                'AGEGATE_CONFIRM_TEXT' => 'Ich bin 18 oder älter',
                'AGEGATE_DENY_TEXT' => 'Ich bin unter 18',
            ],
        ];
    }
}
