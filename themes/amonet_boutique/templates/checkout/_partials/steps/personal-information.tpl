{if isset($step) && $step}
<div>
  <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:16px">
    <h3 style="font-family:var(--serif);font-weight:400;font-size:22px;margin:0">1 · {l s='Contact' d='Shop.Theme.Checkout'}</h3>
  </div>
  <div class="checkout-step js-checkout-step">{$step.content nofilter}</div>
</div>
{/if}
