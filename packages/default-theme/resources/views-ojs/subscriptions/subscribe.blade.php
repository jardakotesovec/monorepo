@php
    $title = __($kind === 'individual' ? 'user.subscriptions.purchaseIndividualSubscription' : 'user.subscriptions.purchaseInstitutionalSubscription');
    $forInstitution = $kind === 'institutional';
@endphp
<x-layout :head="Pkp\Core\Website\Head::page($title)->noIndex()" is-secret>
    <div class="pkp_page_content {{ $forInstitution ? 'pkp_page_purchaseInstitutionalSubscription' : 'pkp_page_purchaseIndividualSubscription' }}">
        <h1 class="{{ $forInstitution ? 'page_title' : 'pkp_screen_reader' }}">{{ $title }}</h1>
        <form class="cmp_form purchase_subscription" id="subscriptionForm" method="post" action="{{ route('subscriptions.store', [$context, $kind]) }}">
            @csrf
            <x-form-errors with-links />
            <x-system.fieldset :legend="__('payment.subscription.purchase')">
                <div class="subscription_type">
                    <label>
                        <x-system.label :text="__('user.subscriptions.form.typeId')" :required="$forInstitution" />
                        <select id="typeId" name="typeId" required>
                            @foreach ($types as $type)
                                <option value="{{ $type->id }}" @selected((int) old('typeId', $chosenType) === $type->id)>{{ $forInstitution ? "$type->name - {$type->durationText()} - {$type->price()}" : "$type->name ({$type->price()})" }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <x-system.input name="membership" box-class="subscription_membership" :label="__('user.subscriptions.form.membership')" :value="$membership" :required="false" maxlength="40" :hint="$forInstitution ? __('user.subscriptions.form.membershipInstructions') : null" />
                @if ($forInstitution)
                    <x-system.input name="institution[name]" box-class="subscription_institution" :label="__('user.subscriptions.form.institutionName')" :required="false" autocomplete="organization" />
                    <x-system.textarea name="institution[mailingAddress]" box-class="subscription_address" :label="__('user.subscriptions.form.institutionMailingAddress')" :required="false" autocomplete="street-address" />
                @endif
            </x-system.fieldset>
            @if ($forInstitution)
                <fieldset>
                    <div class="fields">
                        <x-system.input name="institution[domain]" box-class="subscription_domain" :label="__('user.subscriptions.form.domain')" :required="false" dir="ltr" :hint="__('user.subscriptions.form.domainInstructions')" />
                        <x-system.textarea name="institution[ipRanges]" box-class="subscription_ips" :label="__('user.subscriptions.form.ipRange')" :required="false" dir="ltr" :hint="__('user.subscriptions.form.ipRangeInstructions')" />
                    </div>
                </fieldset>
            @endif
            <div class="buttons">
                <button class="submit" type="submit">{{ $forInstitution ? __('common.continue') : __('common.save') }}</button>
                @if ($forInstitution)
                    <a class="cmp_button_link" href="{{ route('subscriptions.index', $context) }}">{{ __('common.cancel') }}</a>
                @endif
            </div>
        </form>
    </div>
</x-layout>
