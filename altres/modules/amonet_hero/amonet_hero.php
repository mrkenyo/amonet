<?php
/**
 * amonet · Editorial Hero
 *
 * @author    Tomeu Marqueño
 * @copyright 2026 Tomeu Marqueño
 * @license   MIT
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

class Amonet_Hero extends Module
{
    protected const LANG_KEYS = [
        'AMN_HERO_EYEBROW',
        'AMN_HERO_TITLE_1',
        'AMN_HERO_TITLE_EM',
        'AMN_HERO_TITLE_3',
        'AMN_HERO_LEDE',
        'AMN_HERO_CTA_PRIMARY',
        'AMN_HERO_CTA_SECONDARY',
        'AMN_HERO_AWARD',
        'AMN_HERO_FLOAT_TITLE',
        'AMN_HERO_FLOAT_PRICE',
        'AMN_HERO_FLOAT_OLD',
        'AMN_HERO_FLOAT_LABEL',
    ];

    public function __construct()
    {
        $this->name = 'amonet_hero';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Tomeu Marqueño';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;
        parent::__construct();
        $this->displayName = 'amonet · Editorial Hero';
        $this->description = 'Home hero with editorial typography, CTAs and floating product card.';
    }

    public function install(): bool
    {
        if (!parent::install()
            || !$this->registerHook('displayHomeHero')
            || !$this->registerHook('displayHome')
        ) {
            return false;
        }

        Configuration::updateValue('AMN_HERO_CTA_PRIMARY_URL', '#');
        Configuration::updateValue('AMN_HERO_CTA_SECONDARY_URL', '#');
        Configuration::updateValue('AMN_HERO_FLOAT_URL', '#');

        $defaults = [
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
        $langs = Language::getLanguages(false);
        foreach (self::LANG_KEYS as $k) {
            $values = [];
            foreach ($langs as $lang) {
                $values[$lang['id_lang']] = $defaults[$k];
            }
            Configuration::updateValue($k, $values, true);
        }
        return true;
    }

    public function uninstall(): bool
    {
        foreach (self::LANG_KEYS as $k) {
            Configuration::deleteByName($k);
        }
        Configuration::deleteByName('AMN_HERO_CTA_PRIMARY_URL');
        Configuration::deleteByName('AMN_HERO_CTA_SECONDARY_URL');
        Configuration::deleteByName('AMN_HERO_FLOAT_URL');
        return parent::uninstall();
    }

    public function hookDisplayHomeHero($params)
    {
        return $this->renderHero();
    }

    /** When theme uses generic displayHome, render hero only once (first slot). */
    public function hookDisplayHome($params)
    {
        return $this->renderHero();
    }

    private function renderHero(): string
    {
        $idLang = (int) $this->context->language->id;
        $data = [];
        foreach (self::LANG_KEYS as $k) {
            $data[strtolower($k)] = Configuration::get($k, $idLang);
        }
        $data['cta_primary_url'] = Configuration::get('AMN_HERO_CTA_PRIMARY_URL') ?: '#';
        $data['cta_secondary_url'] = Configuration::get('AMN_HERO_CTA_SECONDARY_URL') ?: '#';
        $data['float_url'] = Configuration::get('AMN_HERO_FLOAT_URL') ?: '#';
        $this->context->smarty->assign('hero', $data);
        return $this->fetch('module:amonet_hero/views/templates/hook/hero.tpl');
    }

    public function getContent(): string
    {
        return '<p style="padding:14px;background:#fff8d6">Edit hero strings via Configuration::updateValue or extend getContent() with a HelperForm.</p>';
    }
}
