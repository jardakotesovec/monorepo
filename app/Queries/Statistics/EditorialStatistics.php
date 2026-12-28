<?php

namespace App\Queries\Statistics;

use App\Enums\DecisionType;
use App\Enums\PublicationStatus;
use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\StageAssignment;
use App\Models\Submission;
use App\Usage\Period;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * What the editors have done. Submissions that were never finished, and those
 * that were already published when they came here, only count as "skipped".
 *
 * What counts is the status of today: a declined submission that was accepted
 * later was never declined. So numbers of the past can change.
 */
final class EditorialStatistics
{
    private const array ACCEPT = [DecisionType::Accept, DecisionType::SkipReview, DecisionType::SendToProduction];

    private const array DECLINE = [DecisionType::InitialDecline, DecisionType::Decline];

    /** What most authors wait: so many of all submissions are decided by then. */
    private const float MOST = 0.8;

    /** @var list<stdClass>|null */
    private ?array $submissions = null;

    /** @var array<int, list<array{DecisionType|null, string}>>|null by submission, the first one first */
    private ?array $decisions = null;

    /** @param list<int> $sectionIds of the current version, all if empty */
    public function __construct(private readonly Journal $journal, private readonly array $sectionIds = []) {}

    /**
     * @param  Period|null  $period  null for all time
     * @return array<string, int|float|null> rates are shares of 1
     */
    public function overview(?Period $period = null): array
    {
        $counts = [
            'submissionsReceived' => count($this->received($period)),
            'submissionsAccepted' => $this->countDecided(self::ACCEPT, $period),
            'submissionsDeclined' => $this->countDecided(self::DECLINE, $period),
            'submissionsDeclinedDeskReject' => $this->countDecided([DecisionType::InitialDecline], $period),
            'submissionsDeclinedPostReview' => $this->countDecided([DecisionType::Decline], $period),
            'submissionsPublished' => count($this->published($period)),
            'submissionsSkipped' => count($this->skipped($period, $this->isDraft(...))) + count($this->skipped($period, $this->isImported(...))),
            'submissionsInProgress' => count($this->skipped($period, $this->isDraft(...))),
            'submissionsImported' => count($this->skipped($period, $this->isImported(...))),
        ];

        return [...$counts, ...$this->days($period), ...$this->rates($counts, $period)];
    }

    /** @return array<string, int|null> mean of the whole years, null if there was none yet */
    public function yearlyAverages(): array
    {
        $dates = fn (array $types) => $this->datesOfDecisions($types);

        return [
            'submissionsReceived' => $this->average(array_column($this->received(null), 'date_submitted'), fn (Period $years) => count($this->received($years))),
            'submissionsAccepted' => $this->average($dates(self::ACCEPT), fn (Period $years) => $this->countDecided(self::ACCEPT, $years)),
            'submissionsDeclined' => $this->average($dates(self::DECLINE), fn (Period $years) => $this->countDecided(self::DECLINE, $years)),
            'submissionsDeclinedDeskReject' => $this->average($dates([DecisionType::InitialDecline]), fn (Period $years) => $this->countDecided([DecisionType::InitialDecline], $years)),
            'submissionsDeclinedPostReview' => $this->average($dates([DecisionType::Decline]), fn (Period $years) => $this->countDecided([DecisionType::Decline], $years)),
            'submissionsPublished' => $this->average(array_column($this->published(null), 'first_published'), fn (Period $years) => count($this->published($years))),
        ];
    }

    /** @return list<array{stage: WorkflowStage, count: int}> submissions that are being worked on */
    public function activeByStage(): array
    {
        $active = array_filter($this->counted(), fn (stdClass $submission) => $submission->status === SubmissionStatus::Queued->value);
        $counts = array_count_values(array_column($active, 'stage_id'));

        return array_map(
            fn (WorkflowStage $stage) => ['stage' => $stage, 'count' => $counts[$stage->value] ?? 0],
            [WorkflowStage::Submission, WorkflowStage::Review, WorkflowStage::Copyediting, WorkflowStage::Production],
        );
    }

