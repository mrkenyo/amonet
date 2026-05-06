{extends file='layouts/layout-full-width.tpl'}
{block name='content'}
<article style="padding:60px var(--pad-x);max-width:760px;margin:0 auto">
  <div class="eyebrow eyebrow-accent" style="margin-bottom:14px">{$cms.meta_title|escape}</div>
  <h1 style="font-family:var(--serif);font-weight:400;font-size:64px;margin:0 0 24px;letter-spacing:-0.01em;line-height:1">{$cms.meta_title}</h1>
  <div style="font-size:15px;line-height:1.8;color:var(--ink-2)">{$cms.content nofilter}</div>
</article>
{/block}
