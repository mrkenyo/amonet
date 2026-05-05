<?php
/**
 * amonet · Diario — editorial journal cards
 *
 * @author    Tomeu Marqueño
 * @copyright 2026 Tomeu Marqueño
 * @license   MIT
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

class Amonet_Diario extends Module
{
    public function __construct()
    {
        $this->name = 'amonet_diario';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Tomeu Marqueño';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;
        parent::__construct();
        $this->displayName = 'amonet · Diario';
        $this->description = '3-up editorial cards (guide / wellness / interview).';
    }

    public function install(): bool
    {
        if (!parent::install() || !$this->registerHook('displayHome')) {
            return false;
        }
        Configuration::updateValue('AMN_DIA_ARTICLES', json_encode([
            ['title' => 'Cómo elegir tu primer juguete', 'cat' => 'Guía', 'read' => '6 min', 'tone' => 'rose', 'url' => '#'],
            ['title' => 'Materiales body-safe: lo que debes saber', 'cat' => 'Bienestar', 'read' => '4 min', 'tone' => 'warm', 'url' => '#'],
            ['title' => 'Conversaciones íntimas con la sexóloga A. Ríos', 'cat' => 'Entrevista', 'read' => '12 min', 'tone' => 'sand', 'url' => '#'],
        ]));
        return true;
    }

    public function uninstall(): bool
    {
        Configuration::deleteByName('AMN_DIA_ARTICLES');
        return parent::uninstall();
    }

    public function hookDisplayHome($params): string
    {
        $articles = json_decode((string) Configuration::get('AMN_DIA_ARTICLES'), true) ?: [];
        $this->context->smarty->assign('amn_dia_articles', $articles);
        return $this->fetch('module:amonet_diario/views/templates/hook/diario.tpl');
    }
}
