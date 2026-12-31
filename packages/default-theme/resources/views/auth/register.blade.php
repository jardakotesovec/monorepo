@use('Pkp\Core\Routing\Page')
<x-layout.system :title="__('user.register')" :shows-errors="false" class="page_register">
    <x-slot-for name="register.before" />
    <p><x-html :value="__('common.requiredField')" trusted /></p>
    <form class="cmp_form register" id="register" method="post" action="{{ Page::here('register.store') }}" role="form">
        @csrf
        @if (filled($wanted = old('source', $source)))
            <input type="hidden" name="source" value="{{ $wanted }}">
        @endif
        @include('auth.orcid')
        <x-form-errors with-links />
        @include('auth.account-fields', ['values' => $suggested, 'needsAffiliation' => true, 'withoutHint' => true])

        @if ($context)
            <fieldset class="consent">
                @if ($needsConsent)
                    <legend class="pkp_screen_reader">{{ __('user.register.form.privacyConsentLabel') }}</legend>
                    <div class="fields">
                        <div class="optin optin-privacy">
                            <x-system.checkbox name="privacyConsent"><x-html :value="__('user.register.form.privacyConsent', ['privacyUrl' => e(url($context->path.'/about/privacy'))])" /></x-system.checkbox>
                        </div>
                    </div>
                @endif
                <div class="fields">
                    <div class="optin optin-email">
                        <x-system.checkbox name="emailConsent">{{ __('user.register.form.emailConsent') }}</x-system.checkbox>
                    </div>
                </div>
            </fieldset>

            @if ($groups->isNotEmpty())
                <x-system.fieldset class="reviewer" :legend="__('user.reviewerPrompt')" :hides-legend="$groups->count() === 1">
                    <div id="reviewerOptinGroup" class="optin">
                        @foreach ($groups as $group)
                            <x-system.checkbox name="userGroups[]" :value="$group->id" :checked="in_array($group->id, old('userGroups', []))">
                                {{ $groups->count() === 1 ? __('user.reviewerPrompt.optin') : __('user.reviewerPrompt.userGroup', ['userGroup' => $group->name]) }}
                            </x-system.checkbox>
                        @endforeach
                    </div>
                    <div id="reviewerInterests" class="reviewer_interests">
                        <label>
                            <x-system.label :text="__('user.interests')" />
                            <input type="text" id="interests" name="interests" value="{{ old('interests') }}">
                        </label>
                    </div>
                </x-system.fieldset>
            @endif
        @else
            <x-system.fieldset :legend="__('user.register.contextsPrompt')">
                <div id="contextOptinGroup" class="context_optin">
                    <ul class="contexts">
                        @foreach ($groups->groupBy('context_id') as $offered)
                            @php($offering = $offered->first()->context)
                            <li class="context">
                                <div class="name"><x-text :value="$offering->name" /></div>
                                <fieldset class="roles">
                                    <legend>{{ __('user.register.otherContextRoles') }}</legend>
                                    @foreach ($offered as $group)
                                        <x-system.checkbox name="userGroups[]" :value="$group->id" :checked="in_array($group->id, old('userGroups', []))">{{ $group->name }}</x-system.checkbox>
                                    @endforeach
                                </fieldset>
                                @if (! config('pkp.sitewide_privacy_statement') && ! $offering->privacy_statement->isEmpty())
                                    <div class="context_privacy">
                                        <x-system.checkbox name="journalPrivacyConsent[{{ $offering->id }}]"><x-html :value="__('user.register.form.privacyConsentThisContext', ['privacyUrl' => e(url($offering->path.'/about/privacy'))])" /></x-system.checkbox>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </x-system.fieldset>

            <div class="fields">
                <div class="reviewer_nocontext_interests">
                    <label>
                        <x-system.label :text="__('user.register.noContextReviewerInterests')" />
                        <input type="text" id="interests" name="interests" value="{{ old('interests') }}">
                    </label>
                </div>
            </div>
            @if (! $site->privacy_statement->isEmpty())
                <div class="fields">
                    <div class="optin optin-privacy">
                        <x-system.checkbox name="sitePrivacyConsent"><x-html :value="__('user.register.form.privacyConsent', ['privacyUrl' => e(url('index/about/privacy'))])" /></x-system.checkbox>
                    </div>
                </div>
            @endif
            <div class="fields">
                <div class="optin optin-email">
                    <x-system.checkbox name="emailConsent">{{ __('user.register.form.emailConsent') }}</x-system.checkbox>
                </div>
            </div>
        @endif

        @include('auth.captcha', ['form' => 'register'])

        <div class="buttons">
            <button class="submit" type="submit">{{ __('user.register') }}</button>
            <a href="{{ Page::here('login', ['source' => $loginSource]) }}" class="login">{{ __('user.login') }}</a>
        </div>
    </form>
    <x-slot-for name="register.after" />
</x-layout.system>