    /**
     * How long most authors wait. By the day of the submission.
     *
     * @return array<string, int|null>
     */
    private function days(?Period $period): array
    {
        $days = ['daysToDecision' => [], 'daysToAccept' => [], 'daysToReject' => []];

        foreach ($this->received($period) as $submission) {
            $decisions = $this->decisions()[$submission->submission_id] ?? [];
            $first = fn (?array $types) => array_find($decisions, fn (array $decision) => $types === null || in_array($decision[0], $types, true));

            foreach (['daysToDecision' => null, 'daysToAccept' => self::ACCEPT, 'daysToReject' => self::DECLINE] as $key => $types) {
                if ($submission->date_submitted !== null && ($decision = $first($types)) !== null) {
                    $days[$key][] = (int) (strtotime(substr($decision[1], 0, 10).' UTC') - strtotime(substr($submission->date_submitted, 0, 10).' UTC')) / 86400;
                }
            }
        }

        return array_map(function (array $days) {
            sort($days);

            return $days === [] ? null : (int) $days[(int) ceil(count($days) * self::MOST) - 1];
        }, $days);
    }

    /**
     * Of all time: how many of those received. Of a period: how many of those that
     * were submitted then and are decided by now, otherwise new ones would look bad.
     *
     * @param  array<string, int>  $counts
     * @return array<string, float|null>
     */
    private function rates(array $counts, ?Period $period): array
    {
        if ($period === null) {
            [$accepted, $desk, $review] = [$counts['submissionsAccepted'], $counts['submissionsDeclinedDeskReject'], $counts['submissionsDeclinedPostReview']];
            $total = $counts['submissionsReceived'];
        } else {
            $accepted = $this->countDecided(self::ACCEPT, null, $period);
            $desk = $this->countDecided([DecisionType::InitialDecline], null, $period);
            $review = $this->countDecided([DecisionType::Decline], null, $period);
            $total = $accepted + $desk + $review;
        }

        $share = fn (int $count) => $total === 0 ? null : round($count / $total, 2);

        return [
            'acceptanceRate' => $share($accepted),
            'declineRate' => $share($desk + $review),
            'declinedDeskRate' => $share($desk),
            'declinedReviewRate' => $share($review),
        ];
    }

    /**
     * Whole years after the first one, which was only half a year maybe, and before this one.
     *
     * @param  array<string|null>  $dates
     * @param  callable(Period): int  $count
     */
    private function average(array $dates, callable $count): ?int
    {
        $dates = array_filter($dates);

        if ($dates === []) {
            return null;
        }

        $first = (int) substr(min($dates), 0, 4) + 1;
        $last = min((int) substr(max($dates), 0, 4), now()->year - 1);
        $years = $last - $first + 1;

        return $years < 1 ? null : (int) round($count(new Period(now()->toImmutable()->setDate($first, 1, 1), now()->toImmutable()->setDate($last, 12, 31))) / $years);
    }

    /**
     * @param  list<DecisionType>  $types
     * @param  Period|null  $decided  when that was decided
     * @param  Period|null  $submitted  when it was submitted
     */
    private function countDecided(array $types, ?Period $decided, ?Period $submitted = null): int
    {
        return count(array_filter($this->received($submitted), fn (stdClass $submission) => array_any(
            $this->datesDecided($submission, $types),
            fn (string $date) => $decided === null || $decided->contains($date),
        )));
    }

    /**
     * @param  list<DecisionType>  $types
     * @return list<string>
     */
    private function datesOfDecisions(array $types): array
    {
        return array_merge(...array_map(fn (stdClass $submission) => $this->datesDecided($submission, $types), $this->counted()));
    }

