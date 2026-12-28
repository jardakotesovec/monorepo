{{-- Languages, signing in and out, the menu of the account. --}}
<div class="user-options">
    @if (count($frame->languages) > 1)
        <div class="user-options-languages">
            <h2 class="sr-only">{{ __('common.changeLanguage') }}</h2>
            <x-icons.circle-languages />
            <ul class="user-options-languages-list">
                @foreach ($frame->languages as $language)
                    <li>
                        <a
                            @class(['user-options-language', 'user-options-language-selected' => $language->isCurrent, 'tab-focus'])
                            href="{{ $language->url }}"
                            lang="{{ $language->tag }}"
                            hreflang="{{ $language->tag }}"
                            @if ($language->isCurrent) aria-current="true" @endif
                        >{{ $language->name }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="user-options-user-group">
        <div class="user-options-logged-in-as">
            <x-icons.circle-user />
            @if ($frame->reader)
                <x-header.logged-in-as />
            @else
                <a class="user-options-login" href="{{ $frame->url('login') }}">{{ __('plugins.themes.eidos.loginOrRegister') }}</a>
            @endif
        </div>
        @if ($frame->reader)
            <nav class="user-options-user-menu" aria-label="{{ __('user.myAccount') }}">
                <x-menu :items="$frame->menu('user')" />
            </nav>
        @endif
    </div>
</div>
