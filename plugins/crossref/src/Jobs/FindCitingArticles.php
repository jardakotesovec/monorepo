<?php

namespace Crossref\Jobs;

use App\Models\Submission;
use Crossref\Account;
use Crossref\CitingArticles;
use Crossref\CrossrefClient;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Asks Crossref what cites an article, and keeps the answer for the readers. */
final class FindCitingArticles implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** Asked again when the next reader comes. */
    public int $tries = 1;

    public int $uniqueFor = 3600;

    public bool $deleteWhenMissingModels = true;

    public function __construct(private readonly Submission $submission) {}

    public function uniqueId(): string
    {
        return (string) $this->submission->id;
    }

    public function handle(): void
    {
        $client = new CrossrefClient(Account::of($this->submission->journal));
        $answers = array_map($client->citedBy(...), CitingArticles::dois($this->submission));

        new CitingArticles($this->submission)->keep(array_filter($answers));
    }
}
