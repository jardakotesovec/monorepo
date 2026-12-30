@props([
    /** Of the person, for those who hear the link */
    'name',
    /** The full address, https://orcid.org/… */
    'orcid',
    /** The person confirmed it at ORCID */
    'isVerified' => false,
])

<a href="{{ $orcid }}" target="_blank" rel="noopener" {{ $attributes->class('orcid-link') }} aria-label="{{ __('common.editorialHistory.page.orcidLink', ['name' => $name]) }}@if (! $isVerified) {{ __('orcid.unauthenticated') }}@endif">
    @if ($isVerified)
        <x-icons.orcid />
    @else
        <x-icons.orcid-unauthenticated />
    @endif
</a>
