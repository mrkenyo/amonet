<?php
/**
 * Age Gate confirmation endpoint.
 *
 * Stores the confirmation in the PrestaShop session cookie AND a dedicated
 * HTTP cookie so the decision survives page reloads and browser restarts
 * for the configured number of days (default: 7).
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

class Ps_AgeGateConfirmModuleFrontController extends ModuleFrontController
{
    public $ssl = true;
    public $auth = false;

    public function initContent(): void
    {
        parent::initContent();

        // This controller only handles POST; reject anything else.
        if (Tools::getValue('action') !== 'confirm' || !Tools::isSubmit('ajax')) {
            if (!$this->isAjaxRequest()) {
                Tools::redirect('index.php');
                return;
            }
        }
    }

    public function displayAjax(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        // CSRF protection: validate the PrestaShop token
        $token = Tools::getValue('token');
        if (!$token || $token !== Tools::getToken(false)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Invalid token']);
            exit;
        }

        $action = Tools::getValue('action');
        $days = (int) Configuration::get('AGEGATE_COOKIE_DAYS');
        if ($days < 1) {
            $days = 7;
        }

        if ($action === 'confirm') {
            $expires = time() + ($days * 86400);

            // Save in PrestaShop cookie (session-bound)
            $this->context->cookie->__set('agegate_confirmed', 1);
            $this->context->cookie->__set('agegate_expires', $expires);
            $this->context->cookie->write();

            // Also set a dedicated HTTP cookie for reliability (survives logout etc.)
            $this->setHttpCookie('ps_agegate_confirmed', '1', $expires);

            echo json_encode([
                'success' => true,
                'expires' => $expires,
                'days' => $days,
            ]);
            exit;
        }

        if ($action === 'deny') {
            $redirect = Configuration::get('AGEGATE_DENIED_URL');
            if (!$redirect || !filter_var($redirect, FILTER_VALIDATE_URL)) {
                $redirect = 'https://www.google.com';
            }

            echo json_encode([
                'success' => true,
                'redirect' => $redirect,
            ]);
            exit;
        }

        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
        exit;
    }

    protected function setHttpCookie(string $name, string $value, int $expires): void
    {
        $secure = Tools::usingSecureMode();
        $domain = Context::getContext()->shop->domain ?? '';

        if (PHP_VERSION_ID >= 70300) {
            setcookie($name, $value, [
                'expires' => $expires,
                'path' => '/',
                'domain' => '',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            setcookie($name, $value, $expires, '/', '', $secure, true);
        }
    }

    protected function isAjaxRequest(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}
