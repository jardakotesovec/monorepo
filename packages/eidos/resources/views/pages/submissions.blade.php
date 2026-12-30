<x-layout.basic :$head :title="__('about.submissions')">
    @if (! $isOpen)
        <x-notice>{{ __('author.submit.notAccepting') }}</x-notice>
    @else
        <x-notice><p><x-html :value="$invitation" /></p></x-notice>

        <div class="html-text page-submissions-text">
            @if (! $context->author_guidelines->isEmpty())
                <h2>{{ __('about.authorGuidelines') }}</h2>
                <x-edit-link to="workflow#submission/instructions" :name="__('about.authorGuidelines')" />
                <x-html :value="$context->author_guidelines" trusted />
            @endif
            @if (! $context->submission_checklist->isEmpty())
                <h2>{{ __('about.submissionPreparationChecklist') }}</h2>
                <x-edit-link to="workflow#submission/instructions" :name="__('about.submissionPreparationChecklist')" />
                <x-html :value="$context->submission_checklist" trusted />
            @endif
            @foreach ($sections->reject(fn ($section) => $section->policy->isEmpty()) as $section)
                <h2><x-text :value="$section->title" /></h2>
                <x-html :value="$section->policy" />
                @if (auth()->check() && ! $section->is_inactive)
                    <p><x-html :value="__('about.onlineSubmissions.submitToSection', ['name' => e($section->title), 'url' => e($submitUrl.'?sectionId='.$section->id)])" /></p>
                @endif
            @endforeach
            @if (! $context->copyright_notice->isEmpty())
                <h2>{{ __('about.copyrightNotice') }}</h2>
                <x-edit-link to="workflow#submission/instructions" :name="__('about.copyrightNotice')" />
                <x-html :value="$context->copyright_notice" trusted />
            @endif
            @if (! $privacyStatement->isEmpty())
                <h2>{{ __('about.privacyStatement') }}</h2>
                <x-edit-link to="website#setup/privacy" :name="__('about.privacyStatement')" />
                <x-html :value="$privacyStatement" trusted />
            @endif
        </div>
    @endif
</x-layout.basic>
