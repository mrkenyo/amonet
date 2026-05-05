<?php
/**
 * amonet · Universes — bento category grid
 *
 * @author    Tomeu Marqueño
 * @copyright 2026 Tomeu Marqueño
 * @license   MIT
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

class Amonet_Universes extends Module
{
    public function __construct()
    {
        $this->name = 'amonet_universes';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'Tomeu Marqueño';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;
        parent::__construct();
        $this->displayName = 'amonet · Universes';
        $this->description = 'Bento category grid: 1 hero + 4 cells.';
    }

    public function install(): bool
    {
        if (!parent::install() || !$this->registerHook('displayHome')) {
            return false;
        }
        // Default config: serialized list of cells. Each cell:
        // ['title','count','tone','url'] — first cell is the hero.
        Configuration::updateValue('AMN_UNIVERSES_CELLS', json_encode([
            ['title' => 'Para ella', 'count' => 27, 'tone' => 'rose', 'url' => '#'],
            ['title' => 'Para él',    'count' => 18, 'tone' => 'warm', 'url' => '#'],
            ['title' => 'Para parejas','count' => 22, 'tone' => 'sand', 'url' => '#'],
            ['title' => 'Lencería',   'count' => 41, 'tone' => 'rose', 'url' => '#'],
            ['title' => 'Bienestar',  'count' => 16, 'tone' => 'warm', 'url' => '#'],
        ]));
        Configuration::updateValue('AMN_UNIVERSES_TITLE', 'Explora por <em>categoría</em>');
        Configuration::updateValue('AMN_UNIVERSES_EYEBROW', 'Universos');
        return true;
    }

    public function uninstall(): bool
    {
        Configuration::deleteByName('AMN_UNIVERSES_CELLS');
        Configuration::deleteByName('AMN_UNIVERSES_TITLE');
        Configuration::deleteByName('AMN_UNIVERSES_EYEBROW');
        return parent::uninstall();
    }

    public function hookDisplayHome($params): string
    {
        $cells = json_decode((string) Configuration::get('AMN_UNIVERSES_CELLS'), true) ?: [];
        $this->context->smarty->assign([
            'amn_uni_cells' => $cells,
            'amn_uni_title' => Configuration::get('AMN_UNIVERSES_TITLE'),
            'amn_uni_eyebrow' => Configuration::get('AMN_UNIVERSES_EYEBROW'),
        ]);
        return $this->fetch('module:amonet_universes/views/templates/hook/universes.tpl');
    }
}
