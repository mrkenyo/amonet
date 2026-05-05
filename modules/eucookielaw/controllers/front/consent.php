<?php
/**
 * AJAX endpoint to log consent decisions (proof of consent for GDPR)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class EucookielawConsentModuleFrontController extends ModuleFrontController
{
    public $ssl = true;
    public $ajax = true;

    public function postProcess()
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!Tools::getValue('ajax')) {
            $this->sendResponse(['success' => false, 'error' => 'Invalid request'], 400);
        }

        $action = Tools::getValue('action');
        $categoriesRaw = Tools::getValue('categories');
        $uuid = Tools::getValue('uuid');

        $allowedActions = ['accept_all', 'reject_all', 'custom', 'revoke'];
        if (!in_array($action, $allowedActions, true)) {
            $this->sendResponse(['success' => false, 'error' => 'Invalid action'], 400);
        }

        if (empty($uuid) || !preg_match('/^[a-f0-9-]{8,64}$/i', $uuid)) {
            $this->sendResponse(['success' => false, 'error' => 'Invalid UUID'], 400);
        }

        $categories = json_decode($categoriesRaw, true);
        if (!is_array($categories)) {
            $categories = [];
        }

        // Sanitize categories: only allow keys from configured categories
        $configured = json_decode(Configuration::get('EUCOOKIELAW_CATEGORIES'), true) ?: [];
        $clean = [];
        foreach ($configured as $key => $cat) {
            $clean[$key] = !empty($cat['required']) ? true : (bool) ($categories[$key] ?? false);
        }

        $idCustomer = (int) ($this->context->customer->id ?? 0) ?: null;
        $ip = Tools::getRemoteAddr();
        $ipHash = hash('sha256', $ip . _COOKIE_KEY_);
        $userAgent = isset($_SERVER['HTTP_USER_AGENT'])
            ? Tools::substr($_SERVER['HTTP_USER_AGENT'], 0, 255)
            : null;

        $inserted = Db::getInstance()->insert('eucookielaw_consent', [
            'consent_uuid' => pSQL($uuid),
            'id_customer' => $idCustomer,
            'id_shop' => (int) $this->context->shop->id,
            'ip_hash' => pSQL($ipHash),
            'user_agent' => pSQL($userAgent),
            'categories' => pSQL(json_encode($clean)),
            'revision' => (int) Configuration::get('EUCOOKIELAW_REVISION'),
            'action' => pSQL($action),
            'date_add' => date('Y-m-d H:i:s'),
        ]);

        if (!$inserted) {
            $this->sendResponse(['success' => false, 'error' => 'Database error'], 500);
        }

        $this->sendResponse([
            'success' => true,
            'uuid' => $uuid,
            'categories' => $clean,
            'revision' => (int) Configuration::get('EUCOOKIELAW_REVISION'),
        ]);
    }

    protected function sendResponse(array $data, int $code = 200)
    {
        http_response_code($code);
        echo json_encode($data);
        exit;
    }
}
