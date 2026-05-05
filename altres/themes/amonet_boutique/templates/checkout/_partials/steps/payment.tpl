{if isset($step) && $step}
<div>
  <h3 style="font-family:var(--serif);font-weight:400;font-size:22px;margin:0 0 16px">4 · {l s='Payment' d='Shop.Theme.Checkout'}</h3>
  <div style="background:var(--bg-soft);padding:12px;font-size:12px;color:var(--ink-2);margin-bottom:14px;display:flex;gap:10px;align-items:center">
    <span style="color:var(--accent)">🔒</span>
    {l s='The charge appears on your statement as' d='Shop.Theme.Checkout'} <strong style="font-weight:600">"AMN STORE"</strong>.
  </div>
  <div class="checkout-step js-checkout-step">{$step.content nofilter}</div>
</div>
{/if}
