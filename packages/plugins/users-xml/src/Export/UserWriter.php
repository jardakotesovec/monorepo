<?php

namespace UsersXml\Export;

use Carbon\CarbonInterface;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Models\UserGroupStage;
use Pkp\Core\Xml\XmlBuilder;

/** Writes one user or one role. The order of the elements is that of the schema. */
final readonly class UserWriter
{
    public function group(XmlBuilder $xml, UserGroup $group): void
    {
        $xml->open('user_group')
            ->leaf('role_id', $group->role_id->value)
            ->leaf('context_id', $group->context_id)
            ->leaf('is_default', $this->bool($group->is_default))
            ->leaf('permit_self_registration', $this->bool($group->permit_self_registration))
            ->leaf('permit_metadata_edit', $this->bool($group->permit_metadata_edit));
        $xml->localized('name', $group->name);
        $xml->localized('abbrev', $group->abbreviation);
        $xml->required('stage_assignments', $group->stages->map(fn (UserGroupStage $stage) => $stage->stage_id->value)->sort()->implode(':'))
            ->leaf('masthead', $this->bool($group->masthead))
            ->close();
    }

    /** @param bool $isConfidential with the encrypted password and what editors noted about the person */
    public function user(XmlBuilder $xml, User $user, Context $context, bool $isConfidential): void
    {
        $xml->open('user');
        $xml->localized('givenname', $user->given_name);
        $xml->localized('familyname', $user->family_name);

        if (! $user->affiliation->isEmpty()) {
            $xml->open('affiliation');
            $xml->localized('name', $user->affiliation);
            $xml->close();
        }

        $xml->leaf('country', $user->country)
            ->leaf('email', $user->email)
            ->leaf('url', $user->url)
            ->leaf('orcid', $user->orcid);
        $xml->localized('biography', $user->biography);
        $xml->leaf('username', $user->username)
            ->leaf('gossip', $isConfidential ? $user->gossip : null);
        $xml->localized('signature', $user->signature);

        // The format wants the element. Every version makes a new password where it is empty but said to be encrypted.
        $xml->open('password', [
            'is_disabled' => $this->bool($user->disabled),
            'must_change' => $this->bool($user->must_change_password),
            'encryption' => $isConfidential ? $this->encryption($user->password) : 'bcrypt',
        ])->required('value', $isConfidential ? $user->password : '')->close();

        $xml->leaf('date_registered', $this->time($user->date_registered))
            ->leaf('date_last_login', $this->time($user->date_last_login))
            ->leaf('date_last_email', $this->time($user->date_last_email))
            ->leaf('date_validated', $this->time($user->date_validated))
            ->leaf('inline_help', $this->bool($user->inline_help))
            ->leaf('auth_string', $isConfidential ? $user->auth_str : null)
            ->leaf('phone', $user->phone)
            ->leaf('mailing_address', $user->mailing_address)
            ->leaf('billing_address', $user->billing_address)
            ->required('locales', implode(':', $user->locales))
            ->leaf('disabled_reason', $user->disabled ? $user->disabled_reason : null);

        foreach ($user->memberships as $membership) {
            $this->role($xml, $membership, $context);
        }

        $xml->leaf('review_interests', implode(', ', $user->interests))->close();
    }

    private function role(XmlBuilder $xml, UserGroupMembership $membership, Context $context): void
    {
        $group = $membership->userGroup;

        $xml->open('user_user_group')
            ->leaf('user_group_ref', $group->name->in($context->primary_locale) ?? $group->name->best())
            ->leaf('date_start', $this->time($membership->date_start))
            ->leaf('date_end', $this->time($membership->date_end))
            ->leaf('masthead', $this->bool($membership->masthead || $group->role_id === Role::Reviewer))
            ->close();
    }

    private function encryption(string $hash): string
    {
        return match (strlen($hash)) {
            32 => 'md5',
            40 => 'sha1',
            default => 'bcrypt',
        };
    }

    private function time(?CarbonInterface $time): ?string
    {
        return $time?->toDateTimeString();
    }

    private function bool(?bool $value): string
    {
        return $value ? 'true' : 'false';
    }
}
