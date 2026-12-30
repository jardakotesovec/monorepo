<?php

namespace Pkp\Core\Files;

use Pkp\Core\Models\SubmissionFile;

/** A model that shows a single file: a file that is attached to it takes the place of the one before. */
interface OwnsOneFile
{
    public function takeFile(SubmissionFile $file): void;
}
