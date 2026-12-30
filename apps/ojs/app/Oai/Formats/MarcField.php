<?php

namespace App\Oai\Formats;

/** A field of a MARC 21 record. */
final readonly class MarcField
{
    /** @param list<array{string, string}> $subfields code and value */
    public function __construct(public string $tag, public string $indicators, public array $subfields) {}
}
