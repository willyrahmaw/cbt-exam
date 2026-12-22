@php
    $brandThemeKey = \App\Services\ThemeService::getActiveKey();
    $brandThemeCss = \App\Services\ThemeService::buildCssVariables($brandThemeKey);
@endphp
<style id="cbt-brand-theme" data-brand-theme="{{ $brandThemeKey }}">
    :root,
    :root.dark,
    html,
    body {
        {!! $brandThemeCss !!}
    }
</style>
