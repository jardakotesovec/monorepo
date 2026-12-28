<?php

namespace App\Oai;

use Carbon\CarbonImmutable;

/** Which records a harvester wants. */
final readonly class OaiFilter
{
    public function __construct(
        public ?CarbonImmutable $from = null,
        /** The first second that is too late. */
        public ?CarbonImmutable $before = null,
        public ?string $set = null,
    ) {}
}
