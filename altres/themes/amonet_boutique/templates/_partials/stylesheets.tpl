{foreach from=$stylesheets.external item=stylesheet}
  <link rel="{$stylesheet.media}" href="{$stylesheet.uri}" type="text/css" media="{$stylesheet.media}">
{/foreach}
{foreach from=$stylesheets.inline item=stylesheet}
  <style media="{$stylesheet.media}">{$stylesheet.content nofilter}</style>
{/foreach}
