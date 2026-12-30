{{-- What is asked of everybody who makes an account. $values has suggestions by field. --}}
@php($values ??= [])
<x-system.fieldset class="identity" :legend="__('user.profile')">
    <x-system.input name="givenName" :label="__('user.givenName')" :value="$values['givenName'] ?? null" maxlength="255" autocomplete="given-name" />
    <x-system.input name="familyName" :label="__('user.familyName')" :value="$values['familyName'] ?? null" :required="false" maxlength="255" autocomplete="family-name" />
    <x-system.input name="affiliation" :label="__('user.affiliation')" :value="$values['affiliation'] ?? null" :required="$needsAffiliation ?? false" autocomplete="organization" />
    <x-system.select name="country" :label="__('common.country')" :options="$countries" :value="$values['country'] ?? null" autocomplete="country" />
</x-system.fieldset>

<x-system.fieldset class="login" :legend="__('user.login')">
    @unless ($withoutEmail ?? false)
        <x-system.input name="email" type="email" :label="__('user.email')" :value="$values['email'] ?? null" maxlength="90" autocomplete="email" />
    @endunless
    <x-system.input name="username" :label="__('user.username')" maxlength="32" autocomplete="username" />
    @include('auth.new-password', ['label' => __('user.password')])
</x-system.fieldset>
