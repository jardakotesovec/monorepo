{{-- A page that only tells something, and where to go on. --}}
<x-layout.system :$title class="page_message">
    <div class="description">{{ $message }}</div>
    @foreach ($links ?? [] as $link)
        <div class="cmp_back_link"><a href="{{ $link['url'] }}">{{ $link['text'] }}</a></div>
    @endforeach
</x-layout.system>
