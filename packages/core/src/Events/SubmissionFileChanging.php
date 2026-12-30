<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\SubmissionFile;

/** A file is about to be replaced or deleted. For listeners without a queue: the moment to look after what refers to it. */
final readonly class SubmissionFileChanging
{
    use Dispatchable;

    public function __construct(public SubmissionFile $file, public bool $isDeleted) {}
}
