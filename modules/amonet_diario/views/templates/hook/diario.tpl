{**
 * amonet · Diario template — Tomeu Marqueño
 *}
{if $amn_dia_articles|@count}
<section class="amn-diario">
  <div class="amn-titlebar">
    <div>
      <div class="eyebrow eyebrow-accent" style="margin-bottom:10px">{l s='Editorial' d='Shop.Theme.Catalog'}</div>
      <h2 style="font-size:44px">{l s='Intimate journal' d='Shop.Theme.Catalog'}</h2>
    </div>
    <a class="btn-ghost" href="#">{l s='All stories' d='Shop.Theme.Catalog'} →</a>
  </div>
  <div class="amn-grid-3">
    {foreach from=$amn_dia_articles item=a}
      <a class="amn-diario__card" href="{$a.url}" style="text-decoration:none;color:inherit">
        {if $a.image_url}
          <div style="aspect-ratio:3/2;overflow:hidden;position:relative">
            <img src="{$a.image_url}" alt="{$a.title|escape:'html':'UTF-8'}" style="width:100%;height:100%;object-fit:cover;display:block">
          </div>
        {else}
          <div class="media media-{$a.tone|default:'rose'}" style="aspect-ratio:3/2">
            <div class="label">JOURNAL · {$a.cat|upper|escape:'html':'UTF-8'}</div>
          </div>
        {/if}
        <div class="eyebrow">{$a.cat|escape:'html':'UTF-8'}{if $a.read} · {$a.read|escape:'html':'UTF-8'} {l s='read' d='Shop.Theme.Catalog'}{/if}</div>
        <div class="amn-diario__title">{$a.title|escape:'html':'UTF-8'}</div>
        <span class="amn-diario__more">{l s='Read article' d='Shop.Theme.Catalog'} →</span>
      </a>
    {/foreach}
  </div>
</section>
{/if}
