<x-layout.system :title="__($kind === 'individual' ? 'user.subscriptions.purchaseIndividualSubscription' : 'user.subscriptions.purchaseInstitutionalSubscription')">
    <form class="system-form" method="post" action="{{ route('subscriptions.store', [$journal, $kind]) }}">
        @csrf
        <p>{{ __("subscriptions.{$kind}Description") }}</p>

        <x-system.select name="typeId" :label="__('user.subscriptions.form.typeId')" :options="$types" :value="$chosenType" />
        @if ($needsMembership)
            <x-system.input name="membership" :label="__('user.subscriptions.form.membership')" :value="$membership" :required="false" maxlength="40" :hint="__('user.subscriptions.form.membershipInstructions')" />
        @endif

        @if ($kind === 'institutional')
            <x-system.input name="institution[name]" :label="__('user.subscriptions.form.institutionName')" autocomplete="organization" />
            <x-system.textarea name="institution[mailingAddress]" :label="__('user.subscriptions.form.institutionMailingAddress')" :required="false" autocomplete="street-address" />
            @if ($needsNetwork)
                <x-system.input name="institution[domain]" :label="__('user.subscriptions.form.domain')" :required="false" dir="ltr" :hint="__('user.subscriptions.form.domainInstructions')" />
                <x-system.textarea name="institution[ipRanges]" :label="__('user.subscriptions.form.ipRange')" :required="false" dir="ltr" :hint="__('user.subscriptions.form.ipRangeInstructions').' '.__('user.subscriptions.form.ipRange.lines')" />
            @endif
        @endif

        <div class="system-form-buttons">
            <button class="system-button" type="submit">{{ __('common.continue') }}</button>
            <a class="system-button-link" href="{{ route('subscriptions.index', $journal) }}">{{ __('user.subscriptions.mySubscriptions') }}</a>
        </div>
    </form>
</x-layout.system>
