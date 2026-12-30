<?php

namespace Pkp\Core\Models\Concerns;

use Carbon\CarbonImmutable;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Orcid\OrcidGrant;
use Pkp\Core\Orcid\OrcidSettings;
use Throwable;

/** An account or a contributor with an ORCID iD, and with what the person allowed at ORCID. The tokens are never shown. */
trait HasOrcid
{
    private const array ORCID_ACCESS = ['orcid_access_token', 'orcid_access_scope', 'orcid_refresh_token', 'orcid_access_expires_on'];

    /** The link in an email is for whoever has the address. If it was the wrong one, the link must not work any more. */
    public static function bootHasOrcid(): void
    {
        self::updating(function (self $person) {
            if ($person->isDirty('email') && filled($person->orcid_email_token)) {
                $person->fill(['orcid_email_token' => null, ...$person instanceof Contributor ? ['orcid_verification_requested' => null] : []]);
            }
        });
    }

    /** Another iD of the same website than the one that the person has confirmed before. */
    public function hasOtherOrcid(OrcidGrant $grant): bool
    {
        return $this->hasVerifiedOrcid() && $this->orcid !== $grant->orcid && dirname($this->orcid) === dirname($grant->orcid);
    }

    /** @return list<Field> */
    private static function orcidFields(): array
    {
        return [
            Field::string('orcid')->webAddress()->readOnly()->description('Verified by the person at ORCID.'),
            Field::boolean('is_orcid_verified')->storedAs('orcidIsVerified')->readOnly(),
            Field::string('orcid_access_token')->encrypted()->hidden(),
            Field::string('orcid_access_scope')->hidden(),
            Field::string('orcid_refresh_token')->encrypted()->hidden(),
            Field::string('orcid_access_expires_on')->hidden(),
            Field::string('orcid_access_denied')->hidden(),
            Field::string('orcid_email_token')->encrypted()->hidden()->description('Of the link in the last request by email.'),
        ];
    }

    public function connectOrcid(OrcidGrant $grant): void
    {
        $this->fill([
            'orcid' => $grant->orcid,
            'is_orcid_verified' => true,
            'orcid_access_token' => $grant->accessToken,
            'orcid_access_scope' => $grant->scope,
            'orcid_refresh_token' => $grant->refreshToken,
            'orcid_access_expires_on' => $grant->expiresOn->toDateTimeString(),
            'orcid_access_denied' => null,
            'orcid_email_token' => null,
        ])->save();
    }

    /** Without the iD itself, which is still the one of the person. */
    public function forgetOrcidAccess(): void
    {
        $this->fill(array_fill_keys(self::ORCID_ACCESS, null))->save();
    }

    /** The iD and everything that came with it, also a link that was sent. Does not save. */
    public function clearOrcid(): static
    {
        return $this->fill([
            ...array_fill_keys([...self::ORCID_ACCESS, 'orcid', 'is_orcid_verified', 'orcid_access_denied', 'orcid_email_token'], null),
            ...$this instanceof Contributor ? ['orcid_verification_requested' => null, 'orcid_work_put_code' => null] : ['orcid_review_put_code' => null],
        ]);
    }

    public function denyOrcid(): void
    {
        $this->fill([...array_fill_keys(self::ORCID_ACCESS, null), 'orcid_access_denied' => now()->toDateTimeString(), 'orcid_email_token' => null])->save();
    }

    public function hasVerifiedOrcid(): bool
    {
        return filled($this->orcid) && $this->is_orcid_verified === true;
    }

    /** The person allowed something that is still valid. What it is, is another question. */
    public function hasOrcidAccess(): bool
    {
        if (blank($this->orcid) || blank($this->orcid_access_token)) {
            return false;
        }

        try {
            return CarbonImmutable::parse($this->orcid_access_expires_on ?? 'yesterday')->isFuture();
        } catch (Throwable) {
            return false;
        }
    }

    /** The iD is one of the website that the context works with, and the person allowed to write to the record. */
    public function allowsOrcidDeposits(OrcidSettings $settings): bool
    {
        return $this->hasOrcidAccess()
            && str_starts_with($this->orcid, $settings->website())
            && in_array(OrcidGrant::MEMBER_SCOPE, explode(' ', (string) $this->orcid_access_scope), true);
    }
}
