<x-system.input
    name="password"
    type="password"
    :label="$label ?? __('user.profile.newPassword')"
    :hint="__('user.register.form.passwordLengthRestriction', ['length' => Pkp\Core\Models\Site::current()->min_password_length])"
    autocomplete="new-password"
/>
<x-system.input name="password_confirmation" type="password" :label="__('user.repeatPassword')" autocomplete="new-password" />
