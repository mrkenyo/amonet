{if isset($groups) && $groups}
  {foreach from=$groups item=group}
    <div style="margin-bottom:14px">
      <div class="eyebrow" style="margin-bottom:10px">{$group.name}</div>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        {foreach from=$group.attributes item=attr key=id_attr}
          {if $group.group_type === 'color'}
            <label title="{$attr.name}" style="cursor:pointer">
              <input type="radio" name="group[{$group.id_attribute_group}]" value="{$id_attr}" {if $attr.selected}checked{/if} style="display:none">
              <span style="display:inline-block;width:26px;height:26px;border-radius:50%;background:{$attr.html_color_code|default:'#ccc'};outline:{if $attr.selected}1.5px solid var(--ink){else}none{/if};outline-offset:3px;border:1px solid rgba(0,0,0,0.08)"></span>
            </label>
          {else}
            <label style="padding:10px 18px;border:1px solid {if $attr.selected}var(--ink){else}var(--line-2){/if};background:{if $attr.selected}var(--ink){else}#fff{/if};color:{if $attr.selected}#fff{else}var(--ink){/if};font-size:12px;letter-spacing:0.08em;text-transform:uppercase;cursor:pointer">
              <input type="radio" name="group[{$group.id_attribute_group}]" value="{$id_attr}" {if $attr.selected}checked{/if} style="display:none">{$attr.name}
            </label>
          {/if}
        {/foreach}
      </div>
    </div>
  {/foreach}
{/if}
