{{--
A page without header, menus and footer. It needs neither the database nor the settings of the theme, so it also works
when the application is in trouble.
--}}
@use('Pkp\Core\Localization\Languages')
@props([
    /** Without the name of the website */
    'title',
    'website' => null,
])
<!DOCTYPE html>
<html lang="{{ Languages::toBcp47(app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="same-origin">
    <title>{{ $title }}{{ filled($website) ? __('common.titleSeparator').$website : '' }}</title>
    @vite('packages/default-theme/resources/less/'.config('pkp.app').'.less', 'build-site')
</head>
<body dir="{{ Languages::isRightToLeft(app()->getLocale()) ? 'rtl' : 'ltr' }}">
    <div class="pkp_structure_page">
        <div class="pkp_structure_content">
            <div class="pkp_structure_main" role="main">
                <div {{ $attributes->class('page') }}>{{ $slot }}</div>
            </div>
        </div>
    </div>
</body>
</html>
