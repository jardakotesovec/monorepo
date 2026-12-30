{{-- What the sections of a journal or server ask of authors. A press has nothing of this kind for its series. --}}
@props([
    /** @var iterable<Pkp\Core\Models\Section> */
    'sections',
    'submitUrl',
])

@foreach ($sections as $section)
    @continue($section->policy->isEmpty())
    <div class="section_policy">
        <h2><x-text :value="$section->title" /></h2>
        <x-html :value="$section->policy" />
        @auth
            @unless ($section->is_inactive)
                <p><x-html :value="__('about.onlineSubmissions.submitToSection', ['name' => e($section->title), 'url' => e($submitUrl.'?sectionId='.$section->id)])" /></p>
            @endunless
        @endauth
    </div>
@endforeach
