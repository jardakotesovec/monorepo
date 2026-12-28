<?php

namespace App\Jobs;

use App\Extensions\Contracts\SearchEngine;
use App\Models\Submission;
use App\Search\DocumentBuilder;
use App\Support\CurrentJournal;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Makes the search know an article as it is now, or forget it. Can run as often as one likes. */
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

    public function handle(SearchEngine $engine, DocumentBuilder $builder, CurrentJournal $current): void
    {
        $submission = Submission::query()->with('journal')->find($this->submissionId);
        // Whoever reads all journals again has no current one, but its plugins take part.
        $document = $submission ? $current->run($submission->journal, fn () => $builder->build($submission)) : null;

        $document ? $engine->index($document) : $engine->remove($this->submissionId);
    }
}
