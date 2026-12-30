<x-sidebar.block class="block_{{ $name }}" :$title>
    <ul>
        @foreach (['atom' => 'Atom', 'rss2' => 'RSS 2.0', 'rss' => 'RSS 1.0'] as $format => $label)
            <li><a href="{{ "$url/$format" }}">{{ $label }}</a></li>
        @endforeach
    </ul>
</x-sidebar.block>
