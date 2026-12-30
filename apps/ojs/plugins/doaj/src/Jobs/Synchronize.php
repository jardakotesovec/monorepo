<?php

namespace Doaj\Jobs;

use Doaj\Article;
use Doaj\Articles;
use Doaj\Status;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pkp\Core\Models\Context as Journal;

/** Sends what DOAJ does not know yet or not in its present form, and withdraws what went offline without it. */
final class Synchronize implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** After that somebody has to look at it. */
    private const int MAX_FAILURES = 5;

    public int $uniqueFor = 3600;

    public function __construct(private readonly int $journalId, private readonly bool $registers) {}

    public function uniqueId(): string
    {
        return (string) $this->journalId;
    }

    public function handle(): void
    {
        $journal = Journal::findOrFail($this->journalId);
        $articles = new Articles($journal);

        foreach ($articles->recorded()->with('submission')->lazyById(200, 'publication_id') as $version) {
            WithdrawArticle::dispatchIf($articles->standingFor($version) === null, $journal, $version);
        }

        if (! $this->registers) {
            return;
        }

        $open = $articles->withStatus($articles->all(), [Status::NotDeposited, Status::NeedsSync, Status::Failed])
            ->with('submission')->lazyById(200, 'publication_id');

        foreach ($open as $version) {
            $article = Article::of($version, $journal);

            if ($article->failures() < self::MAX_FAILURES) {
                $article->submitted();
                RegisterArticle::dispatch($journal, $version);
            }
        }
    }
}
