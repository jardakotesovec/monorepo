@use('App\Routing\Page')
<x-layout.system :title="__('user.login.registrationComplete')">
    <x-system.message>
        <p>{{ __('user.login.registrationComplete.instructions') }}</p>
        <ul>
            @if ($submissionsUrl)
                <li><a href="{{ $submissionsUrl }}">{{ __('user.login.registrationComplete.manageSubmissions') }}</a></li>
            @endif
            @if ($journal)
                <li><a href="{{ url("$journal->path/submission/wizard") }}">{{ __('user.login.registrationComplete.newSubmission') }}</a></li>
            @endif
            <li><a href="{{ $profileUrl }}">{{ __('user.editMyProfile') }}</a></li>
            <li><a href="{{ $profileUrl }}#notificationSettings">{{ __('plugins.themes.eidos.manageNotifications') }}</a></li>
        </ul>
        <p><x-html :value="__('navigation.backTo', ['page' => Page::linkToHome()])" /></p>
    </x-system.message>
</x-layout.system>
