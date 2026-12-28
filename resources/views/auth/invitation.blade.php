@use('App\Enums\InvitationType')
@use('App\Routing\Page')
@php($type = $open->invitation->type)
<x-layout.system :title="match ($type) {
    InvitationType::Registration => __('user.login.activate'),
    InvitationType::EmailChange => __('account.changeEmail'),
    default => __('invitation.header'),
}" with-error-links>
    <form class="system-form" method="post" action="{{ Page::here('invitation.accept.store') }}">
        @csrf
        <input type="hidden" name="id" value="{{ $open->invitation->id }}">
        <input type="hidden" name="key" value="{{ $key }}">

        @switch ($type)
            @case (InvitationType::UserRoles)
                <p>{{ __('account.invitedToRoles', ['journal' => $journal->name]) }}</p>
                <ul class="system-list">
                    @foreach ($open->roles() as $role)
                        <li>
                            <x-text :value="$role->userGroup->name" />
                            @if ($role->from?->isFuture())
                                ({{ __('invitation.role.dateStart') }}: {{ $role->from->toDateString() }})
                            @endif
                        </li>
                    @endforeach
                </ul>
                @break

            @case (InvitationType::EmailChange)
                <p>{{ __('account.confirmEmail', ['email' => $open->invitation->address()]) }}</p>
                @break

            @default
                <p>{{ __('user.login.activate.description') }}</p>
        @endswitch

        @if ($type === InvitationType::UserRoles && $open->account)
            <x-system.fieldset :legend="__('grid.user.userDetails')">
                <p>{{ __('user.name') }}: {{ $open->account->name() }}</p>
                <p>{{ __('user.email') }}: {{ $open->account->email }}</p>
                @if ($open->account->hasVerifiedOrcid())
                    <p>{{ __('user.orcid') }}: <a class="system-link" href="{{ $open->account->orcid }}">{{ $open->account->orcid }}</a></p>
                @endif
            </x-system.fieldset>
            <hr class="system-divider">
        @endif

        @include('auth.orcid')

        @if ($open->needsAccount())
            <p>{{ __('acceptInvitation.accountDetails.stepDescription') }}</p>
            <p>{{ __('user.email') }}: {{ $open->invitation->email }}</p>

            @include('auth.account-fields', ['withoutEmail' => true, 'values' => $open->suggestedAccount()])

            <div class="system-form-checkboxes">
                @if (App\Queries\RegistrationOffer::hasPrivacyStatement($journal))
                    <x-system.checkbox name="privacyConsent">
                        <x-html :value="__('user.register.form.privacyConsent', ['privacyUrl' => e(url($journal->path.'/about/privacy'))])" />
                    </x-system.checkbox>
                @endif
                <x-system.checkbox name="emailConsent">{{ __('user.register.form.emailConsent') }}</x-system.checkbox>
            </div>
        @endif

        <div class="system-form-buttons">
            <button class="system-button" type="submit">{{ match ($type) {
                InvitationType::UserRoles => __('acceptInvitation.detailsReview.nextButtonLabel'),
                InvitationType::Registration => __('user.login.activate'),
                default => __('account.accept'),
            } }}</button>
            @unless ($type === InvitationType::Registration)
                <a class="system-button-link" href="{{ Page::here('invitation.decline', ['id' => $open->invitation->id, 'key' => $open->invitation->declineKey()]) }}">{{ __('invitation.decline.confirm.title') }}</a>
            @endunless
        </div>
    </form>
</x-layout.system>
