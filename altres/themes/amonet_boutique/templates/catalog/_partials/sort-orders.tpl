{if isset($listing)}
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:28px;padding-bottom:16px;border-bottom:1px solid var(--line);font-size:12px">
  <div style="color:var(--ink-3)">
    {l s='Showing %from%-%to% of %total%' d='Shop.Theme.Catalog' sprintf=['%from%'=>$listing.pagination.items_shown_from, '%to%'=>$listing.pagination.items_shown_to, '%total%'=>$listing.pagination.total_items]}
  </div>
  {if isset($listing.sort_orders) && $listing.sort_orders|@count}
    <div>
      {l s='Sort by' d='Shop.Theme.Catalog'}:
      <select onchange="if(this.value){literal}window.location.href=this.value{/literal}" style="border:0;background:transparent;font:inherit">
        {foreach from=$listing.sort_orders item=so}
          <option value="{$so.url}" {if $so.current}selected{/if}>{$so.label}</option>
        {/foreach}
      </select>
    </div>
  {/if}
</div>
{/if}
