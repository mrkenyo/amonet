{**
 * amonet · Bestsellers template — Tomeu Marqueño
 *}
{if $amn_bs_products|@count}
<section class="amn-section amn-section--soft">
  <div class="amn-titlebar">
    <div>
      <div class="eyebrow eyebrow-accent" style="margin-bottom:10px">{$amn_bs_eyebrow|escape:'html':'UTF-8'}</div>
      <h2>{$amn_bs_title|escape:'html':'UTF-8'}</h2>
    </div>
  </div>

  <div class="amn-grid-4">
    {foreach from=$amn_bs_products item=p}
      <article class="amn-product">
        <div class="amn-product__media media media-rose">
          <a href="{$p.url}">
            {if $p.cover_url}
              <img src="{$p.cover_url}" alt="{$p.name|escape:'html':'UTF-8'}" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0">
            {else}
              <div class="silhouette"></div>
              <div class="label">{$p.name|truncate:24|upper}</div>
            {/if}
          </a>
          {if $p.has_discount}
            <div class="amn-product__badges">
              <span class="pill pill-accent">{l s='Sale' d='Shop.Theme.Catalog'}</span>
            </div>
          {/if}
          <button class="amn-product__wishlist" data-toggle aria-label="{l s='Add to wishlist' d='Shop.Theme.Actions'}">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M8 14 s-5-3.2-5-7 a3 3 0 0 1 5-2 a3 3 0 0 1 5 2 c0 3.8-5 7-5 7 z"></path></svg>
          </button>
        </div>
        <div>
          {if $p.category_name}<div class="amn-product__cat">{$p.category_name|escape:'html':'UTF-8'}</div>{/if}
          <a href="{$p.url}" class="amn-product__name">{$p.name|escape:'html':'UTF-8'}</a>
          <div class="amn-product__bottom">
            <span class="amn-price{if $p.has_discount} amn-price--accent{/if}">
              {$p.price nofilter}
              {if $p.regular_price}<span class="amn-price__old">{$p.regular_price nofilter}</span>{/if}
            </span>
          </div>
        </div>
      </article>
    {/foreach}
  </div>
</section>
{/if}
