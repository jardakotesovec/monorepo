<?php

namespace Pkp\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Pkp\Core\Actions\Orcid\AskForOrcidAccess;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;
use Pkp\Core\Orcid\OrcidRefused;
use Pkp\Core\Orcid\OrcidReview;
use Pkp\Core\Orcid\OrcidService;
use Pkp\Core\Orcid\OrcidSettings;
use Pkp\Core\Support\CurrentContext;
use RuntimeException;
use Throwable;

/** Adds a review to the ORCID record of the reviewer, or brings it up to date there. */
final class DepositOrcidReview implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $maxExceptions = 3;

    /** @var list<int> */
    public array $backoff = [60, 600, 3600];

    public int $uniqueFor = 3600;

    /** @param bool $isWanted somebody asked for it, so add it again if the person had deleted it */
    public function __construct(public readonly int $reviewId, public readonly bool $isWanted = false) {}

    public function uniqueId(): string
    {
        return $this->reviewId.($this->isWanted ? '-wanted' : '');
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new WithoutOverlapping("orcid-review-$this->reviewId")->releaseAfter(60)->expireAfter(300)];
    }

    public function handle(CurrentContext $current, OrcidService $orcid, AskForOrcidAccess $ask, ActivityLog $log): void
    {
        $review = ReviewAssignment::query()->with(OrcidReview::RELATIONS)->find($this->reviewId);
        $settings = OrcidSettings::forDeposits($review?->submission->context);

        if ($settings === null || $review->date_completed === null || $review->declined || $review->cancelled
            || blank($review->reviewer->orcid) || blank($review->reviewer->orcid_access_token)) {
            return;
        }

        $current->run($settings->context, function () use ($review, $settings, $orcid, $ask, $log) {
            $reviewer = $review->reviewer;

            if (! $reviewer->hasOrcidAccess()) {
                $reviewer->forgetOrcidAccess();

                return;
            }

            if ($missing = OrcidReview::missingSettings($settings->context)) {
                $this->fails($log, $review, __('orcid.deposit.settingsMissing', ['settings' => implode(', ', array_map(__(...), $missing))]));

                return;
            }

            if (! $reviewer->allowsOrcidDeposits($settings)) {
                $ask->handle($review, $settings);

                return;
            }

            $this->takeOverNumbers($orcid, $settings, $reviewer);
            $review->refresh();
            $known = $review->orcid_review_put_code ?: null;

            if ($known === DepositOrcidWork::REMOVED && ! $this->isWanted) {
                return;
            }

            $known = $known === DepositOrcidWork::REMOVED ? null : $known;

            try {
                $number = $orcid->write($settings, $reviewer->orcid, $reviewer->orcid_access_token, 'peer-review', new OrcidReview($review->load(OrcidReview::RELATIONS))->entry(), $known);
            } catch (OrcidRefused $refusal) {
                if ($refusal->isAccessLost) {
                    $reviewer->forgetOrcidAccess();
                }

                if ($refusal->isGone) {
                    $review->update(['orcid_review_put_code' => DepositOrcidWork::REMOVED]);

                    if ($this->isWanted) {
                        self::dispatch($this->reviewId, true);

                        return;
                    }
                }

                $this->fails($log, $review, $refusal->getMessage());

                return;
            }

            $review->update(['orcid_review_put_code' => $number]);

            if ($known === null) {
                $log->record($review->submission, SubmissionLogEvent::OrcidReviewSent, null, $this->about($review));
            }
        });
    }

    public function failed(?Throwable $exception): void
    {
        $review = ReviewAssignment::query()->with('submission')->find($this->reviewId);

        if ($review !== null) {
            $this->fails(app(ActivityLog::class), $review, __('orcid.deposit.unreachable'));
        }
    }

    private function fails(ActivityLog $log, ReviewAssignment $review, string $reason): void
    {
        $log->record($review->submission, SubmissionLogEvent::OrcidReviewFailed, null, [...$this->about($review), 'reason' => $reason]);
    }

    /** Without a name. Whoever may know it finds it with the review. @return array<string, int> */
    private function about(ReviewAssignment $review): array
    {
        return ['submission_id' => $review->submission_id, 'review_assignment_id' => $review->id, 'round' => $review->round];
    }

    /**
     * An account from earlier versions has one number for all reviews of the
     * person. The record itself tells which review has which.
     */
    private function takeOverNumbers(OrcidService $orcid, OrcidSettings $settings, User $reviewer): void
    {
        if (blank($reviewer->orcid_review_put_code)) {
            return;
        }

        $reviews = $orcid->read($settings, $reviewer->orcid_access_token, basename($reviewer->orcid).'/peer-reviews')
            // Better later than twice.
            ?? throw new RuntimeException('The reviews on the ORCID record cannot be read.');

        foreach ($reviews['group'] ?? [] as $group) {
            foreach ($group['peer-review-group'] ?? [] as $entry) {
                $summary = $entry['peer-review-summary'][0] ?? [];

                if (data_get($summary, 'source.source-client-id.path') !== $settings->clientId || ! isset($summary['put-code'])) {
                    continue;
                }

                $roundId = collect(data_get($summary, 'external-ids.external-id', []))->firstWhere('external-id-type', 'source-work-id')['external-id-value'] ?? null;

                ReviewAssignment::query()
                    ->where('reviewer_id', $reviewer->id)
                    ->where('review_round_id', (int) $roundId)
                    ->whereHas('submission', fn ($submissions) => $submissions->where('context_id', $settings->context->id))
                    ->orderBy('review_id')->first()
                    ?->update(['orcid_review_put_code' => (string) $summary['put-code']]);
            }
        }

        $reviewer->update(['orcid_review_put_code' => null]);
    }
}
