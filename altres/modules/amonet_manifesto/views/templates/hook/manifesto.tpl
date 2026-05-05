{**
 * amonet · Manifesto template — Tomeu Marqueño
 *}
<section class="amn-manifesto">
  <div>
    <div class="eyebrow eyebrow-accent" style="margin-bottom:16px">{$amn_man.eyebrow|escape:'html':'UTF-8'}</div>
    <h2>{$amn_man.title nofilter}</h2>
    <p>{$amn_man.body|escape:'html':'UTF-8'}</p>
    <div class="amn-stats">
      {foreach from=$amn_man_stats item=s}
        <div>
          <div class="amn-stats__n">{$s.n}</div>
          <div class="amn-stats__l">{$s.l}</div>
        </div>
      {/foreach}
    </div>
  </div>
  <div class="media media-warm" style="aspect-ratio:4/5">
    <div class="silhouette"></div>
    <div class="label">EDITORIAL · MANIFIESTO</div>
  </div>
</section>
