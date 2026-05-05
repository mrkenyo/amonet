/**
 * Age Gate — client-side controller
 *
 * Handles the confirmation flow. On "confirm" it calls the module's front
 * controller, which writes both a PrestaShop session cookie and a dedicated
 * HTTP cookie that lasts N days (configurable, default 7).
 */
(function () {
    'use strict';

    function init() {
        var overlay = document.getElementById('ps-agegate-overlay');
        if (!overlay) {
            return;
        }

        // Lock scroll while the banner is visible
        document.documentElement.classList.add('ps-agegate-active');

        var confirmBtn = document.getElementById('ps-agegate-confirm');
        var denyBtn = document.getElementById('ps-agegate-deny');

        var confirmUrl = overlay.getAttribute('data-confirm-url');
        var token = overlay.getAttribute('data-token');
        var deniedUrl = overlay.getAttribute('data-denied-url');
        var days = parseInt(overlay.getAttribute('data-days'), 10) || 7;

        if (confirmBtn) {
            confirmBtn.addEventListener('click', function () {
                handleAction('confirm');
            });
        }

        if (denyBtn) {
            denyBtn.addEventListener('click', function () {
                handleAction('deny');
            });
        }

        function handleAction(action) {
            setLoading(true);

            var body = new URLSearchParams();
            body.append('ajax', '1');
            body.append('action', action);
            body.append('token', token);

            fetch(confirmUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: body.toString()
            })
                .then(function (resp) {
                    return resp.json().catch(function () {
                        return { success: false };
                    });
                })
                .then(function (data) {
                    if (action === 'confirm') {
                        if (data && data.success) {
                            // Extra client-side fallback cookie so a reload
                            // never re-shows the banner even if server cookies
                            // failed for any reason.
                            writeFallbackCookie(days);
                            closeBanner();
                        } else {
                            setLoading(false);
                        }
                    } else if (action === 'deny') {
                        var target = (data && data.redirect) ? data.redirect : deniedUrl;
                        if (target) {
                            window.location.replace(target);
                        } else {
                            window.location.replace('about:blank');
                        }
                    }
                })
                .catch(function () {
                    if (action === 'deny' && deniedUrl) {
                        window.location.replace(deniedUrl);
                    } else {
                        setLoading(false);
                    }
                });
        }

        function setLoading(loading) {
            if (confirmBtn) confirmBtn.disabled = !!loading;
            if (denyBtn) denyBtn.disabled = !!loading;
        }

        function closeBanner() {
            overlay.style.transition = 'opacity 0.25s ease';
            overlay.style.opacity = '0';
            setTimeout(function () {
                document.documentElement.classList.remove('ps-agegate-active');
                if (overlay.parentNode) {
                    overlay.parentNode.removeChild(overlay);
                }
            }, 260);
        }

        function writeFallbackCookie(days) {
            var expires = new Date();
            expires.setTime(expires.getTime() + (days * 24 * 60 * 60 * 1000));
            var secure = window.location.protocol === 'https:' ? '; Secure' : '';
            document.cookie = 'ps_agegate_confirmed=1'
                + '; expires=' + expires.toUTCString()
                + '; path=/'
                + '; SameSite=Lax'
                + secure;
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
