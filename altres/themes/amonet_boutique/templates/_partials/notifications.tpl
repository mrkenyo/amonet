{if isset($notifications) && $notifications}
  <div class="notifications-container" style="padding:12px var(--pad-x)">
    {foreach from=['error','warning','success','info'] item=t}
      {if isset($notifications[$t]) && $notifications[$t]|@count}
        <div class="alert alert-{$t}" style="padding:12px 16px;border-left:3px solid var(--accent);background:var(--bg-soft);font-size:13px;margin-bottom:8px">
          {foreach from=$notifications[$t] item=msg}<div>{$msg}</div>{/foreach}
        </div>
      {/if}
    {/foreach}
  </div>
{/if}
