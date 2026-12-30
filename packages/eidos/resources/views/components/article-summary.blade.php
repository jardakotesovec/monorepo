{{--
An article in a list: table of contents, search, category, home page.

The query needs App\Queries\Articles::SUMMARY and the journal of the submission.
--}}
@props([
    /** @var Pkp\Core\Models\Publication */
    'article',
    /** Level of the title, e.g. "h3" */
    'heading',
    /** @var array{url: string, altText: string|null}|null */
    'cover' => null,
    /** @var list<App\Website\GalleyLink> */
    'galleys' => [],
    /** A table of contents can leave them out, e.g. for editorials */
    'showAuthors' => true,
    /** Name of the section or of the journal, above the title */
    'above' => null,
])

<div {{ $attributes->class('article-summary') }}>
    @if ($cover)
        <img class="article-summary-cover" src="{{ $cover['url'] }}" alt="{{ $cover['altText'] }}" loading="lazy">
    @endif
    <div class="article-summary-content">
        @if (filled($above))
            <div class="article-summary-section"><x-text :value="$above" /></div>
        @endif
        <a class="article-summary-link tab-focus" href="{{ $article->url() }}">
            <{{ $heading }} class="article-summary-title"><x-title :value="$article->fullTitle()" :locale="$article->title->bestLocale()" /></{{ $heading }}>
            @if ($showAuthors && ($names = $article->authorNames()) !== '')
                <div class="article-summary-authors">{{ $names }}</div>
            @endif
        </a>
        @if (filled($article->pages))
            <div class="article-summary-pages">{{ __('semicolon', ['label' => __('editor.issues.pages')]) }} <bdi dir="ltr">{{ $article->pages }}</bdi></div>
        @endif
        <x-slot-for name="work.summary" :publication="$article" />
    </div>
    @if ($galleys !== [])
        <div class="article-summary-galley-root">
            <x-download :$galleys :of="$article->fullTitle()" />
        </div>
    @endif
</div>
