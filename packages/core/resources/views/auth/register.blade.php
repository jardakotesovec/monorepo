@use('Pkp\Core\Routing\Page')
<x-layout.system :title="__('user.register')" with-error-links>
    <x-slot:lead><x-html :value="__('site.registerAt', ['at' => Page::linkToHome()])" /></x-slot>
    <x-slot-for name="register.before" />
    <x-system.form :action="Page::here('register.store')">
        <input type="hidden" name="source" value="{{ old('source', $source) }}">

        <p><x-html :value="__('common.requiredField')" /></p>
        @include('auth.orcid')
        @include('auth.account-fields', ['values' => $suggested, 'needsAffiliation' => true])

        @if ($context)
            @if ($groups->isNotEmpty())
                <x-system.fieldset :legend="__('user.reviewerPrompt')">
                    <div class="system-form-checkboxes">
                        @foreach ($groups as $group)
                            <x-system.checkbox name="userGroups[]" :value="$group->id" :checked="in_array($group->id, old('userGroups', []))">
                                {{ $groups->count() === 1 ? __('user.reviewerPrompt.optin') : __('user.reviewerPrompt.userGroup', ['userGroup' => $group->name]) }}
                            </x-system.checkbox>
                        @endforeach
                    </div>
                    <div data-visible-with="userGroups[]">
                        <x-system.input name="interests" :label="__('user.interests')" :required="false" :hint="__('account.interestsHint')" />
                    </div>
                </x-system.fieldset>
                <hr class="system-divider">
            @endif
        @else
            <x-system.fieldset id="userGroups" :legend="__('user.register.contextsPrompt')">
                @foreach ($groups->groupBy('context_id') as $ofJournal)
                    @php($offering = $ofJournal->first()->context)
                    <fieldset class="system-form-checkboxes">
                        <legend class="system-form-checkboxes-legend"><x-text :value="$offering->name" /><span class="sr-only">. {{ __('user.register.otherContextRoles') }}</span></legend>
                        @foreach ($ofJournal as $group)
                            <x-system.checkbox name="userGroups[]" :value="$group->id" :checked="in_array($group->id, old('userGroups', []))">{{ $group->name }}</x-system.checkbox>
                        @endforeach
                        @if (! config('pkp.sitewide_privacy_statement') && ! $offering->privacy_statement->isEmpty())
                            <div data-visible-with="userGroups[]">
                                <x-system.checkbox name="journalPrivacyConsent[{{ $offering->id }}]">
                                    <x-html :value="__('user.register.form.privacyConsentThisContext', ['privacyUrl' => e(url($offering->path.'/about/privacy'))])" />
                                </x-system.checkbox>
                            </div>
                        @endif
                    </fieldset>
                @endforeach
                <div data-visible-with="userGroups[]">
                    <x-system.input name="interests" :label="__('user.register.noContextReviewerInterests')" :required="false" :hint="__('account.interestsHint')" />
                </div>
            </x-system.fieldset>
            <hr class="system-divider">
        @endif

        <fieldset class="system-form-checkboxes">
            <legend class="sr-only">{{ __('user.register.form.privacyConsentLabel') }}</legend>
            @if ($context && $needsConsent)
                <x-system.checkbox name="privacyConsent">
                    <x-html :value="__('user.register.form.privacyConsent', ['privacyUrl' => e(url($context->path.'/about/privacy'))])" />
                </x-system.checkbox>
            @elseif (! $context && ! $site->privacy_statement->isEmpty())
                <x-system.checkbox name="sitePrivacyConsent">
                    <x-html :value="__('user.register.form.privacyConsent', ['privacyUrl' => e(url('index/about/privacy'))])" />
                </x-system.checkbox>
            @endif
            <x-system.checkbox name="emailConsent">{{ __('user.register.form.emailConsent') }}</x-system.checkbox>
        </fieldset>

        @include('auth.captcha', ['form' => 'register'])

        <x-system.buttons>
            <x-system.button>{{ __('user.register') }}</x-system.button>
            <x-system.button :href="Page::here('login', ['source' => $loginSource])" kind="link">{{ __('user.login') }}</x-system.button>
        </x-system.buttons>
    </x-system.form>
    <x-slot-for name="register.after" />
</x-layout.system>
