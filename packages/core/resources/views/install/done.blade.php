@php($title = __('installer.done.title', ['software' => __('common.software')]))
<x-layout.bare :$title>
    <div class="system-header">
        <h1 class="system-title">{{ $title }}</h1>
    </div>
    <x-system.message>
        <p>{{ __('installer.done.message') }}</p>
        <p><x-system.button :href="$loginUrl">{{ __('user.login') }}</x-system.button></p>
    </x-system.message>
</x-layout.bare>
