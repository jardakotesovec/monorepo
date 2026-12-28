<x-layout :$head class="page-container page-homepage">
    <h1 class="sr-only">{{ $name }}</h1>
    <x-slot-for name="home.before" />
    @if ($blocks !== [])
        <div class="homepage-blocks">
            @foreach ($blocks as $block)
                @include($block->view, $block->data)
            @endforeach
        </div>
    @endif
</x-layout>
