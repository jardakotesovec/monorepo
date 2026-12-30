{{-- The application is in trouble, so this must not need the database, the session or the theme. --}}
<x-layout.bare :$title class="page_message">
    <h1>{{ $title }}</h1>
    <div class="description"><p>{{ $message }}</p></div>
</x-layout.bare>
