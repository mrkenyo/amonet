{**
 * amonet · boutique — editorial dark footer
 * Author: Tomeu Marqueño
 *}
<footer id="footer" class="amn-footer">
  <div class="amn-footer__brand">
    <div class="logo">amonet<span class="dot">.</span></div>
    <p>Una boutique íntima dedicada al placer consciente. Productos cuidadosamente seleccionados, envío 100% discreto.</p>
    <div class="amn-footer__newsletter">
      <div class="eyebrow" style="color:#8C7F84">{l s='Newsletter' d='Shop.Theme.Global'}</div>
      {hook h='displayFooterBefore'}
      {hook h='displayNewsletter' module='ps_emailsubscription'}
      {if !$smarty.capture.default}{*fallback*}{/if}
    </div>
  </div>

  {* Linklists / categorías / ayuda — el módulo ps_linklist + ps_contactinfo se reparten estos slots *}
  <div class="amn-footer__col">
    <h4>{l s='Shop' d='Shop.Theme.Global'}</h4>
    <ul>
      <li><a href="#">{l s='New arrivals' d='Shop.Theme.Catalog'}</a></li>
      <li><a href="#">{l s='Bestsellers' d='Shop.Theme.Catalog'}</a></li>
      <li><a href="#">{l s='Lingerie' d='Shop.Theme.Catalog'}</a></li>
      <li><a href="#">{l s='Wellness' d='Shop.Theme.Catalog'}</a></li>
      <li><a href="#">{l s='Gifts' d='Shop.Theme.Catalog'}</a></li>
    </ul>
  </div>
  <div class="amn-footer__col">
    <h4>{l s='Help' d='Shop.Theme.Global'}</h4>
    <ul>
      <li><a href="#">{l s='Discreet shipping' d='Shop.Theme.Global'}</a></li>
      <li><a href="#">{l s='Returns' d='Shop.Theme.Global'}</a></li>
      <li><a href="#">{l s='Size guide' d='Shop.Theme.Global'}</a></li>
      <li><a href="#">{l s='Product care' d='Shop.Theme.Global'}</a></li>
      <li><a href="#">{l s='FAQ' d='Shop.Theme.Global'}</a></li>
    </ul>
  </div>
  <div class="amn-footer__col">
    <h4>{l s='Boutique' d='Shop.Theme.Global'}</h4>
    {hook h='displayFooter'}
  </div>
  <div class="amn-footer__col">
    <h4>{l s='Legal' d='Shop.Theme.Global'}</h4>
    <ul>
      <li><a href="#">{l s='Terms' d='Shop.Theme.Global'}</a></li>
      <li><a href="#">{l s='Privacy' d='Shop.Theme.Global'}</a></li>
      <li><a href="#">{l s='Cookies' d='Shop.Theme.Global'}</a></li>
      <li><a href="#">{l s='Legal notice' d='Shop.Theme.Global'}</a></li>
      <li><a href="#">{l s='18+ verification' d='Shop.Theme.Global'}</a></li>
    </ul>
  </div>

  <div class="amn-footer__legal">
    <span>© {$smarty.now|date_format:'%Y'} amonet boutique · {l s='Adults only · 18+' d='Shop.Theme.Global'}</span>
    <span>{l s='Secure payment · VISA · Mastercard · Apple Pay · Bizum · Klarna' d='Shop.Theme.Global'}</span>
    <span>Powered by PrestaShop {$smarty.const.PS_INSTALL_VERSION|default:''}</span>
  </div>
</footer>

{hook h='displayBeforeBodyClosingTag'}

</body>
</html>
