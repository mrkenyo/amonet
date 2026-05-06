{**
 * Cart — editorial 2-column with sticky summary
 * Author: Tomeu Marqueño
 *}
{extends file='layouts/layout-full-width.tpl'}

{block name='content'}
<section style="padding:40px var(--pad-x) 28px;border-bottom:1px solid var(--line)">
  <div class="eyebrow eyebrow-accent" style="margin-bottom:8px">{l s='Step 1 of 3' d='Shop.Theme.Checkout'}</div>
  <h1 style="font-family:var(--serif);font-weight:400;font-size:56px;margin:0;letter-spacing:-0.01em">
    {l s='Your' d='Shop.Theme.Checkout'} <em style="color:var(--accent);font-style:italic">{l s='cart' d='Shop.Theme.Checkout'}</em>
  </h1>
  <div class="amn-stepper">
    <span class="amn-stepper__item is-active"><span class="num">1</span>{l s='Cart' d='Shop.Theme.Checkout'}</span>
    <span class="amn-stepper__item"><span class="num">2</span>{l s='Shipping & payment' d='Shop.Theme.Checkout'}</span>
    <span class="amn-stepper__item"><span class="num">3</span>{l s='Confirmation' d='Shop.Theme.Checkout'}</span>
  </div>
</section>

<section style="padding:40px var(--pad-x) 80px;display:grid;grid-template-columns:1.6fr 1fr;gap:60px">
  <div>
    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:20px">
      <div class="eyebrow">{$cart.products_count} {l s='items' d='Shop.Theme.Checkout'}</div>
    </div>

    {if $cart.products|@count}
      {foreach from=$cart.products item=product}
        <div class="amn-cart-line">
          <div class="media media-rose" style="aspect-ratio:1/1">
            {if $product.cover}<img src="{$product.cover.bySize.cart_default.url}" alt="{$product.name|escape:'html':'UTF-8'}" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0">
            {else}<div class="silhouette"></div><div class="label">{$product.name|truncate:14|upper}</div>{/if}
          </div>
          <div style="display:flex;flex-direction:column;gap:4px">
            <div class="eyebrow">amonet</div>
            <a href="{$product.url}" style="font-family:var(--serif);font-size:22px;line-height:1.1">{$product.name}</a>
            <div style="font-size:12px;color:var(--ink-3);margin-top:2px">{$product.attributes|default:''}</div>
            <div style="display:flex;gap:16px;margin-top:12px;font-size:11px;letter-spacing:0.06em;text-transform:uppercase;color:var(--ink-2)">
              <a href="{$product.remove_from_cart_url}" style="color:var(--ink-2)">✕ {l s='Remove' d='Shop.Theme.Actions'}</a>
            </div>
          </div>
          <div style="display:flex;flex-direction:column;align-items:flex-end;gap:12px">
            <span class="amn-price">{$product.total}</span>
            <form action="{$urls.pages.cart}" method="post" class="amn-qty">
              <input type="hidden" name="token" value="{$static_token}">
              <input type="hidden" name="id_product" value="{$product.id_product}">
              <input type="hidden" name="id_product_attribute" value="{$product.id_product_attribute}">
              <input type="hidden" name="op" value="up">
              <span data-amn-qty="minus">−</span>
              <input class="num" type="number" name="quantity" value="{$product.quantity}" min="1" style="border:0;width:36px;text-align:center;font-family:var(--sans);font-size:13px">
              <span data-amn-qty="plus">+</span>
            </form>
          </div>
        </div>
      {/foreach}
    {else}
      <div style="padding:60px 0;text-align:center;color:var(--ink-3)">
        {l s='Your cart is empty' d='Shop.Theme.Checkout'}
      </div>
    {/if}

    {hook h='displayShoppingCartFooter'}
  </div>

  <aside style="position:sticky;top:0;align-self:start">
    <div class="amn-summary">
      <div class="eyebrow" style="margin-bottom:16px">{l s='Summary' d='Shop.Theme.Checkout'}</div>
      <div class="amn-summary__row"><span>{l s='Subtotal' d='Shop.Theme.Checkout'}</span><span>{$cart.subtotals.products.value}</span></div>
      {if isset($cart.subtotals.shipping)}
        <div class="amn-summary__row"><span>{$cart.subtotals.shipping.label}</span><span>{$cart.subtotals.shipping.value}</span></div>
      {/if}
      {if isset($cart.subtotals.tax)}
        <div class="amn-summary__row"><span>{$cart.subtotals.tax.label}</span><span>{$cart.subtotals.tax.value}</span></div>
      {/if}

      <div style="margin-top:14px;display:flex;border-top:1px solid var(--line);padding-top:14px;gap:8px">
        <input placeholder="{l s='Promo code' d='Shop.Theme.Checkout'}" style="flex:1;padding:10px 12px;border:1px solid var(--line-2);font-size:13px;font-family:var(--sans);outline:none">
        <button class="btn btn-outline" style="padding:10px 16px">{l s='Apply' d='Shop.Theme.Actions'}</button>
      </div>

      <hr class="hr" style="margin:20px 0">

      <div class="amn-summary__total">
        <span>{l s='Total' d='Shop.Theme.Checkout'}</span>
        <span>{$cart.totals.total.value}</span>
      </div>

      <a href="{$urls.pages.order}" class="btn btn-block btn-lg" style="margin-top:20px;text-decoration:none">
        {l s='Continue to checkout' d='Shop.Theme.Checkout'} →
      </a>
    </div>

    <div style="margin-top:18px;display:flex;gap:6px;align-items:center;justify-content:center;font-size:10px;letter-spacing:0.10em;text-transform:uppercase;color:var(--ink-3)">
      VISA · MASTERCARD · APPLE PAY · BIZUM · KLARNA · PAYPAL
    </div>
  </aside>
</section>

{* Cross-sell *}
<section class="amn-section amn-section--soft">
  <h2 style="font-family:var(--serif);font-weight:400;font-size:32px;margin:0 0 28px">{l s='You may also like' d='Shop.Theme.Catalog'}</h2>
  {hook h='displayCrossSellingShoppingCart'}
</section>
{/block}
