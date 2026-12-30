<?php

namespace NativeXml\Export;

use Pkp\Core\Models\Submission;

/** Writes a work as the application has it: an article, a book or a preprint. */
interface WorkWriter
{
    /** @return array<int|string, mixed> all relations that are written, so that every work takes the same number of queries */
    public function relations(): array;

    /** @param Submission $submission with these relations and its context */
    public function write(Writer $writer, Submission $submission): void;
}
