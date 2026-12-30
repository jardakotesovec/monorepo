<x-layout.basic :$head :title="__('common.editorialMasthead')" class="page_masthead">
    @if ($historyUrl === null)
        <x-edit-link to="context#masthead" :name="__('common.editorialMasthead')" />
        <x-html :value="$text" trusted />
    @else
        @foreach ($roles as $role)
            <h2><x-text :value="$role->userGroup->name" /></h2>
            <ul class="user_listing" role="list">
                @foreach ($role->members as $member)
                    <x-masthead-user :user="$member->user" :periods="$member->periods->take(1)" />
                @endforeach
            </ul>
        @endforeach
        <p><x-html :value="__('about.editorialMasthead.linkToEditorialHistory', ['url' => e($historyUrl)])" /></p>
        <hr>
        @if ($reviewers->isNotEmpty())
            <h2>{{ __('common.editorialMasthead.peerReviewers') }}</h2>
            <p>{{ __('common.editorialMasthead.peerReviewers.description', ['year' => $reviewersOf]) }}</p>
            <ul class="user_listing" role="list">
                @foreach ($reviewers as $reviewer)
                    <x-masthead-user :user="$reviewer" />
                @endforeach
            </ul>
        @endif
    @endif
</x-layout.basic>
