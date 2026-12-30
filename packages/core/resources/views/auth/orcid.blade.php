{{-- $orcid is what OrcidSignIn::offer() says. --}}
@if ($orcid)
    <x-system.fieldset :legend="__('orcid.fieldset')">
        @if ($orcid['connected'])
            <p>{{ __('orcid.connect.connected') }} <a class="system-link" href="{{ $orcid['connected'] }}">{{ $orcid['connected'] }}</a></p>
        @else
            <p><a class="system-link" href="{{ $orcid['url'] }}" rel="nofollow">{{ __('orcid.connect') }}</a></p>
            <p><a class="system-link" href="{{ Pkp\Core\Routing\Page::here('orcid.about') }}">{{ __('orcid.about.title') }}</a></p>
        @endif
    </x-system.fieldset>

    <hr class="system-divider">
@endif
