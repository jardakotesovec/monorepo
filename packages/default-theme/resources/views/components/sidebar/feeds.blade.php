<x-sidebar.block class="block_{{ $name }}" :$title>
    <ul>
        @foreach (['atom' => ['atom', 'atom'], 'rss2' => ['rss2', 'rss20_logo'], 'rss' => ['rss1', 'rss10_logo']] as $format => [$version, $picture])
            <li>
                <a href="{{ "$url/$format" }}">
                    <img src="{{ Vite::asset("packages/default-theme/resources/images/$picture.svg", 'build-site') }}" alt="{{ __("plugins.generic.webfeed.$version.altText") }}">
                </a>
            </li>
        @endforeach
    </ul>
</x-sidebar.block>
