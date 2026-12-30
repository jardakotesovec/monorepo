<?php

namespace Pkp\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pkp\Core\Extensions\Contracts\SearchEngine;
use Pkp\Core\Models\Submission;
use Pkp\Core\Search\DocumentBuilder;
use Pkp\Core\Support\CurrentContext;

/** Makes the search know a work as it is now, or forget it. Can run as often as one likes. */
final class UpdateSearchIndex implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 600;

    public int $uniqueFor = 3600;

    public function __construct(private readonly int $submissionId)
    {
        $this->afterCommit();
    }

    public function uniqueId(): string
    {
        return (string) $this->submissionId;
    }

    public function handle(SearchEngine $engine, DocumentBuilder $builder, CurrentContext $current): void
    {
        $submission = Submission::query()->with('context')->find($this->submissionId);
        // Whoever reads all contexts again has no current one, but its plugins take part.
        $document = $submission ? $current->run($submission->context, fn () => $builder->build($submission)) : null;

        $document ? $engine->index($document) : $engine->remove($this->submissionId);
    }
}
