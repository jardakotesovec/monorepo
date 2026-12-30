<section class="article-section">
    <h3 class="article-section-title" id="competing-interests">{{ __('author.competingInterests') }}</h3>
    <dl class="article-section-content publication-facts-interests">
        @foreach ($authors as $author)
            <dt><bdi>{{ $author->name() }}</bdi></dt>
            <dd><x-html :value="$author->competing_interests" /></dd>
        @endforeach
    </dl>
</section>
