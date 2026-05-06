{if isset($pagination) && $pagination.should_be_displayed}
<div style="margin-top:56px;display:flex;justify-content:center;gap:8px">
  {foreach from=$pagination.pages item=p}
    {if $p.current}
      <span style="width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;font-size:12px;border:1px solid var(--ink);background:var(--ink);color:#fff">{$p.page}</span>
    {else}
      <a href="{$p.url}" style="width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;font-size:12px;border:1px solid var(--line-2);color:var(--ink)">{$p.page}</a>
    {/if}
  {/foreach}
</div>
{/if}
