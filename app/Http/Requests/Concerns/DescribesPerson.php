<?php

namespace App\Http\Requests\Concerns;

use App\Models\Site;
use App\Models\User;
use App\Rules\CountryCode;
use App\Support\Localized;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** What an account says about its person. Password, email address and username have rules of their own. */
trait DescribesPerson
{
    /** @return array<string, list<mixed>> */
    protected function personRules(): array
    {
        $locales = Site::current()->locales();

        return [
            ...$this->fieldRules(User::class, $locales),
            'phone' => ['nullable', 'string', 'max:32'],
            'mailingAddress' => ['nullable', 'string', 'max:255'],
            'billingAddress' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', new CountryCode],
            'url' => ['nullable', 'url:http,https', 'max:2047'],
            'locales' => ['array', 'list'],
            'locales.*' => ['string', 'distinct', Rule::in($locales)],
        ];
    }

    /** A family name alone would not be shown in its language. */
    protected function requireGivenNames(Validator $validator, ?User $user): void
    {
        $names = fn (string $field, string $attribute) => ($user?->getAttribute($attribute) ?? new Localized)->with((array) $this->input($field, []));
        $given = $names('givenName', 'given_name');

        foreach ($names('familyName', 'family_name')->all() as $locale => $name) {
            if (filled($name) && blank($given->in($locale))) {
                $validator->errors()->add("givenName.$locale", __('user.profile.form.givenNameRequired.locale'));
            }
        }
    }
}
