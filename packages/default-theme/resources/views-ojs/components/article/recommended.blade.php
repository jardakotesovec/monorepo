{{-- Other articles that may interest the reader, for the slot "work.footer". --}}
@props([
    'title',
    /** @var Illuminate\Pagination\LengthAwarePaginator<int, Pkp\Core\Models\Publication> with App\Queries\Articles::SUMMARY */
    'articles',
])

<section>
    <h2 class="label">{{ $title }}</h2>
    <ul>
        @foreach ($articles as $article)
            <li>
                @if (($authors = $article->authorNames()) !== '')
                    {{ $authors.__('common.commaListSeparator') }}
                @endif
                <a href="{{ $article->url() }}"><x-title :value="$article->fullTitle()" :locale="$article->title->bestLocale()" /></a>@if ($article->issue),
                <a href="{{ $article->issue->url() }}">{{ $article->submission->context->name }}: {{ $article->issue->identification() }}</a>@endif
            </li>
        @endforeach
    </ul>
    <x-pagination :paginator="$articles" />
</section>
