<header class="header-mobile">
    <div class="header-mobile-inner">
        <div class="header-mobile-context">
            <x-header.name prefix="header-mobile" />
        </div>
        <details class="header-mobile-menu" id="header-mobile-menu" data-closes-outside>
            <summary class="header-mobile-button">
                <span class="sr-only">{{ __('common.navigation.site') }}</span>
                <span class="header-mobile-button-icon" aria-hidden="true">
                    <span></span>
                    <span></span>
                    <span></span>
                </span>
            </summary>
            <div class="header-mobile-dropdown">
                <div class="header-mobile-dropdown-inner">
                    @if ($frame->searchUrl)
                    <form action="{{ $frame->searchUrl }}" class="header-mobile-search-input" method="get" role="search">
                        <label for="header-mobile-search" class="sr-only">{{ __('common.search') }}</label>
                        <x-icons.search />
                        <input type="search" name="query" id="header-mobile-search" placeholder="{{ __('common.search') }}">
                    </form>
                    @endif
                    <nav class="header-mobile-primary-menu" aria-label="{{ __('plugins.themes.eidos.nav.mainMenuTop') }}">
                        <x-menu :items="$frame->menu('primary')" />
                    </nav>
                    <x-header.user-options />
                </div>
            </div>
        </details>
    </div>
</header>
