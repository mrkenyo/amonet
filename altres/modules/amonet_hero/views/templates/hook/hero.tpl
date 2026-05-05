{**
 * amonet · Editorial Hero template
 * Author: Tomeu Marqueño
 *}
<section style="padding:0 var(--pad-x);margin-top:24px">
  <div class="amn-hero">
    <div class="amn-hero__copy">
      <div class="eyebrow eyebrow-accent">{$hero.amn_hero_eyebrow|escape:'html':'UTF-8'}</div>
      <div>
        <h1 class="amn-hero__title">
          {$hero.amn_hero_title_1|escape:'html':'UTF-8'}<br>
          <em>{$hero.amn_hero_title_em|escape:'html':'UTF-8'}</em><br>
          {$hero.amn_hero_title_3|escape:'html':'UTF-8'}
        </h1>
        <p class="amn-hero__lede">{$hero.amn_hero_lede|escape:'html':'UTF-8'}</p>
      </div>
      <div class="amn-hero__cta">
        <a class="btn btn-lg" href="{$hero.cta_primary_url}">{$hero.amn_hero_cta_primary|escape:'html':'UTF-8'} →</a>
        <a class="btn btn-outline btn-lg" href="{$hero.cta_secondary_url}">{$hero.amn_hero_cta_secondary|escape:'html':'UTF-8'}</a>
      </div>
    </div>
    <div class="amn-hero__media">
      <div class="media media-rose" style="height:100%">
        <div class="silhouette"></div>
        <div class="label">{$hero.amn_hero_float_label|escape:'html':'UTF-8'}</div>
      </div>
      <a class="amn-hero__floatcard" href="{$hero.float_url}">
        <div class="eyebrow">{l s='Featured product' d='Shop.Theme.Catalog'}</div>
        <div style="font-family:var(--serif);font-size:20px;line-height:1.1">{$hero.amn_hero_float_title|escape:'html':'UTF-8'}</div>
        <div style="display:flex;justify-content:space-between;align-items:center">
          <span class="amn-price">{$hero.amn_hero_float_price|escape:'html':'UTF-8'} {if $hero.amn_hero_float_old}<span class="amn-price__old">{$hero.amn_hero_float_old|escape:'html':'UTF-8'}</span>{/if}</span>
          <span style="color:var(--accent)">→</span>
        </div>
      </a>
      <div class="amn-hero__award">{$hero.amn_hero_award|escape:'html':'UTF-8'}</div>
    </div>
  </div>
</section>
