@use('Pkp\Core\Enums\InvitationType')
@use('Pkp\Core\Routing\Page')
@php($type = $open->invitation->type)
<x-layout.system :title="match ($type) {
    InvitationType::Registration => __('user.login.activate'),
    InvitationType::EmailChange => __('account.changeEmail'),
    default => __('invitation.header'),
}" with-error-links>
    <x-system.form :action="Page::here('invitation.accept.store')">
        <input type="hidden" name="id" value="{{ $open->invitation->id }}">
        <input type="hidden" name="key" value="{{ $key }}">

        @switch ($type)
            @case (InvitationType::UserRoles)
                <p>{{ __('account.invitedToRoles', ['journal' => $context->name]) }}</p>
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
                @if ($open->account->orcid)
                    <p>{{ __('user.orcid') }}: <a class="system-link" href="{{ $open->account->orcid }}">{{ $open->account->orcid }}</a>@unless ($open->account->hasVerifiedOrcid()) {{ __('orcid.unauthenticated') }}@endunless</p>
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
                @if (Pkp\Core\Queries\RegistrationOffer::hasPrivacyStatement($context))
                    <x-system.checkbox name="privacyConsent">
                        <x-html :value="__('user.register.form.privacyConsent', ['privacyUrl' => e(url($context->path.'/about/privacy'))])" />
                    </x-system.checkbox>
                @endif
                <x-system.checkbox name="emailConsent">{{ __('user.register.form.emailConsent') }}</x-system.checkbox>
            </div>
        @endif

        <x-system.buttons>
            <x-system.button>{{ match ($type) {
                InvitationType::UserRoles => __('acceptInvitation.detailsReview.nextButtonLabel'),
                InvitationType::Registration => __('user.login.activate'),
                default => __('account.accept'),
            } }}</x-system.button>
            @unless ($type === InvitationType::Registration)
                <x-system.button :href="Page::here('invitation.decline', ['id' => $open->invitation->id, 'key' => $open->invitation->declineKey()])" kind="link">{{ __('invitation.decline.confirm.title') }}</x-system.button>
            @endunless
        </x-system.buttons>
    </x-system.form>
</x-layout.system>
