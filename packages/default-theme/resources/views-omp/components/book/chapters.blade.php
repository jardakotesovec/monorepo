@props([
    'publication',
    /** By the id of the chapter, see App\Website\BookFiles */
    'files',
])

<div class="item chapters">
    <h2 class="pkp_screen_reader">{{ __('submission.chapters') }}</h2>
    <ul>
        @foreach ($publication->chapters as $chapter)
            <li>
                @if ($chapter->isPage())
                    <a href="{{ $chapter->url() }}">
                @endif
                <div class="title">
                    <x-text :value="$chapter->title" />
                    @if (! $chapter->subtitle->isEmpty())
                        <div class="subtitle"><x-text :value="$chapter->subtitle" /></div>
                    @endif
                </div>
                @if ($chapter->isPage())
                    </a>
                @endif
                @if ($chapter->authors->isNotEmpty())
                    <div class="authors">{{ $chapter->authors->map->name()->implode(__('common.commaListSeparator')) }}</div>
                @endif
                @if ($chapter->doi)
                    <div class="doi">{{ __('doi.readerDisplayName') }} <a href="{{ $chapter->doi->url() }}">{{ $chapter->doi->url() }}</a></div>
                @endif
                @if ($files[$chapter->id] !== [])
                    <div class="files">
                        @foreach (collect($files[$chapter->id])->pluck('links')->flatten(1) as $link)
                            <x-book.file :$link />
                        @endforeach
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
</div>
