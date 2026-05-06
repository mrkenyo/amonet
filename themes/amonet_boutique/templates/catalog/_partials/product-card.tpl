{**
 * Editorial product card
 * Author: Tomeu Marqueño
 *}
<article class="amn-product js-product-miniature" data-id-product="{$product.id_product}">
  <div class="amn-product__media media media-rose">
    <a href="{$product.url}">
      {if $product.cover}
        <img src="{$product.cover.bySize.home_default.url}" alt="{$product.cover.legend|default:$product.name|escape:'html':'UTF-8'}" style="width:100%;height:100%;object-fit:cover;position:absolute;inset:0">
      {else}
        <div class="silhouette"></div>
        <div class="label">{$product.name|truncate:24|upper}</div>
      {/if}
    </a>
    <div class="amn-product__badges">
      {if isset($product.flags)}
        {foreach from=$product.flags item=flag}
          <span class="pill {if $flag.type === 'on-sale'}pill-accent{elseif $flag.type === 'new'}pill-dark{else}pill-soft{/if}">{$flag.label}</span>
        {/foreach}
      {/if}
      {if $product.has_discount}
        <span class="pill pill-accent">{$product.discount_percentage}</span>
      {/if}
    </div>
    <button class="amn-product__wishlist" data-toggle aria-label="{l s='Add to wishlist' d='Shop.Theme.Actions'}">
      <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M8 14 s-5-3.2-5-7 a3 3 0 0 1 5-2 a3 3 0 0 1 5 2 c0 3.8-5 7-5 7 z"></path></svg>
    </button>
  </div>
  <div>
    <div class="amn-product__cat">{$product.category_name|default:''}</div>
    <a href="{$product.url}" class="amn-product__name">{$product.name}</a>
    <div class="amn-product__bottom">
      <span class="amn-price{if $product.has_discount} amn-price--accent{/if}">
        {$product.price}
        {if $product.has_discount}<span class="amn-price__old">{$product.regular_price}</span>{/if}
      </span>
      {if isset($product.product_comments) && $product.product_comments.nb_comments}
        <span class="amn-stars">★★★★★ <span class="amn-stars__count">({$product.product_comments.nb_comments})</span></span>
      {/if}
    </div>
  </div>
</article>
