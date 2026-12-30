<?php

namespace Pkp\Core\Usage;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\SubmissionFile;

/** What a reader has opened just now. */
final readonly class Visit
{
    /**
     * @param  int  $type  one of those in UsageTables::daily()
     * @param  array<string, int|null>  $ids  what it is about, by the names in the log: submissionId
     */
    public function __construct(public Context $context, public int $type, public array $ids = [], public ?SubmissionFile $file = null) {}
}
