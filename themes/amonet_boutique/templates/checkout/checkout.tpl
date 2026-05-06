{**
 * Checkout — slim header, single-page editorial flow
 * Author: Tomeu Marqueño
 *}
{extends file='layouts/layout-full-width.tpl'}

{block name='content'}
<section style="padding:32px var(--pad-x) 16px">
  <div class="eyebrow eyebrow-accent" style="margin-bottom:8px">{l s='Step 2 of 3' d='Shop.Theme.Checkout'}</div>
  <h1 style="font-family:var(--serif);font-weight:400;font-size:48px;margin:0;letter-spacing:-0.01em">
    {l s='Shipping &' d='Shop.Theme.Checkout'} <em style="color:var(--accent);font-style:italic">{l s='payment' d='Shop.Theme.Checkout'}</em>
  </h1>
</section>

<section style="padding:32px var(--pad-x) 80px;display:grid;grid-template-columns:1.5fr 1fr;gap:60px">
  <div style="display:flex;flex-direction:column;gap:36px">
    {block name='checkout_step_personal_information'}{include file='checkout/_partials/steps/personal-information.tpl' step=$steps.personal_information|default:null}{/block}
    {block name='checkout_step_addresses'}{include file='checkout/_partials/steps/addresses.tpl' step=$steps.addresses|default:null}{/block}
    {block name='checkout_step_delivery'}{include file='checkout/_partials/steps/delivery.tpl' step=$steps.delivery|default:null}{/block}
    {block name='checkout_step_payment'}{include file='checkout/_partials/steps/payment.tpl' step=$steps.payment|default:null}{/block}
  </div>

  <aside style="align-self:start;position:sticky;top:0">
    <div style="border:1px solid var(--line)">
      <div style="padding:20px 24px;border-bottom:1px solid var(--line)">
        <div class="eyebrow">{l s='Your order' d='Shop.Theme.Checkout'} · {$cart.products_count} {l s='items' d='Shop.Theme.Checkout'}</div>
      </div>
      <div style="padding:8px 24px">
        {foreach from=$cart.products item=product}
          <div style="display:grid;grid-template-columns:56px 1fr auto;gap:14px;align-items:center;padding:14px 0;border-bottom:1px solid var(--line)">
            <div class="media media-rose" style="aspect-ratio:1/1;position:relative">
              {if $product.cover}<img src="{$product.cover.bySize.cart_default.url}" alt="" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0">{else}<div class="silhouette"></div>{/if}
              <span style="position:absolute;top:-6px;right:-6px;width:18px;height:18px;border-radius:50%;background:var(--ink);color:#fff;font-size:10px;display:flex;align-items:center;justify-content:center">{$product.quantity}</span>
            </div>
            <div>
              <div style="font-size:13px;font-family:var(--serif)">{$product.name}</div>
              <div style="font-size:11px;color:var(--ink-3)">{$product.attributes|default:''}</div>
            </div>
            <div style="font-size:13px">{$product.total}</div>
          </div>
        {/foreach}

        <div style="padding-top:12px">
          <div class="amn-summary__row"><span>{l s='Subtotal' d='Shop.Theme.Checkout'}</span><span>{$cart.subtotals.products.value}</span></div>
          {if isset($cart.subtotals.shipping)}
            <div class="amn-summary__row"><span>{$cart.subtotals.shipping.label}</span><span>{$cart.subtotals.shipping.value}</span></div>
          {/if}
        </div>
      </div>
      <div style="padding:20px 24px;border-top:1px solid var(--line);background:var(--bg-soft)" class="amn-summary__total">
        <span>{l s='Total' d='Shop.Theme.Checkout'}</span><span>{$cart.totals.total.value}</span>
      </div>
    </div>

    <div style="margin-top:14px;font-size:11px;color:var(--ink-3);display:flex;flex-direction:column;gap:6px">
      <div>🔒 {l s='100% secure payment · encrypted data (SSL)' d='Shop.Theme.Checkout'}</div>
      <div>📦 {l s='Neutral packaging · no sender' d='Shop.Theme.Checkout'}</div>
      <div>↩ {l s='Free 30-day return · 2-year warranty' d='Shop.Theme.Checkout'}</div>
    </div>
  </aside>
</section>
{/block}
