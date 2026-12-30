{{--
The document around the pages of the system: signing in, messages, errors.

It needs neither the database nor the settings of the theme, so it also works
when the application is in trouble.
--}}
@use('Pkp\Core\Localization\Languages')
@props([
    /** Without the name of the website */
    'title',
    'website' => null,
])
<!DOCTYPE html>
<html lang="{{ Languages::toBcp47(app()->getLocale()) }}" dir="{{ Languages::isRightToLeft(app()->getLocale()) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    {{-- Some of these pages have a key in their address, which is nothing for other sites. --}}
    <meta name="referrer" content="same-origin">
    <meta name="generator" content="{{ Pkp\Core\Application\ApplicationDefinition::current()->name() }} {{ config('pkp.version') }}">
    <title>{{ $title }}{{ filled($website) ? __('common.titleSeparator').$website : '' }}</title>
    @vite('packages/eidos/resources/js/system.js', 'build-site')
</head>
<body class="system">
    <div class="system-bg">
        <main class="system-panel">
            <div class="system-main">
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
