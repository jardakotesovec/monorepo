<?php

namespace Crossref\Jobs;

use Crossref\Account;
use Crossref\CrossrefClient;
use Crossref\CrossrefUnavailable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pkp\Core\Dois\DoiInventory;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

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

    public function __construct(private readonly int $contextId) {}

    public static function expect(Submission $submission): void
    {
        $submission->forceFill([self::FIELD => true])->save();
    }

    public function uniqueId(): string
    {
        return (string) $this->contextId;
    }

    public function handle(): void
    {
        $context = Context::findOrFail($this->contextId);
        $client = new CrossrefClient(Account::of($context));
        $inventory = new DoiInventory(new DoiSettings($context));
        $failures = 0;

        $context->submissions()->getQuery()->whereField(self::FIELD, true)
            ->with([...DoiInventory::relations(), 'publications.citations'])
            ->lazyById(20, 'submission_id')
            ->each(function (Submission $submission) use ($client, $context, $inventory, &$failures) {
                try {
                    foreach ($inventory->publishedVersions($submission->setRelation('context', $context)) as $version) {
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
