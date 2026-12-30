<!DOCTYPE html>
<html lang="{{ $language }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="generator" content="{{ Pkp\Core\Application\ApplicationDefinition::current()->name() }} {{ config('pkp.version') }}">
    <title>{{ $title }}</title>
    @if ($favicon)
        <link rel="icon" href="{{ $favicon }}">
    @endif
    @vite('resources/js/editorial/main.js')
</head>
<body dir="{{ $direction }}">
    <div id="app"></div>
    <noscript>{{ __('common.javascriptRequired') }}</noscript>
    <script type="application/json" id="editorial-config">{!! Js::encode($config) !!}</script>
</body>
</html>
