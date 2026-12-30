<?php

namespace UsersXml\Import;

use Illuminate\Support\Facades\Validator;
use Pkp\Core\Actions\Accounts\CreateAccount;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Rules\CountryCode;
use Pkp\Core\Rules\Orcid;

/** Finds the accounts of the users in the file, or makes them. */
final readonly class Accounts
{
    public function __construct(private CreateAccount $create) {}

    /** Null if there cannot be one. The reason is reported. */
    public function findOrCreate(Element $element, Session $session): ?Account
    {
        $username = $element->text('username');
        $email = $element->text('email');

        if ($username === null || $email === null) {
            $session->warning('plugins.importexport.users.import.error.incomplete');

            return null;
        }

        $byUsername = User::query()->whereLogin('username', $username)->first();
        $byEmail = User::findByEmail($email);

        // Both belong to one person. If only one is taken, it could be somebody else.
        if ($byUsername?->id !== $byEmail?->id) {
            $session->warning('plugins.importexport.user.error.usernameEmailMismatch', ['username' => $username, 'email' => $email]);

            return null;
        }

        return $byUsername === null ? $this->create($element, $username, $email, $session) : new Account($byUsername);
    }

    private function create(Element $element, string $username, string $email, Session $session): ?Account
    {
        $names = $this->names($element);

        if ($names === null) {
            $session->warning('plugins.importexport.users.import.error.incomplete');

            return null;
        }

        // The old usernames have more kinds of characters than those that can be chosen now.
        foreach (['username' => [$username, ['max:32', 'not_regex:/[\s<>@]/u']], 'email' => [$email, ['email', 'max:255']]] as [$value, $rules]) {
            if (Validator::make(['value' => $value], ['value' => $rules])->fails()) {
                $session->warning('plugins.importexport.users.import.error.invalid', ['value' => $value]);

                return null;
            }
        }

        $secret = $element->child('password');
        $password = Password::of($secret);

        if (! $password->isValid) {
            $session->warning('plugins.importexport.user.error.plainPasswordNotValid', ['username' => $username]);

            return null;
        }

        $isDisabled = $secret?->attribute('is_disabled') === 'true';
        $needsPassword = $password->plain === null && $password->hash === null;
        $isInvited = $needsPassword && ! $isDisabled && $session->actor !== null;

        $user = $this->create->handle(
            [
                'username' => $username,
                'email' => $email,
                'password' => $password->plain,
                ...$names,
                ...$this->details($element, $session),
                'disabled' => $isDisabled,
                'disabled_reason' => $isDisabled ? $element->text('disabled_reason') : null,
                'must_change_password' => ! $needsPassword && $secret->attribute('must_change') === 'true',
            ],
            $session->context,
            groups: [],
            creator: $session->actor,
            notify: $isInvited,
            passwordHash: $password->hash,
        );

        return new Account($user, isNew: true, needsPassword: $needsPassword && ! $isDisabled, isInvited: $isInvited);
    }

    /**
     * A given name is there in the main language of the site, whatever the
     * languages of the file. What belongs together is taken from the same one.
     *
     * @return array<string, array<string, string>>|null
     */
    private function names(Element $element): ?array
    {
        $main = Site::current()->primary_locale;
        $given = $element->localized('givenname', $main);
        $family = $element->localized('familyname', $main);
        // Up to 3.4 the names are in the element itself.
        $affiliation = [...$element->child('affiliation')?->localized('name', $main) ?? [], ...$element->localized('affiliation', $main)];

        if ($given === []) {
            return null;
        }

        if (! isset($given[$main])) {
            $other = array_key_first(array_intersect_key($given, $family, $affiliation) ?: array_intersect_key($given, $family) ?: $given);
            $given[$main] = $given[$other];
            $family = array_filter([$main => $family[$other] ?? null, ...$family], filled(...));
            $affiliation = array_filter([$main => $affiliation[$other] ?? null, ...$affiliation], filled(...));
        }

        $cut = fn (array $texts) => array_map(fn (string $text) => mb_substr($text, 0, 255), $texts);

        return ['given_name' => $cut($given), 'family_name' => $cut($family), 'affiliation' => $cut($affiliation)];
    }

    /** @return array<string, mixed> */
    private function details(Element $element, Session $session): array
    {
        $main = Site::current()->primary_locale;
        // An account is good for all contexts, so managers do not say what lets somebody into it: the sign-in of the
        // institution, and that the address is confirmed, with which invitations are accepted without signing in.
        $isTrusted = $session->run->inConsole || $session->actor?->isSiteAdmin();
        $valid = function (string $name, array $rules) use ($element, $session): ?string {
            $value = $name === 'orcid' ? Orcid::normalize($element->text($name)) : $element->text($name);

            if ($value === null || Validator::make(['value' => $value], ['value' => $rules])->passes()) {
                return $value;
            }

            $session->warning('plugins.importexport.users.import.warning.invalidValue', ['value' => $value]);

            return null;
        };
        $time = function (string $name) use ($element, $session) {
            $value = $element->text($name);
            $time = $value === null ? null : Moment::parse($value);

            if ($value !== null && $time === null) {
                $session->warning('plugins.importexport.users.import.warning.invalidValue', ['value' => $value]);
            }

            return $time;
        };

        return [
            'country' => $valid('country', [new CountryCode]),
            'url' => $valid('url', ['url:http,https', 'max:2047']),
            'phone' => $valid('phone', ['max:32']),
            'mailing_address' => $valid('mailing_address', ['max:255']),
            'billing_address' => $valid('billing_address', ['max:255']),
            // Not confirmed: that was between ORCID and another installation.
            'orcid' => $valid('orcid', [new Orcid]),
            'biography' => $element->localized('biography', $main),
            'signature' => $element->localized('signature', $main),
            'gossip' => $element->text('gossip'),
            'date_registered' => $time('date_registered') ?? now(),
            'date_last_login' => $time('date_last_login'),
            'date_last_email' => $time('date_last_email'),
            'date_validated' => $isTrusted ? $time('date_validated') : null,
            'inline_help' => $element->text('inline_help') === 'true',
            'auth_str' => $isTrusted ? $element->text('auth_string') : null,
            'locales' => array_values(array_intersect($this->languages($element), Site::current()->locales())),
            'interests' => array_values(array_unique(array_filter(array_map(trim(...), explode(',', $element->text('review_interests') ?? ''))))),
        ];
    }

    /** @return list<string> */
    private function languages(Element $element): array
    {
        $renamed = Languages::renamed(Site::current()->locales());

        return array_map(fn (string $code) => $renamed[$code] ?? $code, explode(':', $element->text('locales') ?? ''));
    }
}
