@php($options = $types->mapWithKeys(fn ($type) => [$type->id => "$type->name – {$type->format->label()}, {$type->durationText()}, {$type->price()}"]))
<x-layout.system :title="__($kind === 'individual' ? 'user.subscriptions.purchaseIndividualSubscription' : 'user.subscriptions.purchaseInstitutionalSubscription')">
    <x-system.form :action="route('subscriptions.store', [$context, $kind])">
        <p>{{ __("subscriptions.{$kind}Description") }}</p>

        <x-system.select name="typeId" :label="__('user.subscriptions.form.typeId')" :$options :value="$chosenType" />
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

        <x-system.buttons>
            <x-system.button>{{ __('common.continue') }}</x-system.button>
            <x-system.button :href="route('subscriptions.index', $context)" kind="link">{{ __('user.subscriptions.mySubscriptions') }}</x-system.button>
        </x-system.buttons>
    </x-system.form>
</x-layout.system>
