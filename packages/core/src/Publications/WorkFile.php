<?php

namespace Pkp\Core\Publications;

use Pkp\Core\Models\SubmissionFile;

/** A file of a work that readers can download. */
final readonly class WorkFile
{
    public function __construct(
        public SubmissionFile $file,
        public ?string $language,
        /** For people, e.g. "PDF". */
        public string $label,
        /** Of the file itself. */
        public string $address,
        /** Whether everybody can have it, without paying or signing in. */
        public bool $isOpen,
    ) {}
}
