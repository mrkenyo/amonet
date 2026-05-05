{*
* Age Gate banner template
*}
<div id="ps-agegate-overlay"
     class="ps-agegate-overlay"
     role="dialog"
     aria-modal="true"
     aria-labelledby="ps-agegate-title"
     data-confirm-url="{$agegate_confirm_url|escape:'htmlall':'UTF-8'}"
     data-token="{$agegate_token|escape:'htmlall':'UTF-8'}"
     data-denied-url="{$agegate_denied_url|escape:'htmlall':'UTF-8'}"
     data-days="{$agegate_cookie_days|intval}"
     style="--agegate-bg: {$agegate_bg_color|escape:'htmlall':'UTF-8'};
            --agegate-opacity: {$agegate_overlay_opacity|escape:'htmlall':'UTF-8'};
            --agegate-modal-bg: {$agegate_modal_bg|escape:'htmlall':'UTF-8'};
            --agegate-text-color: {$agegate_text_color|escape:'htmlall':'UTF-8'};
            --agegate-confirm-color: {$agegate_confirm_color|escape:'htmlall':'UTF-8'};
            --agegate-deny-color: {$agegate_deny_color|escape:'htmlall':'UTF-8'};">
    <div class="ps-agegate-modal">
        {if $agegate_logo_url}
            <div class="ps-agegate-logo">
                <img src="{$agegate_logo_url|escape:'htmlall':'UTF-8'}" alt="Logo">
            </div>
        {/if}

        <div class="ps-agegate-age-badge">{$agegate_min_age|intval}+</div>

        <h2 id="ps-agegate-title" class="ps-agegate-title">
            {$agegate_title|escape:'htmlall':'UTF-8'}
        </h2>

        <p class="ps-agegate-message">
            {$agegate_message|escape:'htmlall':'UTF-8'}
        </p>

        <div class="ps-agegate-actions">
            <button type="button" class="ps-agegate-btn ps-agegate-btn-confirm" id="ps-agegate-confirm">
                {$agegate_confirm_text|escape:'htmlall':'UTF-8'}
            </button>
            <button type="button" class="ps-agegate-btn ps-agegate-btn-deny" id="ps-agegate-deny">
                {$agegate_deny_text|escape:'htmlall':'UTF-8'}
            </button>
        </div>
    </div>
</div>
