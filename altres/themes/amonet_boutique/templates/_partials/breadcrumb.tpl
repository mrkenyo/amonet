{if isset($breadcrumb.links) && $breadcrumb.links|@count > 1}
<nav class="breadcrumb" style="padding:32px var(--pad-x) 0;font-size:11px;letter-spacing:0.10em;text-transform:uppercase;color:var(--ink-3)">
  {foreach from=$breadcrumb.links item=path name=breadcrumb}
    {if !$smarty.foreach.breadcrumb.last}
      <a href="{$path.url}">{$path.title}</a> ·
    {else}
      <span style="color:var(--ink)">{$path.title}</span>
    {/if}
  {/foreach}
</nav>
{/if}
