{foreach from=$javascript.external item=js}
  <script src="{$js.uri}"{if isset($js.attribute) && $js.attribute} {$js.attribute}{/if}></script>
{/foreach}
{foreach from=$javascript.inline item=js}
  <script>{$js.content nofilter}</script>
{/foreach}
