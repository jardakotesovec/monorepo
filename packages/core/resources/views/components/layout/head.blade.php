{{--
What a page tells browsers and search engines, for the layouts of all themes. See Pkp\Core\Website\Head and HeadComposer.

    <x-layout.head :$head>@vite('…', 'build-site')</x-layout.head>     with the styles and scripts of the theme
--}}
@use('Pkp\Core\Localization\Languages')
@props([
    'head',
    /** For pages that are not for readers: without "Custom Tags" */
    'isSecret' => false,
])

@php($title = $head->title.($head->namesWebsite && $frame->name !== '' ? __('common.titleSeparator').$frame->name : ''))
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
@if ($head->description !== '')
    <meta name="description" content="{{ $head->description }}">
@endif
<meta name="generator" content="{{ Pkp\Core\Application\ApplicationDefinition::current()->name() }} {{ config('pkp.version') }}">
@if ($head->isIndexed)
    <link rel="canonical" href="{{ $canonical }}">
    @if ($languages !== [])
        @foreach ($languages as $language)
            <link rel="alternate" hreflang="{{ $language->tag }}" href="{{ $language->url }}">
        @endforeach
        <link rel="alternate" hreflang="x-default" href="{{ $anyLanguage }}">
    @endif
    <meta property="og:type" content="{{ $head->type }}">
    <meta property="og:title" content="{{ $head->title }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:site_name" content="{{ $frame->name }}">
    <meta property="og:locale" content="{{ str_replace('-', '_', Languages::toBcp47(app()->getLocale())) }}">
    @if ($head->description !== '')
        <meta property="og:description" content="{{ $head->description }}">
    @endif
    @if ($head->image)
        <meta property="og:image" content="{{ $head->image['url'] }}">
        <meta property="og:image:alt" content="{{ $head->image['alt'] }}">
    @endif
@else
    <meta name="robots" content="noindex">
@endif
@foreach ($head->meta as $meta)
    <meta name="{{ $meta['name'] }}" @if ($meta['lang']) lang="{{ $meta['lang'] }}" @endif content="{{ $meta['content'] }}">
@endforeach
@foreach ($head->links as $attributes)
    <link @foreach ($attributes as $name => $value) {{ $name }}="{{ $value }}" @endforeach>
@endforeach
@if ($frame->favicon)
    <link rel="icon" href="{{ $frame->favicon['url'] }}">
@endif
{{ $slot }}
@foreach ($styles as $style)
    <link rel="stylesheet" href="{{ $style }}">
@endforeach
@foreach ($scripts as $script)
    <script type="module" src="{{ $script }}"></script>
@endforeach
<style>body { {{ $cssVariables }} }</style>
@foreach ($frame->styleSheets as $styleSheet)
    <link rel="stylesheet" href="{{ $styleSheet }}">
@endforeach
@unless ($isSecret)
    <x-html :value="$customHeaders" trusted />
@endunless
