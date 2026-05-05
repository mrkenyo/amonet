{**
 * amonet · Utility Bar template
 * Author: Tomeu Marqueño
 *}
<div class="ps-utility">
  <div class="marquee">
    {foreach from=$amn_ub_msgs item=m}
      <span>{$m|escape:'html':'UTF-8' nofilter}</span>
    {/foreach}
  </div>
  <div class="right">
    <span>{$amn_ub_right|escape:'html':'UTF-8'}</span>
    <a href="{$amn_ub_help_url}">{l s='Help' d='Shop.Theme.Global'}</a>
    <a href="{$amn_ub_account_url}">{l s='My account' d='Shop.Theme.Customeraccount'}</a>
  </div>
</div>
