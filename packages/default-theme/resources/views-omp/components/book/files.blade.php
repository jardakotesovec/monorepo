{{-- What readers can open of a book or a chapter, by format: a button for the only file of a format, a list for several. --}}
@props([
    /** @var list<array{format: App\Models\PublicationFormat, links: list<array{label: string, url: string}>}> of App\Website\BookFiles */
    'files',
])

@if ($files !== [])
    <div class="item files">
        <h2 class="pkp_screen_reader">{{ __('submission.downloads') }}</h2>
        @foreach ($files as ['format' => $format, 'links' => $links])
            @if ($format->isRemote())
                <div class="pub_format_{{ $format->id }} pub_format_remote">
                    <a href="{{ $links[0]['url'] }}" target="_blank" rel="noopener" class="remote_resource">
                        {{ $links[0]['label'] }}
                    </a>
                </div>
            @elseif (count($links) === 1)
                <div class="pub_format_{{ $format->id }} pub_format_single"><x-book.file :link="$links[0]" /></div>
            @else
                <div class="pub_format_{{ $format->id }}">
                    <span class="label">{{ $format->name }}</span>
                    <span class="value">
                        <ul>
                            @foreach ($links as $link)
                                <li>
                                    <span class="name">{{ $link['label'] }}</span>
                                    <span class="link"><x-book.file :$link /></span>
                                </li>
                            @endforeach
                        </ul>
                    </span>
                </div>
            @endif
        @endforeach
    </div>
@endif
