<?php

namespace Crossref\Jobs;

use App\Dois\DoiInventory;
use App\Dois\DoiSettings;
use App\Models\Citation;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use Crossref\Account;
use Crossref\CrossrefClient;
use Crossref\CrossrefUnavailable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Stores the DOIs that Crossref has found for references after a deposit. */
final class MatchReferences implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** Says that a submission waits for them. */
    public const string FIELD = 'awaits_reference_dois';

    private const int MAX_FAILURES = 3;

    /** The next one comes within the hour. */
    public int $tries = 1;

    public int $timeout = 600;

    public int $uniqueFor = 3600;

    public function __construct(private readonly int $journalId) {}

    public static function expect(Submission $submission): void
    {
        $submission->forceFill([self::FIELD => true])->save();
    }

    public function uniqueId(): string
    {
        return (string) $this->journalId;
    }

    public function handle(): void
    {
        $journal = Journal::findOrFail($this->journalId);
        $client = new CrossrefClient(Account::of($journal));
        $inventory = new DoiInventory(new DoiSettings($journal));
        $failures = 0;

        $journal->submissions()->getQuery()->whereField(self::FIELD, true)
            ->with([...DoiInventory::RELATIONS, 'publications.citations'])
            ->lazyById(20, 'submission_id')
            ->each(function (Submission $submission) use ($client, $journal, $inventory, &$failures) {
                try {
                    foreach ($inventory->publishedVersions($submission->setRelation('journal', $journal)) as $version) {
                        $this->complete($version, $client);
                    }
                } catch (CrossrefUnavailable $exception) {
                    report($exception);

                    // The service is down. The rest is asked for in an hour.
                    return ++$failures < self::MAX_FAILURES;
                }

                $submission->forceFill([self::FIELD => false])->save();

                return true;
            });
    }

    /** @throws CrossrefUnavailable */
    private function complete(Publication $version, CrossrefClient $client): void
    {
        $references = $version->citations->filter(fn (Citation $reference) => blank($reference->doi))->keyBy('citation_id');

        if ($references->isEmpty()) {
            return;
        }

        foreach ($client->matchedReferences($version->doi->doi) as $key => $doi) {
            $references->get((int) $key)?->update(['doi' => $doi]);
        }
    }
}
