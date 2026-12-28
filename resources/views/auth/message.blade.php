<x-layout.system :$title>
    <x-system.message>
        <p>{{ $message }}</p>
        @foreach ($links ?? [] as $link)
            <a class="system-button" href="{{ $link['url'] }}">{{ $link['text'] }}</a>
        @endforeach
    </x-system.message>
</x-layout.system>
