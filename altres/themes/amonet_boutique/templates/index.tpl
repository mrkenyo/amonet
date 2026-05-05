{**
 * amonet · boutique — home (editorial)
 * Author: Tomeu Marqueño
 * The home is composed entirely from hooks driven by amonet_* modules.
 *}
{extends file='layouts/layout-full-width.tpl'}

{block name='content'}
  <div class="amn-home">
    {* 01 · Hero (amonet_hero) *}
    {hook h='displayHomeHero'}

    {* Slider de imagen (ps_imageslider) — fallback si no hay hero custom *}
    {hook h='displayTopColumn'}

    {* 02 · Value bar (amonet_valuebar) *}

    {* 03 · Universos / categorías (amonet_universes) *}
    {* 04 · Bestsellers (ps_featuredproducts) *}
    <section class="amn-section amn-section--soft">
      <div class="amn-titlebar">
        <div>
          <div class="eyebrow eyebrow-accent" style="margin-bottom:10px">{l s='Most loved' d='Shop.Theme.Catalog'}</div>
          <h2>{l s='Bestsellers' d='Shop.Theme.Catalog'}</h2>
        </div>
      </div>
      {hook h='displayHomeTab'}
      {hook h='displayHomeTabContent'}
    </section>

    {* 05 · Manifesto (amonet_manifesto) *}
    {* 06 · Diario / editorial (amonet_diario) *}
    {hook h='displayHome'}
  </div>
{/block}
