{{--
Signing in, registering, messages.

<x-layout.system :title="__('user.login')" class="page_login">
    <form class="cmp_form" …>
</x-layout.system>
--}}
@use('Pkp\Core\Website\Head')
@props([
    'title',
    /** Below the title */
    'lead' => null,
    /** False if the form does it itself */
    'showsErrors' => true,
    /** The list of errors above a form leads to its fields */
    'withErrorLinks' => false,
])

<x-layout.basic :head="Head::page(e($title))->noIndex()->meta('referrer', 'same-origin')" :$title is-secret {{ $attributes }}>
    @if ($lead)
        <p>{{ $lead }}</p>
    @endif

    @if ($showsErrors)
        <x-form-errors :with-links="$withErrorLinks" />
    @endif

    {{ $slot }}
</x-layout.basic>
