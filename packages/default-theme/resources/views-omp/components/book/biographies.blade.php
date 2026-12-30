{{-- Of those authors who have one. --}}
@props(['authors'])
@php($authors = $authors->reject(fn ($author) => $author->biography->isEmpty()))

@if ($authors->isNotEmpty())
    <div class="item author_bios">
        <h2 class="label">{{ __($authors->count() > 1 ? 'submission.authorBiographies' : 'submission.authorBiography') }}</h2>
        @foreach ($authors as $author)
            @php($affiliations = $author->affiliations->map->displayName()->filter())
            <div class="sub_item">
                <div class="label">{{ $affiliations->isEmpty() ? $author->name() : __('submission.authorWithAffiliation', ['name' => $author->name(), 'affiliation' => $affiliations->implode(', ')]) }}</div>
                <div class="value"><x-html :value="$author->biography" /></div>
            </div>
        @endforeach
    </div>
@endif