    /**
     * When it was decided what still holds. One that was declined, taken back and declined after
     * the review is not a desk rejection: only the last decision to decline counts.
     *
     * @param  list<DecisionType>  $types  to accept, or to decline
     * @return list<string>
     */
    private function datesDecided(stdClass $submission, array $types): array
    {
        $isDeclined = $submission->status === SubmissionStatus::Declined->value;
        $decisions = $this->decisions()[$submission->submission_id] ?? [];

        if ($isDeclined === ($types === self::ACCEPT)) {
            return [];
        }

        if ($isDeclined) {
            $decisions = array_slice(array_filter($decisions, fn (array $decision) => in_array($decision[0], self::DECLINE, true)), -1);
        }

        return array_column(array_filter($decisions, fn (array $decision) => in_array($decision[0], $types, true)), 1);
    }

    /** @return list<stdClass> */
    private function received(?Period $period): array
    {
        return $period === null ? $this->counted() : array_values(array_filter($this->counted(), fn (stdClass $submission) => $period->contains($submission->date_submitted)));
    }

    /** @return list<stdClass> */
    private function published(?Period $period): array
    {
        return array_values(array_filter($this->counted(), fn (stdClass $submission) => $submission->status === SubmissionStatus::Published->value
            && ($period === null || $period->contains($submission->first_published))));
    }

    /**
     * @param  callable(stdClass): bool  $condition
     * @return list<stdClass>
     */
    private function skipped(?Period $period, callable $condition): array
    {
        return array_values(array_filter($this->submissions(), fn (stdClass $submission) => $condition($submission)
            && ($period === null || $period->contains($submission->date_submitted ?? $submission->date_started))));
    }

    /** @return list<stdClass> */
    private function counted(): array
    {
        return array_values(array_filter($this->submissions(), fn (stdClass $submission) => $submission->submission_progress === '' && ! $this->isImported($submission)));
    }

    private function isDraft(stdClass $submission): bool
    {
        return $submission->submission_progress !== '';
    }

    /** Published before it was submitted. */
    private function isImported(stdClass $submission): bool
    {
        return $submission->first_published !== null && $submission->date_submitted !== null
            && substr($submission->date_submitted, 0, 10) > substr($submission->first_published, 0, 10);
    }

    /** @return list<stdClass> */
    private function submissions(): array
    {
        return $this->submissions ??= $this->query()
            ->select('submissions.submission_id', 'date_submitted', 'submissions.status', 'stage_id', 'submission_progress')
            ->selectSub(Publication::query()->toBase()
                ->whereColumn('publications.submission_id', 'submissions.submission_id')
                ->where('publications.status', PublicationStatus::Published)
                ->selectRaw('min(date_published)'), 'first_published')
            // A draft has no other date that stays: its author was assigned when it was started.
            ->selectSub(StageAssignment::query()->toBase()
                ->whereColumn('stage_assignments.submission_id', 'submissions.submission_id')
                ->selectRaw('min(date_assigned)'), 'date_started')
            ->get()->all();
    }

    /** @return array<int, list<array{DecisionType|null, string}>> */
    private function decisions(): array
    {
        if ($this->decisions === null) {
            $this->decisions = [];

            foreach (DB::table('edit_decisions')
                ->whereIn('submission_id', $this->query()->select('submissions.submission_id'))
                ->orderBy('date_decided')->orderBy('edit_decision_id')
                ->get(['submission_id', 'decision', 'date_decided']) as $decision) {
                $this->decisions[$decision->submission_id][] = [DecisionType::tryFrom($decision->decision), $decision->date_decided];
            }
        }

        return $this->decisions;
    }

    private function query(): Builder
    {
        return Submission::query()->toBase()
            ->where('submissions.context_id', $this->journal->id)
            ->when($this->sectionIds, fn (Builder $query) => $query
                ->whereIn('current_publication_id', Publication::query()->toBase()->whereIn('section_id', $this->sectionIds)->select('publication_id')));
    }
}
