<?php
/**
 * amonet · Manifesto
 *
 * @author    Tomeu Marqueño
 * @copyright 2026 Tomeu Marqueño
 * @license   MIT
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

class Amonet_Manifesto extends Module
{
    protected const LANG_KEYS = ['AMN_MAN_EYEBROW', 'AMN_MAN_TITLE', 'AMN_MAN_BODY'];

    public function __construct()
    {
        $this->name = 'amonet_manifesto';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Tomeu Marqueño';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;
        parent::__construct();
        $this->displayName = 'amonet · Manifesto';
        $this->description = 'Editorial split: title + body + stats + gradient image.';
    }

    public function install(): bool
    {
        if (!parent::install() || !$this->registerHook('displayHome')) {
            return false;
        }
        $defaults = [
            'AMN_MAN_EYEBROW' => 'Manifiesto',
            'AMN_MAN_TITLE' => 'Reescribimos el<br>vocabulario del <em>deseo</em>.',
            'AMN_MAN_BODY' => 'Creemos que la intimidad no necesita disculparse. Cada objeto en amonet ha sido elegido por su diseño, sus materiales y la ética de quien lo fabrica. Sin tabúes. Sin pudor. Sólo cuidado.',
        ];
        $langs = Language::getLanguages(false);
        foreach (self::LANG_KEYS as $k) {
            $values = [];
            foreach ($langs as $lang) {
                $values[$lang['id_lang']] = $defaults[$k];
            }
            Configuration::updateValue($k, $values, true);
        }
        Configuration::updateValue('AMN_MAN_STATS', json_encode([
            ['n' => '12k', 'l' => 'clientes felices'],
            ['n' => '98%', 'l' => 'valoración positiva'],
            ['n' => '100%', 'l' => 'envío discreto'],
        ]));
        return true;
    }

    public function uninstall(): bool
    {
        foreach (self::LANG_KEYS as $k) {
            Configuration::deleteByName($k);
        }
        Configuration::deleteByName('AMN_MAN_STATS');
        return parent::uninstall();
    }

    public function hookDisplayHome($params): string
    {
        $idLang = (int) $this->context->language->id;
        $this->context->smarty->assign([
            'amn_man' => [
                'eyebrow' => Configuration::get('AMN_MAN_EYEBROW', $idLang),
                'title' => Configuration::get('AMN_MAN_TITLE', $idLang),
                'body' => Configuration::get('AMN_MAN_BODY', $idLang),
            ],
            'amn_man_stats' => json_decode((string) Configuration::get('AMN_MAN_STATS'), true) ?: [],
        ]);
        return $this->fetch('module:amonet_manifesto/views/templates/hook/manifesto.tpl');
    }
}
