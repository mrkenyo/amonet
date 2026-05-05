{**
 * Category listing — editorial filters left, grid right
 * Author: Tomeu Marqueño
 *}
{extends file='layouts/layout-full-width.tpl'}

{block name='content'}
<section style="padding:32px var(--pad-x) 28px;border-bottom:1px solid var(--line)">
  <div style="display:grid;grid-template-columns:1.2fr 1fr;gap:60px;align-items:end">
    <div>
      <div class="eyebrow eyebrow-accent" style="margin-bottom:10px">{$listing.pagination.total_items} {l s='products' d='Shop.Theme.Catalog'}</div>
      <h1 style="font-family:var(--serif);font-weight:400;font-size:64px;margin:0;letter-spacing:-0.01em;line-height:1">
        {$category.name}
      </h1>
    </div>
    {if $category.description}
      <div style="font-size:14px;line-height:1.7;color:var(--ink-2)">{$category.description nofilter}</div>
    {/if}
  </div>
</section>

<section style="padding:32px var(--pad-x) 80px;display:grid;grid-template-columns:260px 1fr;gap:48px">
  <aside id="left-column">
    {hook h='displayLeftColumn'}
  </aside>

  <div id="js-product-list-top">
    {include file='catalog/_partials/sort-orders.tpl' listing=$listing}
  </div>

  <div id="js-product-list">
    {if $listing.products|@count}
      <div class="amn-grid-3" style="grid-template-columns:repeat(3,1fr)">
        {foreach from=$listing.products item=product}
          {include file='catalog/_partials/product-card.tpl' product=$product}
        {/foreach}
      </div>
    {else}
      <p style="padding:60px 0;text-align:center;color:var(--ink-3)">{l s='No products available in this category.' d='Shop.Theme.Catalog'}</p>
    {/if}

    <div id="js-product-list-bottom">
      {include file='catalog/_partials/pagination.tpl' pagination=$listing.pagination}
    </div>
  </div>
</section>
{/block}
