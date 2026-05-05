{*
* Category Bestsellers Slider Template
*}
{if $cbs_products|count > 0}
<section class="cbs-slider-section" aria-label="{$cbs_title|escape:'html':'UTF-8'}">
    <div class="cbs-slider-header">
        <h2 class="cbs-slider-title">{$cbs_title|escape:'html':'UTF-8'}</h2>
        {if $cbs_show_view_all && $cbs_category_url}
            <a href="{$cbs_category_url}" class="cbs-slider-view-all">
                {l s='Veure tots' d='Modules.Categorybestsellersslider.Shop'}
                <span aria-hidden="true">&rarr;</span>
            </a>
        {/if}
    </div>

    <div class="cbs-slider-wrapper"
         data-visible-desktop="{$cbs_visible_desktop|intval}"
         data-visible-tablet="{$cbs_visible_tablet|intval}"
         data-visible-mobile="{$cbs_visible_mobile|intval}"
         data-autoplay="{if $cbs_autoplay}1{else}0{/if}"
         data-autoplay-speed="{$cbs_autoplay_speed|intval}">

        <button type="button" class="cbs-slider-arrow cbs-slider-prev" aria-label="{l s='Anterior' d='Modules.Categorybestsellersslider.Shop'}">
            <span aria-hidden="true">&#8249;</span>
        </button>

        <div class="cbs-slider-track">
            {foreach from=$cbs_products item=product}
                <article class="cbs-slide js-product product-miniature" data-id-product="{$product.id_product}">
                    <div class="cbs-product-card">
                        <a href="{$product.url}" class="cbs-product-img-link">
                            {if !empty($product.cover.bySize.home_default.url)}
                                <img src="{$product.cover.bySize.home_default.url}"
                                     alt="{$product.cover.legend|default:$product.name|escape:'html':'UTF-8'}"
                                     class="cbs-product-img"
                                     loading="lazy" />
                            {elseif !empty($product.default_image.bySize.home_default.url)}
                                <img src="{$product.default_image.bySize.home_default.url}"
                                     alt="{$product.name|escape:'html':'UTF-8'}"
                                     class="cbs-product-img"
                                     loading="lazy" />
                            {else}
                                <img src="{$urls.no_picture_image.bySize.home_default.url}"
                                     alt="{$product.name|escape:'html':'UTF-8'}"
                                     class="cbs-product-img"
                                     loading="lazy" />
                            {/if}

                            {if !empty($product.flags)}
                                <ul class="cbs-product-flags">
                                    {foreach from=$product.flags item=flag}
                                        <li class="cbs-product-flag cbs-flag-{$flag.type}">{$flag.label}</li>
                                    {/foreach}
                                </ul>
                            {/if}
                        </a>

                        <div class="cbs-product-info">
                            <h3 class="cbs-product-name">
                                <a href="{$product.url}">{$product.name|escape:'html':'UTF-8'}</a>
                            </h3>

                            <div class="cbs-product-price-wrapper">
                                {if $product.has_discount}
                                    <span class="cbs-product-regular-price">{$product.regular_price}</span>
                                {/if}
                                <span class="cbs-product-price">{$product.price}</span>
                            </div>
                        </div>
                    </div>
                </article>
            {/foreach}
        </div>

        <button type="button" class="cbs-slider-arrow cbs-slider-next" aria-label="{l s='Següent' d='Modules.Categorybestsellersslider.Shop'}">
            <span aria-hidden="true">&#8250;</span>
        </button>

        <div class="cbs-slider-dots" aria-hidden="true"></div>
    </div>
</section>
{/if}
