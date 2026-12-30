<?php

namespace Pkp\Core\Orcid;

use Carbon\CarbonImmutable;
use SensitiveParameter;

/** ORCID confirmed who somebody is, and what they allow the context to do. */
final readonly class OrcidGrant
{
    /** Allows to add works and reviews to the record. */
    public const string MEMBER_SCOPE = '/activities/update';

    public function __construct(
        /** As a URL. */
        public string $orcid,
        #[SensitiveParameter] public string $accessToken,
        #[SensitiveParameter] public ?string $refreshToken,
        public string $scope,
        public CarbonImmutable $expiresOn,
    ) {}
}
