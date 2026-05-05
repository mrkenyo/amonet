{**
 * Slim header used on checkout
 * Author: Tomeu Marqueño
 *}
<header id="header" class="amn-header amn-header--checkout">
  <div class="ps-header ps-header--slim">
    <div>
      <a href="{$urls.pages.cart}?action=show" style="display:inline-flex;align-items:center;gap:8px;color:var(--ink-2)">
        <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M9 2 L4 7 L9 12"></path></svg>
        {l s='Back to cart' d='Shop.Theme.Checkout'}
      </a>
    </div>
    <a class="logo" href="{$urls.base_url}">
      {if $shop.logo_details && $shop.logo_details.src}
        <img src="{$shop.logo_details.src}" alt="{$shop.name|escape:'html':'UTF-8'}" style="max-height:32px">
      {else}
        amonet<span class="dot">.</span>
      {/if}
    </a>
    <div style="display:flex;justify-content:flex-end;gap:8px;font-size:11px;color:var(--ink-3);letter-spacing:0.08em;text-transform:uppercase">
      <svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.4"><rect x="3" y="5.5" width="6" height="4.5"></rect><path d="M4.5 5.5 V4 a1.5 1.5 0 0 1 3 0 V5.5"></path></svg>
      {l s='Secure checkout' d='Shop.Theme.Checkout'}
    </div>
  </div>
</header>
