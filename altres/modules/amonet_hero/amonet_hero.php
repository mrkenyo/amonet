<?php
/**
 * amonet · Editorial Hero — admin-configurable, image-upload, multilang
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

    protected const URL_KEYS = [
        'AMN_HERO_CTA_PRIMARY_URL',
        'AMN_HERO_CTA_SECONDARY_URL',
        'AMN_HERO_FLOAT_URL',
    ];

    protected const IMAGE_FILE = 'hero.jpg';

    public function __construct()
    {
        $this->name = 'amonet_hero';
        $this->tab = 'front_office_features';
        $this->version = '1.1.0';
        $this->author = 'Tomeu Marqueño';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;
        parent::__construct();
        $this->displayName = 'amonet · Editorial Hero';
        $this->description = 'Home hero with editorial typography, CTAs, uploadable image and floating product card.';
    }

    public function install(): bool
    {
        if (!parent::install()
            || !$this->registerHook('displayHomeHero')
            || !$this->registerHook('displayHome')
        ) {
            return false;
        }
        foreach (self::URL_KEYS as $k) {
            Configuration::updateValue($k, '#');
        }
        $this->seedDefaults();
        return true;
    }

    public function uninstall(): bool
    {
        foreach (array_merge(self::LANG_KEYS, self::URL_KEYS) as $k) {
            Configuration::deleteByName($k);
        }
        $img = $this->getImageDiskPath();
        if (is_file($img)) @unlink($img);
        return parent::uninstall();
    }

    /** Idempotent default seeding — safe to call repeatedly. */
    public function seedDefaults(): void
    {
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
        $idLang = (int) $this->context->language->id;
        foreach (self::LANG_KEYS as $k) {
            if (Configuration::get($k, $idLang)) continue;
            $values = [];
            foreach ($langs as $l) $values[$l['id_lang']] = $defaults[$k] ?? '';
            Configuration::updateValue($k, $values, true);
        }
    }

    public function hookDisplayHomeHero($params): string
    {
        return $this->renderHero();
    }

    public function hookDisplayHome($params): string
    {
        // displayHome only renders the hero if no other module is bound to displayHomeHero
        // (avoid double-rendering).
        $idHook = (int) Hook::getIdByName('displayHomeHero');
        if ($idHook > 0) {
            $bound = (int) Db::getInstance()->getValue(
                'SELECT COUNT(*) FROM ' . _DB_PREFIX_ . 'hook_module
                 WHERE id_hook = ' . $idHook . ' AND id_module = ' . (int) $this->id
            );
            if ($bound > 0) return '';
        }
        return $this->renderHero();
    }

    private function renderHero(): string
    {
        $idLang = (int) $this->context->language->id;
        $data = [];
        foreach (self::LANG_KEYS as $k) {
            $data[strtolower($k)] = (string) Configuration::get($k, $idLang);
        }
        foreach (self::URL_KEYS as $k) {
            $data[strtolower($k)] = (string) (Configuration::get($k) ?: '#');
        }
        $data['image_url'] = $this->getImageWebUrl();

        $this->context->smarty->assign('hero', $data);
        return $this->fetch('module:amonet_hero/views/templates/hook/hero.tpl');
    }

    private function getImageDiskPath(): string
    {
        return _PS_MODULE_DIR_ . $this->name . '/views/img/' . self::IMAGE_FILE;
    }

    private function getImageWebUrl(): string
    {
        if (!is_file($this->getImageDiskPath())) return '';
        // Cache-bust by mtime so admin uploads show immediately.
        return $this->_path . 'views/img/' . self::IMAGE_FILE . '?v=' . filemtime($this->getImageDiskPath());
    }

    // =========================================================================
    // ADMIN
    // =========================================================================

    public function getContent(): string
    {
        $output = '';

        if (Tools::isSubmit('submit_amn_hero')) {
            // Multi-lang strings
            $langs = Language::getLanguages(false);
            foreach (self::LANG_KEYS as $k) {
                $values = [];
                foreach ($langs as $l) {
                    $v = Tools::getValue($k . '_' . (int) $l['id_lang']);
                    $values[(int) $l['id_lang']] = is_string($v) ? $v : '';
                }
                Configuration::updateValue($k, $values, true);
            }
            // Single URL fields
            foreach (self::URL_KEYS as $k) {
                Configuration::updateValue($k, (string) Tools::getValue($k, '#'));
            }
            // Image upload
            if (!empty($_FILES['AMN_HERO_IMAGE']['name'])) {
                $err = $this->saveUploadedImage('AMN_HERO_IMAGE');
                if ($err !== '') {
                    $output .= $this->displayError($err);
                } else {
                    $output .= $this->displayConfirmation('Image uploaded.');
                }
            }
            // Image delete
            if (Tools::isSubmit('delete_amn_hero_image') && is_file($this->getImageDiskPath())) {
                @unlink($this->getImageDiskPath());
                $output .= $this->displayConfirmation('Image removed.');
            }
            $output .= $this->displayConfirmation($this->trans('Configuration saved.', [], 'Admin.Notifications.Success'));
        }

        return $output . $this->renderForm();
    }

    private function saveUploadedImage(string $field): string
    {
        $f = $_FILES[$field];
        if ((int) $f['error'] !== UPLOAD_ERR_OK) {
            return 'Upload error code ' . (int) $f['error'];
        }
        if ((int) $f['size'] > 5 * 1024 * 1024) {
            return 'Image too large (max 5 MB).';
        }
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        $mime = function_exists('mime_content_type') ? mime_content_type($f['tmp_name']) : '';
        if ($mime && !in_array($mime, $allowed, true)) {
            return 'Only JPG, PNG or WebP allowed (got ' . $mime . ').';
        }
        $dir = dirname($this->getImageDiskPath());
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        if (!move_uploaded_file($f['tmp_name'], $this->getImageDiskPath())) {
            return 'Could not move uploaded file.';
        }
        @chmod($this->getImageDiskPath(), 0644);
        return '';
    }

    private function renderForm(): string
    {
        $idLang = (int) $this->context->language->id;
        $langs = Language::getLanguages(false);
        $action = AdminController::$currentIndex . '&configure=' . $this->name . '&token=' . Tools::getAdminTokenLite('AdminModules');
        $imgUrl = $this->getImageWebUrl();

        // language tabs (single-lang form for simplicity — show first language; PS multilang inputs are noisy in custom forms)
        $langInputs = '';
        foreach (self::LANG_KEYS as $k) {
            $label = ucfirst(strtolower(str_replace(['AMN_HERO_', '_'], ['', ' '], $k)));
            foreach ($langs as $l) {
                $val = (string) Configuration::get($k, (int) $l['id_lang']);
                $isCurrent = (int) $l['id_lang'] === $idLang;
                $style = $isCurrent ? '' : 'display:none';
                $langInputs .= sprintf(
                    '<div class="form-group amn-lang-%d" style="%s">
                        <label>%s <small style="color:#999">[%s]</small></label>
                        <input type="text" name="%s_%d" value="%s" class="form-control">
                    </div>',
                    (int) $l['id_lang'], $style, htmlspecialchars($label), htmlspecialchars((string) $l['iso_code']),
                    $k, (int) $l['id_lang'], htmlspecialchars($val)
                );
            }
        }

        $urlInputs = '';
        foreach (self::URL_KEYS as $k) {
            $label = ucfirst(strtolower(str_replace(['AMN_HERO_', '_'], ['', ' '], $k)));
            $val = (string) Configuration::get($k);
            $urlInputs .= sprintf(
                '<div class="form-group">
                    <label>%s</label>
                    <input type="text" name="%s" value="%s" class="form-control" placeholder="https://...">
                </div>',
                htmlspecialchars($label), $k, htmlspecialchars($val)
            );
        }

        $imgPreview = $imgUrl
            ? '<img src="' . htmlspecialchars($imgUrl) . '" style="max-width:300px;border:1px solid #ddd"><br>
               <label><input type="checkbox" name="delete_amn_hero_image" value="1"> Remove current image on save</label>'
            : '<em style="color:#888">No image uploaded yet — falling back to gradient placeholder.</em>';

        return '<div class="panel">
            <h3><i class="icon icon-image"></i> amonet · Hero</h3>
            <p style="color:#666">All texts are multilingual (current language: <strong>' . htmlspecialchars((string) $this->context->language->iso_code) . '</strong>).</p>
            <form method="post" action="' . $action . '" enctype="multipart/form-data">

                <h4>Image</h4>
                ' . $imgPreview . '
                <div class="form-group" style="margin-top:10px">
                    <label>Upload hero image (JPG/PNG/WebP, max 5 MB, recommended ~1600×900)</label>
                    <input type="file" name="AMN_HERO_IMAGE" accept="image/jpeg,image/png,image/webp" class="form-control">
                </div>

                <hr>
                <h4>Texts</h4>
                ' . $langInputs . '

                <hr>
                <h4>Links</h4>
                ' . $urlInputs . '

                <hr>
                <button type="submit" name="submit_amn_hero" class="btn btn-primary">Save</button>
            </form>
        </div>';
    }
}
