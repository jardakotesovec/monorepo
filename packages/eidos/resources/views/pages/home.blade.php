<x-layout :$head class="page-container page-homepage">
    <h1 class="sr-only">{{ $name }}</h1>
    <x-slot-for name="home.before" />
    @if ($blocks !== [])
        <div class="homepage-blocks">
            @foreach ($blocks as $block)
                <x-shown-block :$block />
            @endforeach
        </div>
    @endif
</x-layout>
