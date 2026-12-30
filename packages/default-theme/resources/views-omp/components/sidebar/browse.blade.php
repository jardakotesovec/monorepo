{{-- The ways through the catalog, see App\Website\Blocks\BrowseBlock. --}}
<div class="pkp_block block_browse">
    <h2 class="title">{{ __('plugins.block.browse') }}</h2>
    <nav class="content" aria-label="{{ __('plugins.block.browse') }}">
        <ul>
            @if ($newReleasesUrl)
                <li><a href="{{ $newReleasesUrl }}">{{ __('navigation.newReleases') }}</a></li>
            @endif
            @if ($categories)
                <li class="has_submenu">
                    {{ __('plugins.block.browse.category') }}
                    <ul>
                        @foreach ($categories as $category)
                            <li @class(["category_$category->id", 'is_sub' => $category->parent_id !== null, 'current' => $category->url() === $currentUrl])><a href="{{ $category->url() }}" @if ($category->url() === $currentUrl) aria-current="page" @endif><x-text :value="$category->title" /></a></li>
                        @endforeach
                    </ul>
                </li>
            @endif
            @if ($series)
                <li class="has_submenu">
                    {{ __('plugins.block.browse.series') }}
                    <ul>
                        @foreach ($series as $one)
                            <li @class(["series_$one->id", 'current' => $one->url === $currentUrl])><a href="{{ $one->url }}" @if ($one->url === $currentUrl) aria-current="page" @endif>{{ $one->title }}</a></li>
                        @endforeach
                    </ul>
                </li>
            @endif
        </ul>
    </nav>
</div>
