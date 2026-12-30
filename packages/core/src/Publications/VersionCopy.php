<?php

namespace Pkp\Core\Publications;

use Pkp\Core\Models\Publication;

/** What an application needs to know to copy its parts of a version to a new one, see CreateVersion. */
final readonly class VersionCopy
{
    /** @param array<int, int> $contributorIds the contributors of the new version by those they were copied from */
    public function __construct(
        public Publication $source,
        public Publication $version,
        public bool $keepsDois,
        public array $contributorIds,
    ) {}
}
