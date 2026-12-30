<section class="item competing_interests" id="competing-interests">
    <h2 class="label">{{ __('author.competingInterests') }}</h2>
    @foreach ($authors as $author)
        <section class="sub_item">
            <h3 class="label">{{ $author->name() }}</h3>
            <div class="value"><x-html :value="$author->competing_interests" /></div>
        </section>
    @endforeach
</section>
