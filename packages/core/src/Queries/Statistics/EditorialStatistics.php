<?php

namespace Pkp\Core\Queries\Statistics;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Usage\Period;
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
    /** What most authors wait: so many of all submissions are decided by then. */
    private const float MOST = 0.8;

    /** @var list<stdClass>|null */
    private ?array $submissions = null;

    /** @var array<int, list<array{int, string}>>|null number and date by submission, the first one first */
    private ?array $decisions = null;

    /** @var list<int> the decisions that accept a submission. None if whatever is good enough is published */
    private readonly array $accept;

    /** @var list<int> */
    private readonly array $deskReject;

    /** @var list<int> */
    private readonly array $rejectAfterReview;

    /** @var list<int> */
    private readonly array $decline;

    /** @param list<int> $sectionIds of the current version, all if empty */
    public function __construct(private readonly Context $context, private readonly array $sectionIds = [])
    {
        $like = fn (DecisionType ...$types) => array_column(app(Decisions::class)->like(...$types), 'value');

        $this->accept = $like(DecisionType::Accept, DecisionType::SkipReview, DecisionType::SendToProduction);
        $this->deskReject = $like(DecisionType::InitialDecline);
        $this->rejectAfterReview = $like(DecisionType::Decline);
        $this->decline = [...$this->deskReject, ...$this->rejectAfterReview];
    }

    /**
     * @param  Period|null  $period  null for all time
     * @return array<string, int|float|null> rates are shares of 1. Where nobody accepts there are only the numbers of submissions
     */
    public function overview(?Period $period = null): array
    {
        $counts = [
            'submissionsReceived' => count($this->received($period)),
            'submissionsAccepted' => $this->countDecided($this->accept, $period),
            'submissionsDeclined' => $this->countDecided($this->decline, $period),
            'submissionsDeclinedDeskReject' => $this->countDecided($this->deskReject, $period),
            'submissionsDeclinedPostReview' => $this->countDecided($this->rejectAfterReview, $period),
            'submissionsPublished' => count($this->published($period)),
            'submissionsSkipped' => count($this->skipped($period, $this->isDraft(...))) + count($this->skipped($period, $this->isImported(...))),
            'submissionsInProgress' => count($this->skipped($period, $this->isDraft(...))),
            'submissionsImported' => count($this->skipped($period, $this->isImported(...))),
        ];

        return $this->accept === []
            ? array_diff_key($counts, array_flip(['submissionsAccepted', 'submissionsDeclinedDeskReject', 'submissionsDeclinedPostReview']))
            : [...$counts, ...$this->days($period), ...$this->rates($counts, $period)];
    }

    /** @return array<string, int|null> mean of the whole years, null if there was none yet */
    public function yearlyAverages(): array
    {
        $dates = fn (array $types) => $this->datesOfDecisions($types);

        return [
            'submissionsReceived' => $this->average(array_column($this->received(null), 'date_submitted'), fn (Period $years) => count($this->received($years))),
            'submissionsAccepted' => $this->average($dates($this->accept), fn (Period $years) => $this->countDecided($this->accept, $years)),
            'submissionsDeclined' => $this->average($dates($this->decline), fn (Period $years) => $this->countDecided($this->decline, $years)),
            'submissionsDeclinedDeskReject' => $this->average($dates($this->deskReject), fn (Period $years) => $this->countDecided($this->deskReject, $years)),
            'submissionsDeclinedPostReview' => $this->average($dates($this->rejectAfterReview), fn (Period $years) => $this->countDecided($this->rejectAfterReview, $years)),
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
            WorkflowStage::configurable(),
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

            foreach (['daysToDecision' => null, 'daysToAccept' => $this->accept, 'daysToReject' => $this->decline] as $key => $types) {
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
            $accepted = $this->countDecided($this->accept, null, $period);
            $desk = $this->countDecided($this->deskReject, null, $period);
            $review = $this->countDecided($this->rejectAfterReview, null, $period);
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
     * @param  list<int>  $types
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
     * @param  list<int>  $types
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
     * @param  list<int>  $types  to accept, or to decline
     * @return list<string>
     */
    private function datesDecided(stdClass $submission, array $types): array
    {
        $isDeclined = $submission->status === SubmissionStatus::Declined->value;
        $decisions = $this->decisions()[$submission->submission_id] ?? [];

        if ($isDeclined === ($types === $this->accept)) {
            return [];
        }

        if ($isDeclined) {
            $decisions = array_slice(array_filter($decisions, fn (array $decision) => in_array($decision[0], $this->decline, true)), -1);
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

    /** @return array<int, list<array{int, string}>> */
    private function decisions(): array
    {
        if ($this->decisions === null) {
            $this->decisions = [];

            foreach (DB::table('edit_decisions')
                ->whereIn('submission_id', $this->query()->select('submissions.submission_id'))
                ->orderBy('date_decided')->orderBy('edit_decision_id')
                ->get(['submission_id', 'decision', 'date_decided']) as $decision) {
                $this->decisions[$decision->submission_id][] = [(int) $decision->decision, $decision->date_decided];
            }
        }

        return $this->decisions;
    }

    private function query(): Builder
    {
        return Submission::query()->toBase()
            ->where('submissions.context_id', $this->context->id)
            ->when($this->sectionIds, fn (Builder $query) => $query
                ->whereIn('current_publication_id', Publication::query()->toBase()->whereIn(Section::keyName(), $this->sectionIds)->select('publication_id')));
    }
}
