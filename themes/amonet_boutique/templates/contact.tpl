{**
 * Contact page — editorial hero + channels + form + decorative map
 * Author: Tomeu Marqueño
 *}
{extends file='layouts/layout-full-width.tpl'}

{block name='content'}
<section style="padding:32px var(--pad-x) 60px">
  <div style="display:grid;grid-template-columns:1.2fr 1fr;gap:60px;align-items:end">
    <div>
      <div class="eyebrow eyebrow-accent" style="margin-bottom:14px">{l s='Let’s talk' d='Shop.Theme.Customeraccount'}</div>
      <h1 style="font-family:var(--serif);font-weight:400;font-size:80px;margin:0;letter-spacing:-0.02em;line-height:0.95">
        {l s='We are on the' d='Shop.Theme.Customeraccount'}<br>
        {l s='other side of the' d='Shop.Theme.Customeraccount'} <em style="color:var(--accent);font-style:italic">{l s='line' d='Shop.Theme.Customeraccount'}</em>.
      </h1>
    </div>
    <p style="font-size:15px;line-height:1.8;color:var(--ink-2);margin:0;max-width:460px">
      {l s='Ask us anything about products, materials, discreet shipping or any intimate doubt. We respond in less than 24h, Monday to Saturday, with confidentiality as a non-negotiable principle.' d='Shop.Theme.Customeraccount'}
    </p>
  </div>
</section>

{* Channels grid (amonet_contact_channels would render here, fallback static) *}
{hook h='displayContactSidebar'}

<section style="padding:0 var(--pad-x) 80px;display:grid;grid-template-columns:1.5fr 1fr;gap:60px">
  <div style="background:#fff;border:1px solid var(--line);padding:48px">
    <div class="eyebrow eyebrow-accent" style="margin-bottom:10px">{l s='Form' d='Shop.Theme.Customeraccount'}</div>
    <h2 style="font-family:var(--serif);font-weight:400;font-size:36px;margin:0 0 8px;letter-spacing:-0.01em">{l s='Tell us' d='Shop.Theme.Customeraccount'}</h2>
    <p style="font-size:13px;color:var(--ink-3);margin:0 0 32px">{l s='All messages are treated confidentially. Only our care team reads them.' d='Shop.Theme.Customeraccount'}</p>

    {include file='contact/contact-form.tpl'}
  </div>

  <aside style="display:flex;flex-direction:column;gap:28px">
    <div style="background:var(--ink);color:#fff;padding:32px">
      <div class="eyebrow" style="color:var(--accent);margin-bottom:14px">{l s='Physical boutique' d='Shop.Theme.Customeraccount'}</div>
      <div style="font-family:var(--serif);font-size:28px;line-height:1.1;margin-bottom:18px">
        {hook h='displayContactInfo'}
      </div>
      <a href="#" class="btn btn-block" style="margin-top:24px;background:var(--accent);border-color:var(--accent)">{l s='Book a private appointment' d='Shop.Theme.Customeraccount'}</a>
    </div>

    {hook h='displayFooterAfter'}
  </aside>
</section>

{* Decorative map (amonet_boutique_map could go here) *}
{hook h='displayContactMap'}
{/block}
