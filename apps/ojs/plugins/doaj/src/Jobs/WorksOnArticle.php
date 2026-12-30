<?php

namespace Doaj\Jobs;

use Closure;
use DateTimeInterface;
use Doaj\Articles;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Support\CurrentContext;

/** What the jobs for one article have in common. */
trait WorksOnArticle
{
    use Queueable;

    /** To wait for another job is not a failure. */
    public int $maxExceptions = 3;

    /** @var list<int> */
    public array $backoff = [60, 600];

    private readonly int $journalId;

    private readonly int $submissionId;

    private readonly int $publicationId;

    public function __construct(Journal $journal, Publication $version)
    {
        $this->journalId = $journal->id;
        $this->submissionId = $version->submission_id;
        $this->publicationId = $version->id;
    }

    public function retryUntil(): DateTimeInterface
    {
        return now()->addDay();
    }

    /**
     * One after the other, or a withdrawal could take away what was just registered.
     *
     * @return list<object>
     */
    public function middleware(): array
    {
        return [new WithoutOverlapping("doaj-$this->submissionId")->shared()->releaseAfter(30)->expireAfter(180)];
    }

    /** @param Closure(Publication, Journal): mixed $work */
    private function withVersion(Closure $work): void
    {
        $version = Publication::query()->with(Articles::RECORD)
            ->whereRelation('submission', 'context_id', $this->journalId)
            ->find($this->publicationId);

        if ($version !== null) {
            $journal = $version->submission->context;
            app(CurrentContext::class)->run($journal, fn () => $work($version, $journal));
        }
    }
}
