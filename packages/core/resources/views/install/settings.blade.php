{{-- The web server cannot write .env, so somebody has to. --}}
@php($title = __('installer.settings.title'))
<x-layout.bare :$title>
    <div class="system-header">
        <h1 class="system-title">{{ $title }}</h1>
    </div>
    <x-system.message>
        <p>{{ __('installer.settings.message') }}</p>
        <textarea readonly rows="16" cols="60" aria-label=".env">{{ $contents }}</textarea>
        <p><a href="{{ route('install') }}">{{ __('installer.settings.next') }}</a></p>
    </x-system.message>
</x-layout.bare>
