<?php
/**
 * amonet · Reassurance — discreet shipping / neutral charge / warranty trio
 *
 * @author    Tomeu Marqueño
 * @copyright 2026 Tomeu Marqueño
 * @license   MIT
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

class Amonet_Reassurance extends Module
{
    public function __construct()
    {
        $this->name = 'amonet_reassurance';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Tomeu Marqueño';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;
        parent::__construct();
        $this->displayName = 'amonet · Reassurance';
        $this->description = 'Reassurance trio: discreet shipping, neutral bank charge, 2-year warranty.';
    }

    public function install(): bool
    {
        return parent::install()
            && $this->registerHook('displayProductAdditionalInfo')
            && $this->registerHook('displayShoppingCartFooter');
    }

    public function hookDisplayProductAdditionalInfo($params): string
    {
        return $this->fetch('module:amonet_reassurance/views/templates/hook/reassurance.tpl');
    }

    public function hookDisplayShoppingCartFooter($params): string
    {
        return $this->fetch('module:amonet_reassurance/views/templates/hook/reassurance.tpl');
    }
}
