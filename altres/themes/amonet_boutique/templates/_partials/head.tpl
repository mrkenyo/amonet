{**
 * amonet · boutique — head partial
 * Author: Tomeu Marqueño
 *}
<!doctype html>
<html lang="{$language.iso_code}">
<head>
  <meta charset="utf-8">
  <title>{block name='head_seo_title'}{$page.meta.title|escape:'html':'UTF-8'}{/block}</title>
  {block name='head_seo_metadata'}
    {if isset($page.meta.description) && $page.meta.description}<meta name="description" content="{$page.meta.description|escape:'html':'UTF-8'}">{/if}
    {if isset($page.meta.keywords) && $page.meta.keywords}<meta name="keywords" content="{$page.meta.keywords|escape:'html':'UTF-8'}">{/if}
    {if isset($page.meta.robots)}<meta name="robots" content="{$page.meta.robots}">{/if}
  {/block}
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="theme-color" content="#FAF7F4">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Inter:wght@300;400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

  {block name='stylesheets'}{include file='_partials/stylesheets.tpl' stylesheets=$stylesheets}{/block}
  {block name='javascript_head'}{include file='_partials/javascript.tpl' javascript=$javascript.head}{/block}

  {if isset($page.meta.canonical_url)}<link rel="canonical" href="{$page.meta.canonical_url}">{/if}
</head>
