<?php
/**
 * amonet · Utility Bar — top marquee strip
 *
 * @author    Tomeu Marqueño
 * @copyright 2026 Tomeu Marqueño
 * @license   MIT
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

class Amonet_UtilityBar extends Module
{
    protected const LANG_KEYS = [
        'AMN_UB_MSG_1',
        'AMN_UB_MSG_2',
        'AMN_UB_MSG_3',
    ];

    public function __construct()
    {
        $this->name = 'amonet_utilitybar';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Tomeu Marqueño';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;
        parent::__construct();

        $this->displayName = 'amonet · Utility Bar';
        $this->description = 'Top dark marquee strip with shipping/help/account snippets.';
    }

    public function install(): bool
    {
        if (!parent::install()
            || !$this->registerHook('displayNav1')
            || !$this->registerHook('displayTop')
        ) {
            return false;
        }

        $defaults = [
            'AMN_UB_ENABLED' => '1',
            'AMN_UB_RIGHT_TEXT' => 'ES · €',
        ];
        foreach ($defaults as $k => $v) {
            Configuration::updateValue($k, $v);
        }

        $langs = Language::getLanguages(false);
        $langDefaults = [
            'AMN_UB_MSG_1' => '· ENVÍO DISCRETO en pedidos +60€',
            'AMN_UB_MSG_2' => '· Devoluciones gratuitas 30 días',
            'AMN_UB_MSG_3' => '· Atención 24/7',
        ];
        foreach (self::LANG_KEYS as $k) {
            $values = [];
            foreach ($langs as $lang) {
                $values[$lang['id_lang']] = $langDefaults[$k];
            }
            Configuration::updateValue($k, $values, true);
        }

        return true;
    }

    public function uninstall(): bool
    {
        $keys = array_merge(['AMN_UB_ENABLED', 'AMN_UB_RIGHT_TEXT'], self::LANG_KEYS);
        foreach ($keys as $k) {
            Configuration::deleteByName($k);
        }
        return parent::uninstall();
    }

    public function hookDisplayNav1($params)
    {
        return $this->renderBar();
    }

    /** Allow theme to opt-in via displayTop too */
    public function hookDisplayTop($params)
    {
        return '';
    }

    private function renderBar(): string
    {
        if (!Configuration::get('AMN_UB_ENABLED')) {
            return '';
        }
        $idLang = (int) $this->context->language->id;
        $this->context->smarty->assign([
            'amn_ub_msgs' => [
                Configuration::get('AMN_UB_MSG_1', $idLang),
                Configuration::get('AMN_UB_MSG_2', $idLang),
                Configuration::get('AMN_UB_MSG_3', $idLang),
            ],
            'amn_ub_right' => Configuration::get('AMN_UB_RIGHT_TEXT'),
            'amn_ub_help_url' => $this->context->link->getPageLink('contact'),
            'amn_ub_account_url' => $this->context->link->getPageLink('my-account'),
        ]);
        return $this->fetch('module:amonet_utilitybar/views/templates/hook/utilitybar.tpl');
    }

    public function getContent(): string
    {
        $output = '';
        if (Tools::isSubmit('submit_amn_ub')) {
            Configuration::updateValue('AMN_UB_ENABLED', (int) Tools::getValue('AMN_UB_ENABLED'));
            Configuration::updateValue('AMN_UB_RIGHT_TEXT', Tools::getValue('AMN_UB_RIGHT_TEXT'));
            foreach (Language::getLanguages(false) as $lang) {
                foreach (self::LANG_KEYS as $k) {
                    $values[$k][$lang['id_lang']] = Tools::getValue($k . '_' . $lang['id_lang']);
                }
            }
            foreach ($values ?? [] as $k => $v) {
                Configuration::updateValue($k, $v, true);
            }
            $output = $this->displayConfirmation('Settings saved.');
        }
        return $output . '<p style="padding:14px;background:#fff8d6">Edit values via Configuration::updateValue or extend getContent() with a HelperForm.</p>';
    }
}
