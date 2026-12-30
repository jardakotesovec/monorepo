<?php

namespace Pkp\Core\Dois;

use Pkp\Core\Models\Publication;

/** The version that stands for all versions with the same DOI, and what belongs to it. */
final readonly class VersionDois
{
    /** @param list<DoiEntry> $entries */
    public function __construct(public Publication $publication, public bool $isCurrent, public array $entries) {}
}
