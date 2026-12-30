<x-layout.system :$title>
    <x-system.message>
        <p>{{ $message }}</p>
        @foreach ($links ?? [] as $link)
            <x-system.button :href="$link['url']">{{ $link['text'] }}</x-system.button>
        @endforeach
    </x-system.message>
</x-layout.system>
