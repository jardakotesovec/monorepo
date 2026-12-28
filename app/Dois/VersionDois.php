<?php

namespace App\Dois;

use App\Models\Publication;

/** The version that stands for all versions with the same DOI, and what belongs to it. */
final readonly class VersionDois
{
    /** @param list<DoiEntry> $entries */
    public function __construct(public Publication $publication, public bool $isCurrent, public array $entries) {}
}
