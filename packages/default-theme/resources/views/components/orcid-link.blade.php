@props([
    /** Of the person, for those who hear the link */
    'name',
    /** The full address, https://orcid.org/… */
    'orcid',
    /** The person confirmed it at ORCID */
    'isVerified' => true,
])

<span class="orcid"><a href="{{ $orcid }}" target="_blank" rel="noopener" aria-label="{{ __('common.editorialHistory.page.orcidLink', ['name' => $name]) }}@unless ($isVerified) {{ __('orcid.unauthenticated') }}@endunless">@if ($isVerified)<x-icons.orcid />@else<x-icons.orcid-unauthenticated />@endif</a></span>
