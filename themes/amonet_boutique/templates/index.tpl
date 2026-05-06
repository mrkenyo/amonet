{**
 * amonet · boutique — home (editorial)
 * Author: Tomeu Marqueño
 * The home is composed entirely from hooks driven by amonet_* modules.
 *}
{extends file='layouts/layout-full-width.tpl'}

{block name='content'}
  <div class="amn-home">
    {* All home modules render here in order set by hm.position:
       1 · amonet_hero
       2 · amonet_valuebar
       3 · amonet_universes
       4 · amonet_bestsellers   (real sales-driven)
       5 · amonet_manifesto
       6 · amonet_diario        *}
    {hook h='displayHome'}
  </div>
{/block}
