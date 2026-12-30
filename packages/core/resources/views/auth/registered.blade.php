@use('Pkp\Core\Routing\Page')
<x-layout.system :title="__('user.login.registrationComplete')">
    <x-system.message>
        <p>{{ __('user.login.registrationComplete.instructions') }}</p>
        <ul>
            @if ($submissionsUrl)
                <li><a href="{{ $submissionsUrl }}">{{ __('user.login.registrationComplete.manageSubmissions') }}</a></li>
            @endif
            @if ($context)
                <li><a href="{{ url("$context->path/submission") }}">{{ __('user.login.registrationComplete.newSubmission') }}</a></li>
            @endif
            <li><a href="{{ $profileUrl }}">{{ __('user.editMyProfile') }}</a></li>
            <li><a href="{{ $profileUrl }}#notificationSettings">{{ __('site.manageNotifications') }}</a></li>
        </ul>
        <p><x-html :value="__('navigation.backTo', ['page' => Page::linkToHome()])" /></p>
    </x-system.message>
</x-layout.system>
