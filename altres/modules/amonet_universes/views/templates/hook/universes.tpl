{**
 * amonet · Universes template — Tomeu Marqueño
 *}
{if $amn_uni_cells|@count}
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
        {if $c.img}
          <div style="position:relative;height:100%;overflow:hidden">
            <img src="{$c.img}" alt="{$c.title|escape:'html':'UTF-8'}" style="width:100%;height:100%;object-fit:cover;display:block">
            <div style="position:absolute;inset:0;background:linear-gradient(180deg, rgba(26,20,22,0) 50%, rgba(26,20,22,0.55) 100%);pointer-events:none"></div>
          </div>
        {else}
          <div class="media media-{$c.tone|default:'rose'}" style="height:100%">
            <div class="silhouette"></div>
            <div class="label">CATEGORY · {$c.title|upper|escape:'html':'UTF-8'}</div>
          </div>
        {/if}
        <div class="label-overlay">
          <div class="eyebrow">{$c.count} {l s='products' d='Shop.Theme.Catalog'}</div>
          <div class="name">{$c.title|escape:'html':'UTF-8'}</div>
        </div>
      </a>
    {/foreach}
  </div>
</section>
{/if}
