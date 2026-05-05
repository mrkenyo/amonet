{**
 * Product Detail Page (PDP) — editorial buy box
 * Author: Tomeu Marqueño
 *}
{extends file='layouts/layout-full-width.tpl'}

{block name='content'}
<section style="padding:16px var(--pad-x) 80px;display:grid;grid-template-columns:80px 1fr 1fr;gap:48px">
  {* THUMB RAIL *}
  <div style="display:flex;flex-direction:column;gap:12px">
    {if isset($product.images)}
      {foreach from=$product.images item=img name=imgs key=k}
        <a href="#" data-image="{$img.bySize.large_default.url}" style="outline:{if $smarty.foreach.imgs.first}1px solid var(--ink){else}none{/if};outline-offset:2px">
          <img src="{$img.bySize.small_default.url}" alt="" style="width:100%;aspect-ratio:1/1;object-fit:cover">
        </a>
      {/foreach}
    {/if}
  </div>

  {* MAIN IMAGE *}
  <div style="position:relative">
    <div class="media media-rose" style="aspect-ratio:4/5">
      {if $product.cover}
        <img src="{$product.cover.bySize.large_default.url}" alt="{$product.name|escape:'html':'UTF-8'}" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0">
      {else}
        <div class="silhouette"></div>
      {/if}
    </div>
    <div style="position:absolute;top:16px;left:16px;display:flex;gap:6px">
      {foreach from=$product.flags item=flag}
        <span class="pill {if $flag.type === 'on-sale'}pill-accent{else}pill-soft{/if}">{$flag.label}</span>
      {/foreach}
    </div>
  </div>

  {* BUY BOX *}
  <div style="display:flex;flex-direction:column;gap:18px;padding-top:8px">
    <div class="eyebrow eyebrow-accent">{$product.category_name|default:''}</div>
    <h1 style="font-family:var(--serif);font-weight:400;font-size:48px;margin:0;line-height:1;letter-spacing:-0.01em">
      {$product.name}
    </h1>

    {if isset($product.product_comments) && $product.product_comments.nb_comments}
      <span class="amn-stars">★★★★★ <span class="amn-stars__count">({$product.product_comments.nb_comments})</span></span>
    {/if}

    <div style="display:flex;align-items:baseline;gap:14px;margin-top:4px">
      <span style="font-family:var(--serif);font-size:38px;color:var(--accent)">{$product.price}</span>
      {if $product.has_discount}
        <span style="font-size:16px;color:var(--ink-3);text-decoration:line-through">{$product.regular_price}</span>
        <span class="pill pill-soft">{l s='Save' d='Shop.Theme.Catalog'} {$product.discount_amount}</span>
      {/if}
    </div>
    <div style="font-size:11px;color:var(--ink-3)">{l s='VAT included. Shipping at checkout.' d='Shop.Theme.Catalog'}</div>

    <p style="font-size:14px;line-height:1.7;color:var(--ink-2);margin:8px 0 0">
      {$product.description_short nofilter}
    </p>

    <hr class="hr">

    <form action="{$urls.pages.cart}" method="post" id="add-to-cart-or-refresh">
      <input type="hidden" name="token" value="{$static_token}">
      <input type="hidden" name="id_product" value="{$product.id}" id="product_page_product_id">
      <input type="hidden" name="id_customization" value="{$product.id_customization|default:0}" id="product_customization_id">

      {block name='product_variants'}{include file='catalog/_partials/product-variants.tpl' groups=$product.attributes_groups|default:[]}{/block}

      <div style="display:flex;gap:12px;margin-top:16px">
        <div class="amn-qty">
          <span data-amn-qty="minus">−</span>
          <input class="num" type="number" name="qty" value="1" min="1" style="border:0;width:44px;text-align:center;font-family:var(--sans)">
          <span data-amn-qty="plus">+</span>
        </div>
        <button class="btn btn-block" style="flex:1" type="submit" data-button-action="add-to-cart">
          {l s='Add to cart' d='Shop.Theme.Actions'} · {$product.price}
        </button>
      </div>
    </form>

    {hook h='displayProductAdditionalInfo' product=$product}
  </div>
</section>

{* Specs / tabs *}
<section style="padding:0 var(--pad-x) 80px">
  {if isset($product.attachments) && $product.attachments|@count || isset($product.features)}
    <div class="amn-grid-3">
      {foreach from=$product.features item=f}
        <div style="padding-bottom:16px;border-bottom:1px solid var(--line)">
          <div class="eyebrow" style="margin-bottom:6px">{$f.name}</div>
          <div style="font-family:var(--serif);font-size:18px">{$f.value}</div>
        </div>
      {/foreach}
    </div>
  {/if}
</section>

{* Reviews *}
<section class="amn-section amn-section--soft">
  {hook h='displayProductTab' product=$product}
  {hook h='displayProductTabContent' product=$product}
</section>

{* Cross-sell / accessories *}
<section style="padding:80px var(--pad-x)">
  <div class="amn-titlebar">
    <h2>{l s='Pair with' d='Shop.Theme.Catalog'}</h2>
  </div>
  <div class="amn-grid-4">
    {hook h='displayFooterProduct' product=$product}
  </div>
</section>
{/block}
