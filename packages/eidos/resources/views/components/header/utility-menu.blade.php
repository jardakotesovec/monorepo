{{-- The search, and behind the figure: languages and the account. --}}
<nav class="header-utility-menu menu-dropdowns menu-dropdowns-align-end" aria-label="{{ __('plugins.themes.eidos.nav.searchAndUserMenu') }}">
    <ul class="menu-dropdowns-list">
        @if ($frame->searchUrl)
        <li class="menu-dropdowns-item">
            <a class="menu-dropdowns-button" href="{{ $frame->searchUrl }}">
                <x-icons.search />
                {{ __('common.search') }}
            </a>
        </li>
        @endif
        <li class="menu-dropdowns-item">
            <details name="header-desktop" data-closes-outside>
                <summary class="header-utility-menu-icon menu-dropdowns-button" id="skip-to-user-nav-desktop">
                    <span class="sr-only">{{ __('user.myAccount') }}</span>
                    <x-icons.circle-user />
                </summary>
                <div class="menu-dropdowns-content dropdown-content">
                    <x-header.user-options />
                </div>
            </details>
        </li>
    </ul>
</nav>
