{**
 * amonet · Universes template — Tomeu Marqueño
 *}
<section class="amn-section">
  <div class="amn-titlebar">
    <div>
      <div class="eyebrow eyebrow-accent" style="margin-bottom:10px">{$amn_uni_eyebrow|escape:'html':'UTF-8'}</div>
      <h2>{$amn_uni_title nofilter}</h2>
    </div>
    <a class="btn-ghost" href="#">{l s='See all categories' d='Shop.Theme.Catalog'} →</a>
  </div>

  <div class="amn-universes">
    {foreach from=$amn_uni_cells item=c name=cells}
      <a class="amn-universes__cell {if $smarty.foreach.cells.first}amn-universes__cell--hero{/if}" href="{$c.url}">
        <div class="media media-{$c.tone|default:'rose'}" style="height:100%">
          <div class="silhouette"></div>
          <div class="label">CATEGORY · {$c.title|upper|escape:'html':'UTF-8'}</div>
        </div>
        <div class="label-overlay">
          <div class="eyebrow">{$c.count} {l s='products' d='Shop.Theme.Catalog'}</div>
          <div class="name">{$c.title|escape:'html':'UTF-8'}</div>
        </div>
      </a>
    {/foreach}
  </div>
</section>
