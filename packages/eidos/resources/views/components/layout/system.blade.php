{{--
Signing in, registering, messages: a panel without menus.

<x-layout.system :title="__('user.login')">
    <x-slot:lead>The journal with a link, instead of the line above the title</x-slot>
    <form class="system-form" …>
</x-layout.system>
--}}
@props([
    'title',
    'lead' => null,
    /** For long forms: the errors lead to their fields */
    'withErrorLinks' => false,
])

<x-layout.bare :title="$title" :website="$frame->name">
    <div class="system-header">
        @unless ($lead)
            <p class="system-website">
                <a class="system-link" href="{{ $frame->homeUrl }}">{{ $frame->name }}</a>
            </p>
        @endunless
        <h1 class="system-title">{{ $title }}</h1>
        @if ($lead)
            <div class="system-desc">{{ $lead }}</div>
        @endif
    </div>

    @if (session('error'))
        <p class="system-status" role="alert">{{ session('error') }}</p>
    @endif
    @if (session('status'))
        <p class="system-status" role="status">{{ session('status') }}</p>
    @endif

    <x-form-errors :with-links="$withErrorLinks" />

    {{ $slot }}
</x-layout.bare>
