<?php

namespace Pkp\Core\Oai;

use Carbon\CarbonImmutable;

/** Which records are wanted. */
final readonly class OaiFilter
{
    public function __construct(
        public ?CarbonImmutable $from = null,
        /** The first second that is too late. */
        public ?CarbonImmutable $before = null,
        public ?string $set = null,
        public ?OaiIdentifier $identifier = null,
        public ?int $submissionId = null,
    ) {}
}
