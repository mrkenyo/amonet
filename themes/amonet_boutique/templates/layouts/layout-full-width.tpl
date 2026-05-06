{**
 * amonet · boutique — full-width layout
 * Author: Tomeu Marqueño
 *}
{include file='_partials/head.tpl'}
<body id="{$page.page_name}" class="{if is_array($page.body_classes)}{foreach from=$page.body_classes key=k item=v}{if $v} {$k|escape:'html':'UTF-8'}{/if}{/foreach}{else}{$page.body_classes|escape:'html':'UTF-8'}{/if} amn-page amn-page--{$page.page_name|escape:'html':'UTF-8'}">

{block name='hook_after_body_opening_tag'}{hook h='displayAfterBodyOpeningTag'}{/block}

{block name='product_activation'}
  {include file='catalog/_partials/product-activation.tpl'}
{/block}

{block name='notifications'}
  {include file='_partials/notifications.tpl'}
{/block}

{block name='header'}
  {if $page.page_name === 'checkout'}
    {include file='_partials/header-checkout.tpl'}
  {else}
    {include file='_partials/header.tpl'}
  {/if}
{/block}

<main id="content-wrapper" role="main">
  {block name='breadcrumb'}{include file='_partials/breadcrumb.tpl'}{/block}
  {block name='content'}<p>Hello world! This is HTML5 Boilerplate.</p>{/block}
</main>

{block name='footer'}
  {if $page.page_name !== 'checkout'}
    {include file='_partials/footer.tpl'}
  {else}
    {hook h='displayBeforeBodyClosingTag'}
    </body></html>
  {/if}
{/block}

{block name='javascript_bottom'}
  {include file='_partials/javascript.tpl' javascript=$javascript.bottom}
{/block}
