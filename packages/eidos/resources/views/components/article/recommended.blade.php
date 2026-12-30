{{-- Other articles that may interest the reader, for the slot "article.footer". --}}
@props([
    'title',
    /** @var Illuminate\Pagination\LengthAwarePaginator<int, Pkp\Core\Models\Publication> with App\Queries\Articles::SUMMARY */
    'articles',
])

<section class="article-recommended">
    <h2 class="article-recommended-title">{{ $title }}</h2>
    <ul class="article-recommended-list">
        @foreach ($articles as $article)
            <li><x-article-summary heading="h3" :$article /></li>
        @endforeach
    </ul>
    <x-pagination :paginator="$articles" />
</section>
