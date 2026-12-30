{{-- Three kinds, see the option "header": default, boxed, line. The image is on the home page only. --}}
@php
    $kind = $theme->option('header');
    $image = $frame->isHome ? $frame->homepageImage : null;
    $place = $image ? $theme->option('homepage_image_position') : 'none';
    $tagline = $theme->text('tagline');
@endphp

<header class="header-desktop header-desktop-{{ $kind }} header-desktop-image-{{ $place }}">
    @if ($place === 'above' && $kind !== 'boxed')
        <x-header.image :$image class="header-desktop-above" />
    @endif

    <div class="header-desktop-inner">
        @if ($place === 'behind')
            <x-header.image :$image class="header-desktop-behind" />
        @endif
        <div class="header-desktop-inner-content">
            @if ($kind === 'boxed')
                <div class="header-desktop-row">
                    <x-header.issn />
                    <x-header.utility-menu />
                </div>
                @if ($place === 'above')
                    <x-header.image :$image class="header-desktop-above" />
                @else
                    <div class="header-desktop-row">
                        <div class="header-desktop-boxed-line"></div>
                    </div>
                @endif
            @endif

            <div class="header-desktop-row">
                <div class="header-desktop-context">
                    <x-header.name prefix="header-desktop" />
                    @if ($frame->logo && $tagline !== '' && $kind !== 'line')
                        <p class="header-desktop-tagline">{{ $tagline }}</p>
                    @endif
                </div>
                @if ($kind !== 'default')
                    <x-header.main-menu />
                @endif
                @if ($kind !== 'boxed')
                    <x-header.utility-menu />
                @endif
            </div>
        </div>
    </div>

    @if ($kind === 'default')
        <div class="header-desktop-row">
            <x-header.main-menu />
            <x-header.issn />
        </div>
    @endif

    @if ($place === 'below')
        <x-header.image :$image class="header-desktop-below" />
    @endif
</header>
