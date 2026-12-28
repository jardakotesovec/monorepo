<x-layout.basic :$head :title="__('common.editorialMasthead')">
    <div class="html-text">
        @if ($historyUrl === null)
            <x-edit-link to="context#masthead" :name="__('common.editorialMasthead')" />
        @endif
        @if ($text)
            <x-html :value="$text" trusted />
        @endif
        @foreach ($roles as $role)
            <h2><x-text :value="$role->userGroup->name" /></h2>
            <ul class="plain-list">
                @foreach ($role->members as $member)
                    <li><x-masthead-user :user="$member->user" :periods="$member->periods->take(1)" /></li>
                @endforeach
            </ul>
        @endforeach
        @if ($historyUrl)
            <p><x-html :value="__('about.editorialMasthead.linkToEditorialHistory', ['url' => e($historyUrl)])" /></p>
        @endif
        @if ($reviewers->isNotEmpty())
            <h2>{{ __('common.editorialMasthead.peerReviewers') }}</h2>
            <p>{{ __('common.editorialMasthead.peerReviewers.description', ['year' => $reviewersOf]) }}</p>
            <ul class="plain-list">
                @foreach ($reviewers as $reviewer)
                    <li><x-masthead-user :user="$reviewer" /></li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layout.basic>
