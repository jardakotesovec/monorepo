{{-- One chapter of a book. What it does not have itself, such as the cover and the series, is that of the book. --}}
@use('Pkp\Core\Localization\Dates')
<x-layout :$head>
    <div class="page page_book">
        <div class="obj_monograph_full obj_chapter">
            <x-book.notice :$book :url="$page->currentUrl()" :$workflowUrl />

            <h1 class="title"><x-text :value="$chapter->fullTitle()" /></h1>

            <div class="row">
                <div class="main_entry">
                    <x-book.authors :authors="$chapter->authors" />
                    @if ($page->doi)
                        <x-book.doi :doi="$page->doi" />
                    @endif
                    @if (! $chapter->abstract->isEmpty())
                        <x-book.text :title="__('submission.synopsis')" :value="$chapter->abstract" />
                    @endif
                    <x-book.biographies :authors="$chapter->authors" />
                </div>

                <div class="entry_details">
                    <div class="item cover"><a href="{{ $publication->url() }}"><x-book-cover :$cover :title="$publication->fullTitle()" /></a></div>
                    <x-book.files :$files />
                    <div class="item monograph">
                        <div class="sub_item">
                            <h2 class="label">{{ __('chapter.volume') }}</h2>
                            <div class="value"><a href="{{ $publication->url() }}"><x-title :value="$publication->fullTitle()" :locale="$publication->title->bestLocale()" /></a></div>
                        </div>
                        @if (filled($chapter->pages))
                            <div class="sub_item">
                                <h2 class="label">{{ __('chapter.pages') }}</h2>
                                <div class="value">{{ $chapter->pages }}</div>
                            </div>
                        @endif
                    </div>
                    @if ($page->published())
                        <x-book.dates :date="$page->published()" :first="$page->firstPublished()" :$context :is-update="$page->isUpdate()">
                            @if ($book->versions->count() > 1)
                                @foreach ($book->versions as $version)
                                    @php($name = __('submission.versionIdentity', ['datePublished' => Dates::short($version->date_published, $context), 'version' => $version->versionName()]))
                                    <li>
                                        @if ($page->inVersions->has($version->id))
                                            @if ($version->is($publication)){{ $name }}@else<a href="{{ $page->inVersions[$version->id]->url() }}">{{ $name }}</a>@endif{{ $page->isFirst($version) && ! $loop->last ? __('submission.chapterCreated') : '' }}
                                        @else
                                            {{ $page->wasLeftOutOf($version) ? __('submission.withoutChapter', ['name' => $name]) : $name }}
                                        @endif
                                    </li>
                                @endforeach
                            @endif
                        </x-book.dates>
                    @endif
                    <x-book.shelves :$series :categories="$publication->categories" />
                    <x-book.rights :$publication :license="$chapter->license_url ?: $publication->license_url" />
                    <x-slot-for name="chapter.actions" :chapter="$page" />
                </div>
            </div>
        </div>
    </div>
</x-layout>
