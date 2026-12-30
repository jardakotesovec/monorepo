<?php

namespace Pkp\Core\Http\Requests\Auth;

use Illuminate\Validation\Rules\Password;
use Pkp\Core\Models\Site;
use Pkp\Core\Rules\CountryCode;
use Pkp\Core\Rules\UnusedEmail;
use Pkp\Core\Rules\Username;

/** What is asked of somebody who makes an account for themselves. */
trait AccountRules
{
    use PasswordMessages;

    /** @return array<string, list<mixed>> */
    protected function accountRules(bool $withEmail = true): array
    {
        return [
            'givenName' => ['required', 'string', 'max:255'],
            'familyName' => ['nullable', 'string', 'max:255'],
            'affiliation' => ['nullable', 'string', 'max:255'],
            'country' => ['required', new CountryCode],
            ...$withEmail ? ['email' => ['bail', 'required', 'string', 'email', 'max:255', new UnusedEmail]] : [],
            'username' => ['bail', 'required', 'string', new Username],
            'password' => ['bail', 'required', 'string', 'confirmed', Password::default()],
        ];
    }

    /** @return array<string, string> */
    protected function accountMessages(): array
    {
        // They stand together in a list, so that each names its field.
        return [
            ...$this->passwordMessages(),
            'givenName.required' => __('user.profile.form.givenNameRequired'),
            'country.required' => __('user.profile.form.countryRequired'),
            'email.required' => __('user.profile.form.emailRequired'),
            'username.required' => __('user.profile.form.usernameRequired'),
            'password.required' => __('user.profile.form.passwordRequired'),
        ];
    }

    /** @return array<string, mixed> attributes of the user */
    public function account(): array
    {
        // Names are written in the language of the page, and in that of the site, which is asked for everywhere.
        $locales = array_unique([app()->getLocale(), Site::current()->primary_locale]);
        $localized = fn (string $field) => array_fill_keys($locales, $this->validated($field));

        return [
            ...$this->safe(['username', 'password', 'country']),
            ...$this->safe()->has('email') ? ['email' => $this->validated('email')] : [],
            'given_name' => $localized('givenName'),
            'family_name' => $localized('familyName'),
            'affiliation' => $localized('affiliation'),
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'givenName' => __('user.givenName'),
            'familyName' => __('user.familyName'),
            'affiliation' => __('user.affiliation'),
            'country' => __('common.country'),
            'email' => __('user.email'),
            'username' => __('user.username'),
            'password' => __('user.password'),
        ];
    }
}
