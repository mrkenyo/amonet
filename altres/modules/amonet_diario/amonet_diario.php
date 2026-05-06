<?php
/**
 * amonet · Diario — editorial journal cards (admin-configurable, image upload per card)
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
    public const CARD_COUNT = 3;

    public function __construct()
    {
        $this->name = 'amonet_diario';
        $this->tab = 'front_office_features';
        $this->version = '1.1.0';
        $this->author = 'Tomeu Marqueño';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;
        parent::__construct();
        $this->displayName = 'amonet · Diario';
        $this->description = '3-up editorial cards with admin-managed images, titles, links.';
    }

    public function install(): bool
    {
        if (!parent::install() || !$this->registerHook('displayHome')) {
            return false;
        }
        $this->seedDefaults();
        return true;
    }

    public function uninstall(): bool
    {
        Configuration::deleteByName('AMN_DIA_ARTICLES');
        for ($i = 0; $i < self::CARD_COUNT; $i++) {
            $img = $this->getImageDiskPath($i);
            if (is_file($img)) @unlink($img);
        }
        return parent::uninstall();
    }

    public function seedDefaults(): void
    {
        if (Configuration::get('AMN_DIA_ARTICLES')) return;
        Configuration::updateValue('AMN_DIA_ARTICLES', json_encode([
            ['title' => 'Cómo elegir tu primer juguete', 'cat' => 'Guía', 'read' => '6 min', 'tone' => 'rose', 'url' => '#'],
            ['title' => 'Materiales body-safe: lo que debes saber', 'cat' => 'Bienestar', 'read' => '4 min', 'tone' => 'warm', 'url' => '#'],
            ['title' => 'Conversaciones íntimas con la sexóloga A. Ríos', 'cat' => 'Entrevista', 'read' => '12 min', 'tone' => 'sand', 'url' => '#'],
        ]));
    }

    public function hookDisplayHome($params): string
    {
        $articles = json_decode((string) Configuration::get('AMN_DIA_ARTICLES'), true) ?: [];
        // Attach image_url per article from disk file
        foreach ($articles as $i => &$a) {
            $a['image_url'] = $this->getImageWebUrl($i);
        }
        unset($a);
        $this->context->smarty->assign('amn_dia_articles', $articles);
        return $this->fetch('module:amonet_diario/views/templates/hook/diario.tpl');
    }

    private function getImageDiskPath(int $idx): string
    {
        return _PS_MODULE_DIR_ . $this->name . '/views/img/article-' . $idx . '.jpg';
    }

    private function getImageWebUrl(int $idx): string
    {
        $disk = $this->getImageDiskPath($idx);
        if (!is_file($disk)) return '';
        return $this->_path . 'views/img/article-' . $idx . '.jpg?v=' . filemtime($disk);
    }

    // =========================================================================
    // ADMIN
    // =========================================================================

    public function getContent(): string
    {
        $output = '';

        if (Tools::isSubmit('submit_amn_diario')) {
            $articles = [];
            for ($i = 0; $i < self::CARD_COUNT; $i++) {
                $articles[$i] = [
                    'title' => trim((string) Tools::getValue('article_' . $i . '_title')),
                    'cat'   => trim((string) Tools::getValue('article_' . $i . '_cat')),
                    'read'  => trim((string) Tools::getValue('article_' . $i . '_read')),
                    'tone'  => in_array(Tools::getValue('article_' . $i . '_tone'), ['rose', 'warm', 'sand'], true)
                        ? (string) Tools::getValue('article_' . $i . '_tone') : 'rose',
                    'url'   => trim((string) Tools::getValue('article_' . $i . '_url')) ?: '#',
                ];

                // Image upload
                $field = 'article_' . $i . '_image';
                if (!empty($_FILES[$field]['name'])) {
                    $err = $this->saveUploadedImage($field, $i);
                    if ($err !== '') $output .= $this->displayError("Article #{$i}: {$err}");
                }
                if (Tools::getValue('article_' . $i . '_delete') && is_file($this->getImageDiskPath($i))) {
                    @unlink($this->getImageDiskPath($i));
                }
            }
            Configuration::updateValue('AMN_DIA_ARTICLES', json_encode(array_values($articles)));
            $output .= $this->displayConfirmation($this->trans('Configuration saved.', [], 'Admin.Notifications.Success'));
        }

        return $output . $this->renderForm();
    }

    private function saveUploadedImage(string $field, int $idx): string
    {
        $f = $_FILES[$field];
        if ((int) $f['error'] !== UPLOAD_ERR_OK) return 'upload error code ' . (int) $f['error'];
        if ((int) $f['size'] > 5 * 1024 * 1024) return 'image too large (max 5 MB)';
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        $mime = function_exists('mime_content_type') ? mime_content_type($f['tmp_name']) : '';
        if ($mime && !in_array($mime, $allowed, true)) return 'only JPG/PNG/WebP allowed';
        $dir = dirname($this->getImageDiskPath($idx));
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        if (!move_uploaded_file($f['tmp_name'], $this->getImageDiskPath($idx))) return 'could not move file';
        @chmod($this->getImageDiskPath($idx), 0644);
        return '';
    }

    private function renderForm(): string
    {
        $articles = json_decode((string) Configuration::get('AMN_DIA_ARTICLES'), true) ?: [];
        $action = AdminController::$currentIndex . '&configure=' . $this->name . '&token=' . Tools::getAdminTokenLite('AdminModules');

        $cards = '';
        for ($i = 0; $i < self::CARD_COUNT; $i++) {
            $a = $articles[$i] ?? ['title' => '', 'cat' => '', 'read' => '', 'tone' => 'rose', 'url' => '#'];
            $imgUrl = $this->getImageWebUrl($i);
            $imgPreview = $imgUrl
                ? '<img src="' . htmlspecialchars($imgUrl) . '" style="max-width:200px;border:1px solid #ddd"><br>
                   <label><input type="checkbox" name="article_' . $i . '_delete" value="1"> Remove on save</label>'
                : '<em style="color:#888">No image — will fall back to gradient placeholder.</em>';

            $tones = ['rose', 'warm', 'sand'];
            $toneOpts = '';
            foreach ($tones as $t) {
                $sel = ($a['tone'] === $t) ? 'selected' : '';
                $toneOpts .= '<option value="' . $t . '" ' . $sel . '>' . $t . '</option>';
            }

            $cards .= '<fieldset style="border:1px solid #ddd;padding:16px;margin-bottom:16px">
                <legend><strong>Article #' . ($i + 1) . '</strong></legend>
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="article_' . $i . '_title" value="' . htmlspecialchars((string) ($a['title'] ?? '')) . '" class="form-control">
                </div>
                <div class="form-group" style="display:flex;gap:12px">
                    <div style="flex:2"><label>Category label</label>
                        <input type="text" name="article_' . $i . '_cat" value="' . htmlspecialchars((string) ($a['cat'] ?? '')) . '" class="form-control">
                    </div>
                    <div style="flex:1"><label>Read time</label>
                        <input type="text" name="article_' . $i . '_read" value="' . htmlspecialchars((string) ($a['read'] ?? '')) . '" placeholder="6 min" class="form-control">
                    </div>
                    <div style="flex:1"><label>Fallback tone</label>
                        <select name="article_' . $i . '_tone" class="form-control">' . $toneOpts . '</select>
                    </div>
                </div>
                <div class="form-group">
                    <label>URL</label>
                    <input type="text" name="article_' . $i . '_url" value="' . htmlspecialchars((string) ($a['url'] ?? '#')) . '" class="form-control" placeholder="https://...">
                </div>
                <div class="form-group">
                    <label>Image (JPG/PNG/WebP, recommended 800×600)</label><br>
                    ' . $imgPreview . '
                    <input type="file" name="article_' . $i . '_image" accept="image/jpeg,image/png,image/webp" class="form-control" style="margin-top:8px">
                </div>
            </fieldset>';
        }

        return '<div class="panel">
            <h3><i class="icon icon-newspaper-o"></i> amonet · Diario</h3>
            <p style="color:#666">' . self::CARD_COUNT . ' editorial cards on the home page. Upload an image per card or fall back to the gradient placeholder.</p>
            <form method="post" action="' . $action . '" enctype="multipart/form-data">
                ' . $cards . '
                <button type="submit" name="submit_amn_diario" class="btn btn-primary">Save</button>
            </form>
        </div>';
    }
}
