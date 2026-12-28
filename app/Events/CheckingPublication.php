<?php

namespace App\Events;

use App\Models\Publication;
use App\Publications\ProblemList;
use Illuminate\Foundation\Events\Dispatchable;

/** Somebody wants to know whether a version can be published. A plugin can object, or only warn. */
final readonly class CheckingPublication
{
    use Dispatchable;

    public function __construct(public Publication $publication, public ProblemList $problems, public ProblemList $warnings) {}
}
