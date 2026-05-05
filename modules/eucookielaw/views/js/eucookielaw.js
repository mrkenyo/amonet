/**
 * EU Cookie Law - Frontend JS
 * Manages consent banner, modal, script blocking and consent persistence.
 */
(function () {
    'use strict';

    var COOKIE_NAME = 'eucookielaw_consent';
    var cfg = window.eucookielawConfig || null;

    if (!cfg || !cfg.enabled) {
        return;
    }

    /* ---------- Cookie helpers ---------- */
    function setCookie(name, value, days) {
        var expires = '';
        if (days) {
            var d = new Date();
            d.setTime(d.getTime() + days * 86400000);
            expires = '; expires=' + d.toUTCString();
        }
        document.cookie = name + '=' + encodeURIComponent(value) + expires + '; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
    }

    function getCookie(name) {
        var match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\\/+^])/g, '\\$1') + '=([^;]*)'));
        return match ? decodeURIComponent(match[1]) : null;
    }

    function deleteCookie(name, domain) {
        var domains = domain ? [domain] : ['', '.' + location.hostname, location.hostname];
        var paths = ['/', location.pathname];
        domains.forEach(function (d) {
            paths.forEach(function (p) {
                document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=' + p + (d ? '; domain=' + d : '');
            });
        });
    }

    /* ---------- UUID ---------- */
    function generateUuid() {
        if (window.crypto && crypto.getRandomValues) {
            var buf = new Uint8Array(16);
            crypto.getRandomValues(buf);
            buf[6] = (buf[6] & 0x0f) | 0x40;
            buf[8] = (buf[8] & 0x3f) | 0x80;
            var hex = [];
            for (var i = 0; i < buf.length; i++) {
                hex.push(('00' + buf[i].toString(16)).slice(-2));
            }
            return hex.slice(0, 4).join('') + '-' + hex.slice(4, 6).join('') + '-' +
                hex.slice(6, 8).join('') + '-' + hex.slice(8, 10).join('') + '-' + hex.slice(10).join('');
        }
        return 'uuid-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
    }

    /* ---------- Consent state ---------- */
    function loadConsent() {
        var raw = getCookie(COOKIE_NAME);
        if (!raw) return null;
        try {
            var data = JSON.parse(raw);
            if (data.revision !== cfg.revision) return null; // re-prompt on revision change
            return data;
        } catch (e) {
            return null;
        }
    }

    function saveConsent(action, categories) {
        var data = {
            uuid: (loadConsent() && loadConsent().uuid) || generateUuid(),
            action: action,
            categories: categories,
            revision: cfg.revision,
            timestamp: Date.now(),
        };
        setCookie(COOKIE_NAME, JSON.stringify(data), cfg.lifetime);

        // Send to server for proof of consent log
        try {
            var fd = new FormData();
            fd.append('ajax', '1');
            fd.append('action', action);
            fd.append('uuid', data.uuid);
            fd.append('categories', JSON.stringify(categories));
            fetch(cfg.urls.consent, { method: 'POST', body: fd, credentials: 'same-origin' })
                .catch(function () { /* fail silently */ });
        } catch (e) { /* old browsers */ }

        return data;
    }

    /* ---------- Script execution ---------- */
    var executedScripts = {};

    function executeScripts(categories) {
        if (!cfg.scripts || !cfg.scripts.length) return;

        cfg.scripts.forEach(function (script, idx) {
            var key = 'script-' + idx;
            if (executedScripts[key]) return;
            if (!categories[script.category]) return;

            // Use a wrapper to inject HTML which can include external <script src> tags
            var wrap = document.createElement('div');
            wrap.innerHTML = script.code;

            var nodes = wrap.querySelectorAll('script');
            nodes.forEach(function (node) {
                var s = document.createElement('script');
                Array.prototype.slice.call(node.attributes).forEach(function (attr) {
                    s.setAttribute(attr.name, attr.value);
                });
                if (node.textContent) {
                    s.text = node.textContent;
                }
                (script.position === 'footer' ? document.body : document.head).appendChild(s);
            });

            // Append non-script nodes (e.g., <noscript>, <img> pixels)
            Array.prototype.slice.call(wrap.childNodes).forEach(function (node) {
                if (node.nodeType === 1 && node.tagName !== 'SCRIPT') {
                    (script.position === 'footer' ? document.body : document.head).appendChild(node);
                }
            });

            executedScripts[key] = true;
        });
    }

    /* ---------- Cookie cleanup on rejection ---------- */
    function cleanupCookies(categories) {
        // Remove well-known tracking cookies for non-consented categories
        var trackingMap = {
            analytics: ['_ga', '_gid', '_gat', '_gcl_au', '__utma', '__utmb', '__utmc', '__utmt', '__utmz'],
            marketing: ['_fbp', 'fr', 'tr', 'IDE', '_gcl_aw', '_gcl_dc', 'NID', '1P_JAR'],
        };
        Object.keys(trackingMap).forEach(function (cat) {
            if (!categories[cat]) {
                trackingMap[cat].forEach(function (c) { deleteCookie(c); });
            }
        });
    }

    /* ---------- UI ---------- */
    var banner = null;
    var modal = null;

    function renderBanner() {
        banner = document.getElementById('eucookielaw-banner');
        if (!banner) return;

        banner.setAttribute('data-position', cfg.position);
        banner.setAttribute('data-layout', cfg.layout);
        banner.setAttribute('data-theme', cfg.theme);

        banner.querySelector('.eucookielaw-title').textContent = cfg.texts.title;
        banner.querySelector('.eucookielaw-message').textContent = cfg.texts.message;

        var links = [];
        if (cfg.urls.cookies) links.push('<a href="' + cfg.urls.cookies + '">Cookies</a>');
        if (cfg.urls.privacy) links.push('<a href="' + cfg.urls.privacy + '">Privacitat</a>');
        banner.querySelector('.eucookielaw-links').innerHTML = links.join('');

        var acceptBtn = banner.querySelector('.eucookielaw-btn-accept');
        acceptBtn.textContent = cfg.texts.accept;

        var rejectBtn = banner.querySelector('.eucookielaw-btn-reject');
        rejectBtn.textContent = cfg.texts.reject;
        rejectBtn.style.display = cfg.showReject ? '' : 'none';

        var settingsBtn = banner.querySelector('.eucookielaw-btn-settings');
        settingsBtn.textContent = cfg.texts.settings;
        settingsBtn.style.display = cfg.showSettings ? '' : 'none';

        banner.addEventListener('click', function (e) {
            var action = e.target.getAttribute('data-action');
            if (!action) return;
            if (action === 'accept') handleAcceptAll();
            else if (action === 'reject') handleRejectAll();
            else if (action === 'settings') openSettings();
        });
    }

    function renderModal() {
        modal = document.getElementById('eucookielaw-modal');
        if (!modal) return;

        modal.querySelector('.eucookielaw-modal-intro').textContent = cfg.texts.message;
        modal.querySelector('.eucookielaw-btn-accept').textContent = cfg.texts.accept;
        modal.querySelector('.eucookielaw-btn-reject').textContent = cfg.texts.reject;
        modal.querySelector('.eucookielaw-btn-reject').style.display = cfg.showReject ? '' : 'none';
        modal.querySelector('.eucookielaw-btn-save').textContent = cfg.texts.save;

        var current = loadConsent();
        var categoriesContainer = modal.querySelector('.eucookielaw-categories');
        categoriesContainer.innerHTML = '';

        Object.keys(cfg.categories).forEach(function (key) {
            var cat = cfg.categories[key];
            var checked = cat.required || (current && current.categories && current.categories[key]);

            var div = document.createElement('div');
            div.className = 'eucookielaw-category';
            div.innerHTML =
                '<div class="eucookielaw-category-header">' +
                    '<h4 class="eucookielaw-category-name"></h4>' +
                    '<label class="eucookielaw-switch">' +
                        '<input type="checkbox" data-category="' + key + '" ' +
                        (checked ? 'checked' : '') + ' ' +
                        (cat.required ? 'disabled' : '') + ' />' +
                        '<span class="eucookielaw-slider"></span>' +
                    '</label>' +
                '</div>' +
                '<p class="eucookielaw-category-desc"></p>';
            div.querySelector('.eucookielaw-category-name').textContent = cat.name;
            div.querySelector('.eucookielaw-category-desc').textContent = cat.description;
            categoriesContainer.appendChild(div);
        });

        modal.addEventListener('click', function (e) {
            var action = e.target.getAttribute('data-action');
            if (!action) return;
            if (action === 'close-modal') closeModal();
            else if (action === 'accept') handleAcceptAll();
            else if (action === 'reject') handleRejectAll();
            else if (action === 'save') handleSaveCustom();
        });
    }

    function showBanner() {
        if (!banner) return;
        banner.setAttribute('data-status', 'visible');
        banner.setAttribute('aria-hidden', 'false');
    }

    function hideBanner() {
        if (!banner) return;
        banner.setAttribute('data-status', 'hidden');
        banner.setAttribute('aria-hidden', 'true');
    }

    function openSettings() {
        if (!modal) return;
        // refresh checkbox states from current consent
        var current = loadConsent();
        var inputs = modal.querySelectorAll('input[data-category]');
        Array.prototype.forEach.call(inputs, function (input) {
            var key = input.getAttribute('data-category');
            if (cfg.categories[key] && cfg.categories[key].required) {
                input.checked = true;
            } else if (current && current.categories) {
                input.checked = !!current.categories[key];
            }
        });
        modal.setAttribute('data-status', 'visible');
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeModal() {
        if (!modal) return;
        modal.setAttribute('data-status', 'hidden');
        modal.setAttribute('aria-hidden', 'true');
    }

    /* ---------- Action handlers ---------- */
    function buildAllAccepted() {
        var cats = {};
        Object.keys(cfg.categories).forEach(function (k) { cats[k] = true; });
        return cats;
    }

    function buildAllRejected() {
        var cats = {};
        Object.keys(cfg.categories).forEach(function (k) {
            cats[k] = !!cfg.categories[k].required;
        });
        return cats;
    }

    function handleAcceptAll() {
        var cats = buildAllAccepted();
        saveConsent('accept_all', cats);
        executeScripts(cats);
        hideBanner();
        closeModal();
    }

    function handleRejectAll() {
        var cats = buildAllRejected();
        saveConsent('reject_all', cats);
        cleanupCookies(cats);
        hideBanner();
        closeModal();
    }

    function handleSaveCustom() {
        var cats = {};
        var inputs = modal.querySelectorAll('input[data-category]');
        Array.prototype.forEach.call(inputs, function (input) {
            cats[input.getAttribute('data-category')] = input.checked || (cfg.categories[input.getAttribute('data-category')] || {}).required;
        });
        saveConsent('custom', cats);
        cleanupCookies(cats);
        executeScripts(cats);
        hideBanner();
        closeModal();
    }

    /* ---------- Public API ---------- */
    window.EUCookieLaw = {
        openSettings: openSettings,
        revoke: function () {
            deleteCookie(COOKIE_NAME);
            location.reload();
        },
        getConsent: loadConsent,
        hasConsent: function (category) {
            var c = loadConsent();
            return !!(c && c.categories && c.categories[category]);
        },
    };

    /* ---------- Wait for age gate (or other blocking overlays) ---------- */
    function isAgeGateBlocking() {
        // Detect ps_agegate module overlay
        var gate = document.getElementById('agegate-overlay') ||
                   document.querySelector('.agegate-overlay') ||
                   document.querySelector('[id*="agegate"]:not(script):not(style)');
        if (!gate) return false;
        // If it's not visible (display:none / hidden / aria-hidden), it's resolved
        var style = window.getComputedStyle(gate);
        if (style.display === 'none' || style.visibility === 'hidden') return false;
        if (gate.getAttribute('aria-hidden') === 'true') return false;
        return true;
    }

    function waitForAgeGate(callback) {
        if (!isAgeGateBlocking()) {
            callback();
            return;
        }

        // Poll until the age gate is gone (max 60 seconds, then give up and show anyway)
        var attempts = 0;
        var maxAttempts = 600; // 60s at 100ms intervals
        var interval = setInterval(function () {
            attempts++;
            if (!isAgeGateBlocking() || attempts >= maxAttempts) {
                clearInterval(interval);
                callback();
            }
        }, 100);

        // Also listen for common age-gate confirmation events
        ['agegate:confirmed', 'agegate:accepted', 'click'].forEach(function (evt) {
            document.addEventListener(evt, function () {
                if (!isAgeGateBlocking()) {
                    clearInterval(interval);
                    callback();
                }
            }, { once: false });
        });
    }

    /* ---------- Init ---------- */
    function init() {
        renderBanner();
        renderModal();

        var consent = loadConsent();
        if (consent) {
            // User has already decided - run scripts according to their preferences
            executeScripts(consent.categories);
        } else {
            // Wait for age gate (if any) before showing the cookie banner
            waitForAgeGate(function () {
                showBanner();
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
