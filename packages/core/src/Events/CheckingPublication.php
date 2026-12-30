<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\ProblemList;

/**
 * Somebody wants to know whether a version can be published. A plugin can object, or only warn. For plugins only: an application
 * has its own reasons in one method of its controller, `check()`.
 */
final readonly class CheckingPublication
{
    use Dispatchable;

    public function __construct(public Publication $publication, public ProblemList $problems, public ProblemList $warnings) {}
}
