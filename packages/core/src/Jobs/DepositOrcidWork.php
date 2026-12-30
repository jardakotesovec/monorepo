<?php

namespace Pkp\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Pkp\Core\Actions\Orcid\AskForOrcidAccess;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Orcid\OrcidRefused;
use Pkp\Core\Orcid\OrcidService;
use Pkp\Core\Orcid\OrcidSettings;
use Pkp\Core\Orcid\OrcidWork;
use Pkp\Core\Publications\WorkFacts;
use Pkp\Core\Support\CurrentContext;
use Throwable;

/**
 * Adds a published work to the ORCID record of one of its authors, or
 * brings it up to date there. All versions are the same work.
 */
final class DepositOrcidWork implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    /** In place of the number: the person deleted the work from the record, and it is not added again by itself. */
    public const string REMOVED = 'removed';

    public int $tries = 5;

    public int $maxExceptions = 3;

    /** @var list<int> */
    public array $backoff = [60, 600, 3600];

    /** Whoever changes a work that is online changes it several times in a row. */
    public int $uniqueFor = 3600;

    /** @param bool $isWanted somebody asked for it, so add it again if the person had deleted it */
    public function __construct(public readonly int $contributorId, public readonly bool $isWanted = false) {}

    public function uniqueId(): string
    {
        return $this->contributorId.($this->isWanted ? '-wanted' : '');
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new WithoutOverlapping("orcid-work-$this->contributorId")->releaseAfter(60)->expireAfter(300)];
    }

    public function handle(CurrentContext $current, OrcidService $orcid, AskForOrcidAccess $ask, ActivityLog $log, WorkFacts $facts, PublicIdentifiers $identifiers): void
    {
        $contributor = Contributor::query()->with('publication.submission.context')->find($this->contributorId);
        $publication = $contributor?->publication;
        $settings = OrcidSettings::forDeposits($publication?->submission->context);

        if ($settings === null || ! self::isDue($contributor)) {
            return;
        }

        $current->run($settings->context, function () use ($contributor, $publication, $settings, $orcid, $ask, $log, $facts, $identifiers) {
            if (! $contributor->hasOrcidAccess()) {
                // The time is over for which it was granted.
                $contributor->forgetOrcidAccess();

                return;
            }

            if (! $contributor->allowsOrcidDeposits($settings)) {
                $ask->handle($contributor, $settings);

                return;
            }

            $known = $this->numberOf($contributor);

            if ($known === self::REMOVED && ! $this->isWanted) {
                return;
            }

            $known = $known === self::REMOVED ? null : $known;
            $entry = new OrcidWork($publication->load(OrcidWork::relations($facts)), $facts, $identifiers)->entry();
            $record = fn (SubmissionLogEvent $event, ?string $reason = null) => $log->record($publication->submission, $event, null, [
                'submission_id' => $publication->submission_id, 'contributor_name' => $contributor->name(), 'reason' => $reason,
            ]);

            try {
                $number = $orcid->write($settings, $contributor->orcid, $contributor->orcid_access_token, 'work', $entry, $known);
            } catch (OrcidRefused $refusal) {
                if ($refusal->isAccessLost) {
                    $contributor->forgetOrcidAccess();
                }

                if ($refusal->isGone) {
                    $contributor->update(['orcid_work_put_code' => self::REMOVED]);

                    if ($this->isWanted) {
                        self::dispatch($this->contributorId, true);

                        return;
                    }
                }

                $record(SubmissionLogEvent::OrcidWorkFailed, $refusal->getMessage());

                return;
            }

            $contributor->update(['orcid_work_put_code' => $number]);

            if ($known === null) {
                $record(SubmissionLogEvent::OrcidWorkSent);
            }
        });
    }

    public function failed(?Throwable $exception): void
    {
        $contributor = Contributor::query()->with('publication.submission')->find($this->contributorId);

        if ($contributor !== null) {
            app(ActivityLog::class)->record($contributor->publication->submission, SubmissionLogEvent::OrcidWorkFailed, null, [
                'submission_id' => $contributor->publication->submission_id, 'contributor_name' => $contributor->name(), 'reason' => __('orcid.deposit.unreachable'),
            ]);
        }
    }

    /** An earlier version does not take the place of the one that readers see. */
    private static function isDue(?Contributor $contributor): bool
    {
        return $contributor !== null
            && $contributor->contributor_type === ContributorType::Person
            && filled($contributor->orcid) && filled($contributor->orcid_access_token)
            && $contributor->publication->isPublished()
            && $contributor->publication->submission->current_publication_id === $contributor->publication_id;
    }

    /** Also if another version was sent, after this one was made from it or before. */
    private function numberOf(Contributor $contributor): ?string
    {
        return $contributor->orcid_work_put_code ?: Contributor::query()
            ->whereHas('publication', fn ($versions) => $versions->where('submission_id', $contributor->publication->submission_id))
            ->whereField('orcid', $contributor->orcid)
            ->get()
            ->pluck('orcid_work_put_code')->filter()->last();
    }
}
