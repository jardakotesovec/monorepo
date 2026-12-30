<section class="homepage_latest_preprints">
    <h2>{{ __('index.latestPreprints') }}</h2>
    <ul class="cmp_preprint_list preprints">
        @foreach ($preprints as $preprint)
            <li><x-preprint-summary :$preprint heading="h3" /></li>
        @endforeach
    </ul>
</section>
