{{-- What is asked of everybody who makes an account. $values has suggestions by field. --}}
@php($values ??= [])
<x-system.fieldset :legend="__('user.profile')">
    <x-system.input name="givenName" :label="__('user.givenName')" :value="$values['givenName'] ?? null" autocomplete="given-name" />
    <x-system.input name="familyName" :label="__('user.familyName')" :value="$values['familyName'] ?? null" :required="false" autocomplete="family-name" />
    <x-system.input name="affiliation" :label="__('user.affiliation')" :value="$values['affiliation'] ?? null" :required="$needsAffiliation ?? false" autocomplete="organization" />
    <x-system.select name="country" :label="__('common.country')" :options="$countries" :value="$values['country'] ?? null" autocomplete="country" />
</x-system.fieldset>

<hr class="system-divider">

<x-system.fieldset :legend="__('user.login')">
    @unless ($withoutEmail ?? false)
        <x-system.input name="email" type="email" :label="__('user.email')" :value="$values['email'] ?? null" autocomplete="email" />
    @endunless
    <x-system.input name="username" :label="__('user.username')" autocomplete="username" />
    @include('auth.new-password', ['label' => __('user.password')])
</x-system.fieldset>

<hr class="system-divider">
