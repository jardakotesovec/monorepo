<?php

namespace App\Http\Requests\Auth;

use App\Models\Site;
use App\Rules\CountryCode;
use App\Rules\UnusedEmail;
use App\Rules\Username;
use Illuminate\Validation\Rules\Password;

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
        return $this->passwordMessages();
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
