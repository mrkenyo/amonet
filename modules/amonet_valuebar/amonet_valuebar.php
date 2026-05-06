<?php
/**
 * amonet · Value Bar — 4-up value props
 *
 * @author    Tomeu Marqueño
 * @copyright 2026 Tomeu Marqueño
 * @license   MIT
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

class Amonet_ValueBar extends Module
{
    public function __construct()
    {
        $this->name = 'amonet_valuebar';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Tomeu Marqueño';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;
        parent::__construct();
        $this->displayName = 'amonet · Value Bar';
        $this->description = '4-up value props row: discreet shipping, safe payment, body-safe, privacy.';
    }

    public function install(): bool
    {
        return parent::install()
            && $this->registerHook('displayHome');
    }

    public function hookDisplayHome($params): string
    {
        return $this->fetch('module:amonet_valuebar/views/templates/hook/valuebar.tpl');
    }
}
