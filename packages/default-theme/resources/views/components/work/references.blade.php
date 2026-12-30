@props([
    'citations',
    /** @var Illuminate\Support\Collection<int, Pkp\Core\Models\DataCitation> the data that the work uses */
    'data',
])

@if ($citations->isNotEmpty())
    <section class="item references">
        <h2 class="label">{{ __('submission.citations') }}</h2>
        <div class="value">
            @foreach ($citations as $citation)
                <p><x-html :value="$citation->withLinks()" /> <x-slot-for name="work.reference" :$citation /></p>
            @endforeach
        </div>
    </section>
@endif
@if ($data->isNotEmpty())
    <section class="item references">
        <h2 class="label">{{ __('submission.dataCitations') }}</h2>
        <div class="value">
            @foreach ($data as $citation)
                <p><x-html :value="$citation->withLinks()" /></p>
            @endforeach
        </div>
    </section>
@endif
