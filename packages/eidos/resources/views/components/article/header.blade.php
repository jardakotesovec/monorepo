@props([
    'publication',
    'title',
    /** Whether the page has more about the authors */
    'details' => false,
])

<header class="article-header">
    <h1 class="article-title"><x-title :value="$title" :locale="$publication->title->bestLocale()" /></h1>
    @if ($publication->contributors->isNotEmpty())
        <h2 class="sr-only">{{ __('article.authors') }}</h2>
        <ul class="article-authors">
            @foreach ($publication->contributors as $contributor)
                <li class="article-author">
                    {{ $contributor->name() }}@if ($contributor->orcid)
                        <x-orcid-link
                            class="article-author-orcid"
                            :name="$contributor->name()"
                            :orcid="$contributor->orcid"
                            :is-verified="$contributor->is_orcid_verified"
                        />
                    @endif{{ $loop->last ? '' : __('common.commaListSeparator') }}
                </li>
            @endforeach
        </ul>
        @if ($details)
            <div class="article-authors-more">
                <x-arrow-link :href="$publication->url().'?section=article#authors'" truncate>{{ __('plugins.themes.eidos.viewAuthorDetails') }}</x-arrow-link>
            </div>
        @endif
    @endif
</header>
