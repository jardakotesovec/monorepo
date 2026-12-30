<x-layout.system :title="__('user.login.registrationComplete')" class="page_register_complete">
    <p>{{ __('user.login.registrationComplete.instructions') }}</p>
    <ul class="registration_complete_actions">
        @if ($submissionsUrl)
            <li class="view_submissions"><a href="{{ $submissionsUrl }}">{{ __('user.login.registrationComplete.manageSubmissions') }}</a></li>
        @endif
        @if ($context)
            <li class="new_submission"><a href="{{ url("$context->path/submission") }}">{{ __('user.login.registrationComplete.newSubmission') }}</a></li>
        @endif
        <li class="edit_profile"><a href="{{ $profileUrl }}">{{ __('user.editMyProfile') }}</a></li>
        <li class="browse"><a href="{{ url($context->path ?? '/') }}">{{ __('user.login.registrationComplete.continueBrowsing') }}</a></li>
    </ul>
</x-layout.system>
