{{-- What came of a visit to ORCID. $orcid if the iD was connected, else $error. --}}
<x-layout.system :title="__('orcid.verify.title')">
    <x-system.message>
        @if ($orcid)
            <p><a href="{{ $orcid }}">{{ $orcid }}</a></p>
        @else
            <p role="alert">{{ $error }}</p>
        @endif
        @foreach ($details as $text)
            <p>{{ $text }}</p>
        @endforeach
        @if ($orcid)
            <p>{{ __('orcid.verify.success.redirect', ['contextName' => $journalName]) }}</p>
        @endif
        <x-system.button :href="$back">{{ __('common.continue') }}</x-system.button>
    </x-system.message>
</x-layout.system>
