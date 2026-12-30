{{-- Of those contributors who have one. --}}
@props(['contributors'])
@php($contributors = $contributors->reject(fn ($contributor) => $contributor->biography->isEmpty()))

@if ($contributors->isNotEmpty())
    <section class="item author_bios">
        <h2 class="label">{{ __($contributors->count() > 1 ? 'submission.authorBiographies' : 'submission.authorBiography') }}</h2>
        <ul class="authors">
            @foreach ($contributors as $contributor)
                <li class="sub_item">
                    @php($affiliations = $contributor->affiliations->map->displayName()->filter())
                    <div class="label">{{ $affiliations->isEmpty() ? $contributor->name() : __('submission.authorWithAffiliation', ['name' => $contributor->name(), 'affiliation' => $affiliations->implode(', ')]) }}</div>
                    <div class="value"><x-html :value="$contributor->biography" /></div>
                </li>
            @endforeach
        </ul>
    </section>
@endif
