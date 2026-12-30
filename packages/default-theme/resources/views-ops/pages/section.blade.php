<x-layout :$head>
    <div class="page page_section page_section_{{ $section->path }}">
        <h1 class="page_title">{{ $title }}</h1>
        <div @class(['about_section', 'has_description' => ! $description->isEmpty()])>
            <div class="description"><x-html :value="$description" /></div>
        </div>

        @if ($preprints->isEmpty())
            <p class="section_empty">{{ __('section.emptySection') }}</p>
        @else
            <ul class="cmp_preprint_list">
                @foreach ($preprints as $preprint)
                    <li><x-preprint-summary :$preprint /></li>
                @endforeach
            </ul>
            <x-pagination :paginator="$preprints" :$url />
        @endif
    </div>
</x-layout>
