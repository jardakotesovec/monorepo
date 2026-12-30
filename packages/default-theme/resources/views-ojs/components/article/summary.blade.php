{{--
An article in a list: table of contents, search, category, home page.

The query needs App\Queries\Articles::SUMMARY and the journal of the submission.
--}}
@inject('files', 'Pkp\Core\Files\PublicFiles')
@props([
    /** @var Pkp\Core\Models\Publication */
    'article',
    /** Level of the title, e.g. "h3" */
    'heading' => 'h2',
    /** @var list<App\Website\GalleyLink> */
    'galleys' => [],
    /** A table of contents can leave them out, e.g. for editorials */
    'showAuthors' => true,
    'showDate' => false,
    /** Name of the journal, below the title */
    'journal' => null,
])
@php($cover = $files->describe($article->submission->context, $article->cover()))

<div class="obj_article_summary">
    @if ($cover)
        <div class="cover"><a href="{{ $article->url() }}" class="file"><img src="{{ $cover['url'] }}" alt="{{ $cover['altText'] ?: Pkp\Core\Support\Html::text($article->fullTitle()) }}"></a></div>
    @endif

    <{{ $heading }} class="title">
        <a id="article-{{ $article->submission_id }}" href="{{ $article->url() }}">
            <x-title :value="$journal === null ? $article->mainTitle() : $article->fullTitle()" :locale="$article->title->bestLocale()" />
            @if (filled($subtitle = $journal ?? $article->subtitle->best()))
                <span class="subtitle"><x-title :value="$subtitle" /></span>
            @endif
        </a>
    </{{ $heading }}>

    @if ($showAuthors || filled($article->pages) || $showDate)
        <div class="meta">
            @if ($showAuthors)
                <div class="authors">{{ $article->authorNames() }}</div>
            @endif
            @if (filled($article->pages))
                <div class="pages">{{ $article->pages }}</div>
            @endif
            @if ($showDate)
                <div class="published"><x-date :value="$article->date_published" short /></div>
            @endif
        </div>
    @endif

    @if ($galleys !== [])
        <ul class="galleys_links">
            @foreach ($galleys as $galley)
                <li><x-galley-link :$galley id="article-{{ $article->submission_id }}-galley-{{ $galley->id }}" aria-labelledby="article-{{ $article->submission_id }}-galley-{{ $galley->id }} article-{{ $article->submission_id }}" /></li>
            @endforeach
        </ul>
    @endif
    <x-slot-for name="work.summary" :publication="$article" />
</div>
