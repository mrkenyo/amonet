{if isset($step) && $step}
<div>
  <h3 style="font-family:var(--serif);font-weight:400;font-size:22px;margin:0 0 16px">2 · {l s='Shipping address' d='Shop.Theme.Checkout'}</h3>
  <div class="checkout-step js-checkout-step">{$step.content nofilter}</div>
</div>
{/if}
