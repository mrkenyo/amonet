{*
* Product Tabs Slider Template
*}
{if $pts_tabs|count > 0}
<section class="pts-section">
    <div class="pts-header">
        {if $pts_title}<h2 class="pts-title">{$pts_title|escape:'html':'UTF-8'}</h2>{/if}
        {if $pts_subtitle}<p class="pts-subtitle">{$pts_subtitle|escape:'html':'UTF-8'}</p>{/if}
    </div>

    <div class="pts-container">
        <ul class="pts-tabs-nav" role="tablist">
            {foreach from=$pts_tabs item=tab key=k}
                <li role="presentation">
                    <button type="button"
                            class="pts-tab-button{if $k == 0} is-active{/if}"
                            data-tab-target="pts-tab-{$tab.id_tab}"
                            role="tab"
                            aria-selected="{if $k == 0}true{else}false{/if}">
                        {$tab.title|escape:'html':'UTF-8'}
                    </button>
                </li>
            {/foreach}
        </ul>

        <div class="pts-tabs-content">
            {foreach from=$pts_tabs item=tab key=k}
                <div id="pts-tab-{$tab.id_tab}"
                     class="pts-tab-pane{if $k == 0} is-active{/if}"
                     role="tabpanel"
                     aria-hidden="{if $k == 0}false{else}true{/if}">

                    <div class="pts-slider-wrapper"
                         data-visible-desktop="{$pts_visible_desktop|intval}"
                         data-visible-tablet="{$pts_visible_tablet|intval}"
                         data-visible-mobile="{$pts_visible_mobile|intval}"
                         data-autoplay="{if $pts_autoplay}1{else}0{/if}"
                         data-autoplay-speed="{$pts_autoplay_speed|intval}">

                        <button type="button" class="pts-slider-arrow pts-slider-prev" aria-label="{l s='Anterior' d='Modules.Producttabsslider.Shop'}">
                            <span aria-hidden="true">&#8249;</span>
                        </button>

                        <div class="pts-slider-track">
                            {foreach from=$tab.products item=product}
                                <article class="pts-slide js-product product-miniature" data-id-product="{$product.id_product}">
                                    <div class="pts-product-card">
                                        <a href="{$product.url}" class="pts-product-img-link">
                                            {if !empty($product.cover.bySize.home_default.url)}
                                                <img src="{$product.cover.bySize.home_default.url}"
                                                     alt="{$product.cover.legend|default:$product.name|escape:'html':'UTF-8'}"
                                                     class="pts-product-img"
                                                     loading="lazy" />
                                            {elseif !empty($product.default_image.bySize.home_default.url)}
                                                <img src="{$product.default_image.bySize.home_default.url}"
                                                     alt="{$product.name|escape:'html':'UTF-8'}"
                                                     class="pts-product-img"
                                                     loading="lazy" />
                                            {else}
                                                <img src="{$urls.no_picture_image.bySize.home_default.url}"
                                                     alt="{$product.name|escape:'html':'UTF-8'}"
                                                     class="pts-product-img"
                                                     loading="lazy" />
                                            {/if}

                                            {if !empty($product.flags)}
                                                <ul class="pts-product-flags">
                                                    {foreach from=$product.flags item=flag}
                                                        <li class="pts-product-flag pts-flag-{$flag.type}">{$flag.label}</li>
                                                    {/foreach}
                                                </ul>
                                            {/if}
                                        </a>

                                        <div class="pts-product-info">
                                            <h3 class="pts-product-name">
                                                <a href="{$product.url}">{$product.name|escape:'html':'UTF-8'}</a>
                                            </h3>

                                            <div class="pts-product-price-wrapper">
                                                {if $product.has_discount}
                                                    <span class="pts-product-regular-price">{$product.regular_price}</span>
                                                {/if}
                                                <span class="pts-product-price">{$product.price}</span>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            {/foreach}
                        </div>

                        <button type="button" class="pts-slider-arrow pts-slider-next" aria-label="{l s='Següent' d='Modules.Producttabsslider.Shop'}">
                            <span aria-hidden="true">&#8250;</span>
                        </button>

                        <div class="pts-slider-dots" aria-hidden="true"></div>
                    </div>
                </div>
            {/foreach}
        </div>
    </div>
</section>
{/if}
