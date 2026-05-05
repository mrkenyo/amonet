{if isset($product) && $product.show_availability && !$product.active}
<div style="background:#fde6eb;color:#c91f43;padding:12px var(--pad-x);font-size:13px">
  {l s='This product is no longer available' d='Shop.Theme.Catalog'}
</div>
{/if}
