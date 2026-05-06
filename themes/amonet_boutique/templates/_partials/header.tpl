{**
 * amonet · boutique — main editorial header
 * Author: Tomeu Marqueño
 *}
<header id="header" class="amn-header">

  {* Utility bar (driven by amonet_utilitybar via displayNav1) *}
  {hook h='displayNav1'}

  <div class="ps-header">
    <div class="nav-left">
      {hook h='displayTop'}
    </div>
    <a class="logo" href="{$urls.base_url}">
      {if $shop.logo_details && $shop.logo_details.src}
        <img src="{$shop.logo_details.src}" alt="{$shop.name|escape:'html':'UTF-8'}" style="max-height:36px">
      {else}
        amonet<span class="dot">.</span>
      {/if}
    </a>
    <div class="actions">
      <a class="icn" href="#" aria-label="{l s='Search' d='Shop.Theme.Actions'}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4"><circle cx="7" cy="7" r="5"></circle><line x1="11" y1="11" x2="14.5" y2="14.5"></line></svg>
      </a>
      <a class="icn" href="{$urls.pages.my_account}" aria-label="{l s='Account' d='Shop.Theme.Actions'}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4"><circle cx="8" cy="5.5" r="2.7"></circle><path d="M2.5 14.5 c0-3 2.5-5 5.5-5 s5.5 2 5.5 5"></path></svg>
      </a>
      <a class="icn" href="#" aria-label="{l s='Wishlist' d='Shop.Theme.Actions'}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M8 14 s-5-3.2-5-7 a3 3 0 0 1 5-2 a3 3 0 0 1 5 2 c0 3.8-5 7-5 7 z"></path></svg>
      </a>
      <a class="icn" href="{$urls.pages.cart}?action=show" aria-label="{l s='Cart' d='Shop.Theme.Actions'}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M3 4 h10 l-1 9 H4 z"></path><path d="M5.5 4 a2.5 2.5 0 0 1 5 0"></path></svg>
        {if isset($cart.products_count) && $cart.products_count > 0}
          <span class="badge">{$cart.products_count}</span>
        {/if}
      </a>
    </div>
  </div>

</header>
