@use('DefaultTheme\RequestedPage')
<header class="pkp_structure_head" id="headerNavigationContainer">
    <x-header.skip-links />
    <div class="pkp_head_wrapper">
        <div class="pkp_site_name_wrapper">
            <button class="pkp_site_nav_toggle" type="button" aria-expanded="false" aria-controls="siteNavMenu">
                <span>{{ __('plugins.themes.default.openMenu') }}</span>
            </button>
            @if (RequestedPage::of(request())->page === 'index')
                <h1 class="pkp_screen_reader">{{ $frame->name }}</h1>
            @endif
            <div class="pkp_site_name">
                @if ($frame->logo)
                    <a href="{{ $frame->homeUrl }}" class="is_img">
                        <img src="{{ $frame->logo['url'] }}" width="{{ $frame->logo['width'] }}" height="{{ $frame->logo['height'] }}" alt="{{ $frame->logo['altText'] ?: $frame->name }}">
                    </a>
                @else
                    <a href="{{ $frame->homeUrl }}" class="is_text">{{ $frame->name }}</a>
                @endif
            </div>
        </div>

        <nav class="pkp_site_nav_menu" id="siteNavMenu" aria-label="{{ __('common.navigation.site') }}">
            <a id="siteNav"></a>
            <div class="pkp_navigation_primary_row">
                <div class="pkp_navigation_primary_wrapper">
                    <x-menu :items="$frame->menu('primary')" id="navigationPrimary" class="pkp_navigation_primary pkp_nav_list" />
                    @if ($frame->searchUrl && $frame->context() && RequestedPage::of(request())->page !== 'search')
                        <div class="pkp_navigation_search_wrapper">
                            <a href="{{ $frame->searchUrl }}" class="pkp_search pkp_search_desktop">
                                <span class="fa fa-search" aria-hidden="true"></span>
                                {{ __('common.search') }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
            <div class="pkp_navigation_user_wrapper" id="navigationUserWrapper">
                <x-menu :items="$frame->menu('user')" id="navigationUser" class="pkp_navigation_user pkp_nav_list" item-class="profile" />
            </div>
        </nav>
    </div>
</header>
