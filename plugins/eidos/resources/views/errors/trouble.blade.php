{{-- The application is in trouble, so this must not need the database, the session or the theme. --}}
<x-layout.bare :$title>
    <div class="system-header">
        <h1 class="system-title">{{ $title }}</h1>
    </div>
    <x-system.message>
        <p>{{ $message }}</p>
    </x-system.message>
</x-layout.bare>
