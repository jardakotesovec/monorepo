<x-layout.basic :$head :title="__('about.submissions')" class="page_submissions">
    <div class="cmp_notification">
        @if ($isOpen)
            <x-html :value="$invitation" />
        @else
            {{ __('author.submit.notAccepting') }}
        @endif
    </div>

    @if (! $context->author_guidelines->isEmpty())
        <div class="author_guidelines" id="authorGuidelines">
            <h2>
                {{ __('about.authorGuidelines') }}
                <x-edit-link to="workflow#submission/instructions" :name="__('about.authorGuidelines')" />
            </h2>
            <x-html :value="$context->author_guidelines" trusted />
        </div>
    @endif

    @if (! $context->submission_checklist->isEmpty())
        <div class="submission_checklist">
            <h2>
                {{ __('about.submissionPreparationChecklist') }}
                <x-edit-link to="workflow#submission/instructions" :name="__('about.submissionPreparationChecklist')" />
            </h2>
            <x-html :value="$context->submission_checklist" trusted />
        </div>
    @endif

    <x-section-policies :$sections :$submitUrl />

    @if (! $context->copyright_notice->isEmpty())
        <div class="copyright_notice">
            <h2>
                {{ __('about.copyrightNotice') }}
                <x-edit-link to="workflow#submission/instructions" :name="__('about.copyrightNotice')" />
            </h2>
            <x-html :value="$context->copyright_notice" trusted />
        </div>
    @endif

    @if (! $privacyStatement->isEmpty())
        <div class="privacy_statement" id="privacyStatement">
            <h2>
                {{ __('about.privacyStatement') }}
                <x-edit-link to="website#setup/privacy" :name="__('about.privacyStatement')" />
            </h2>
            <x-html :value="$privacyStatement" trusted />
        </div>
    @endif
</x-layout.basic>
