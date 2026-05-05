{**
 * Contact form (renders inside contact.tpl)
 * Author: Tomeu Marqueño
 *}
{if $notifications}
  {foreach from=$notifications item=msg}
    <div style="padding:12px 14px;background:var(--accent-soft);color:var(--accent-deep);margin-bottom:14px">{$msg}</div>
  {/foreach}
{/if}

<form action="{$contact.url}" method="post" enctype="multipart/form-data">
  <div class="eyebrow" style="margin-bottom:12px">{l s='Subject' d='Shop.Theme.Customeraccount'}</div>
  <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:28px">
    {foreach from=$contact.contacts item=c}
      <label style="cursor:pointer">
        <input type="radio" name="id_contact" value="{$c.id_contact}" style="display:none" class="js-amn-subject">
        <span class="amn-subject-pill" style="padding:8px 14px;font-size:12px;letter-spacing:0.06em;text-transform:uppercase;border:1px solid var(--line-2);background:#fff;color:var(--ink-2);display:inline-block">{$c.name}</span>
      </label>
    {/foreach}
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px">
    <div class="field"><label>{l s='Email' d='Shop.Theme.Global'}</label><input name="from" type="email" value="{$contact.email|default:''}" required></div>
    <div class="field"><label>{l s='Order' d='Shop.Theme.Customeraccount'}</label><input name="id_order" type="text" placeholder="AMN-2026-XXXXX"></div>
    <div class="field" style="grid-column:1/-1">
      <label>{l s='Message' d='Shop.Theme.Global'}</label>
      <textarea name="message" rows="6" required style="resize:vertical;font-family:var(--sans)"></textarea>
    </div>
    <div class="field" style="grid-column:1/-1">
      <label>{l s='Attach file · optional' d='Shop.Theme.Customeraccount'}</label>
      <input name="fileUpload" type="file">
    </div>
  </div>

  <div style="margin-top:32px;display:flex;justify-content:space-between;align-items:center;gap:16px">
    <div style="font-size:11px;color:var(--ink-3)">🔒 {l s='Your message travels end-to-end encrypted' d='Shop.Theme.Customeraccount'}</div>
    <button class="btn btn-lg" type="submit" name="submitMessage">{l s='Send message' d='Shop.Theme.Actions'} →</button>
  </div>
</form>

<script>
document.querySelectorAll('.js-amn-subject').forEach(function(r){
  r.addEventListener('change', function(){
    document.querySelectorAll('.amn-subject-pill').forEach(function(p){p.style.background='#fff';p.style.color='var(--ink-2)';p.style.borderColor='var(--line-2)';});
    var p = r.parentElement.querySelector('.amn-subject-pill');
    if (p) {p.style.background='var(--ink)';p.style.color='#fff';p.style.borderColor='var(--ink)';}
  });
});
</script>
