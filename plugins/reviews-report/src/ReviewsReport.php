<?php

namespace ReviewsReport;

use App\Access\JournalPermission;
use App\Enums\ReviewAssignmentStatus;
use App\Enums\ReviewConsideration;
use App\Extensions\Contracts\Report;
use App\Models\Journal;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\User;
use App\Queries\EditorialSubmissions;
use App\Reports\DateRange;
use App\Reports\ReportRequest;
use App\Review\ReviewExport;
use App\Support\Html;
use Carbon\CarbonInterface;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;

/** A line for every request to a reviewer, in every round, with the review. */
final readonly class ReviewsReport implements Report
{
    public function name(): string
    {
        return 'reviews';
    }

    public function title(): string
    {
        return __('plugins.reports.reviews.displayName');
    }

    public function description(): string
    {
        return __('plugins.reports.reviews.description');
    }

    public function permission(): JournalPermission
    {
        return JournalPermission::ViewStatistics;
    }

    public function options(Journal $journal, User $user): array
    {
        return DateRange::options();
    }

    /** It names the reviewers. So nobody gets the reviews of a submission whose reviews they could not open. */
    public function rows(ReportRequest $request): Generator
    {
        yield array_map(__(...), [
            'workflow.stage', 'plugins.reports.reviews.round', 'plugins.reports.reviews.submissionTitle', 'plugins.reports.reviews.submissionId',
            'plugins.reports.reviews.reviewer', 'user.givenName', 'user.familyName', 'user.orcid', 'common.country', 'user.affiliation', 'user.email', 'user.interests',
            'plugins.reports.reviews.dateAssigned', 'plugins.reports.reviews.dateNotified', 'plugins.reports.reviews.dateConfirmed',
            'plugins.reports.reviews.dateCompleted', 'plugins.reports.reviews.dateAcknowledged', 'plugins.reports.reviews.considered', 'plugins.reports.reviews.dateReminded',
            'reviewer.submission.responseDueDate', 'plugins.reports.reviews.responseOverdue', 'reviewer.submission.reviewDueDate', 'plugins.reports.reviews.reviewOverdue',
            'submissions.declined', 'common.cancelled', 'plugins.reports.reviews.recommendation', 'plugins.reports.reviews.comments',
        ]);

        $asked = fn (Builder|Relation $reviews) => DateRange::limit($reviews instanceof Relation ? $reviews->getQuery() : $reviews, 'date_assigned', $request);
        $editorial = new EditorialSubmissions($request->user, $request->journal);
        $submissions = $editorial->of(null)
            ->whereHas('reviewAssignments', $asked)
            ->with([
                'currentPublication',
                'reviewAssignments' => fn (Relation $reviews) => $asked($reviews)
                    ->with(['reviewer.termRows', 'recommendation', 'comments', 'formResponses', 'reviewForm.elements'])->orderBy('review_id'),
            ]);

        foreach ($editorial->lazily($submissions) as $submission) {
            if (Gate::forUser($request->user)->allows('viewAny', [ReviewAssignment::class, $submission])) {
                yield from $submission->reviewAssignments->map(fn (ReviewAssignment $review) => $this->row($submission, $review));
            }
        }
    }

    /** @return list<mixed> */
    private function row(Submission $submission, ReviewAssignment $review): array
    {
        $reviewer = $review->reviewer;
        $status = $review->status();
        $yes = fn (bool $value) => __($value ? 'common.yes' : 'common.no');

        return [
            $review->stage_id->label(),
            $review->round,
            Html::text($submission->currentPublication?->fullTitle()),
            $submission->id,
            $reviewer?->username,
            $reviewer?->given_name->best(),
            $reviewer?->family_name->best(),
            $reviewer?->orcid,
            $reviewer?->country,
            $reviewer?->affiliation->best(),
            $reviewer?->email,
            implode(', ', $reviewer->interests ?? []),
            $review->date_assigned,
            $review->date_notified,
            $review->date_confirmed,
            $review->date_completed,
            $review->date_acknowledged,
            $this->consideration($review->considered),
            $review->date_reminded,
            $this->endOf($review->date_response_due),
            $status === ReviewAssignmentStatus::ResponseOverdue ? $this->daysSince($review->date_response_due) : null,
            $this->endOf($review->date_due),
            $status === ReviewAssignmentStatus::ReviewOverdue ? $this->daysSince($review->date_due) : null,
            $yes($review->declined),
            $yes($review->cancelled),
            $review->recommendation?->title->best(),
            $review->date_completed === null ? null : new ReviewExport($review, forAuthor: false)->text(),
        ];
    }

    /** A day without a time is over at midnight. */
    private function endOf(?CarbonInterface $day): ?CarbonInterface
    {
        return $day?->isStartOfDay() ? $day->endOfDay() : $day;
    }

    private function daysSince(CarbonInterface $day): int
    {
        return (int) $day->startOfDay()->diffInDays(today());
    }

    private function consideration(?ReviewConsideration $consideration): ?string
    {
        return match ($consideration) {
            ReviewConsideration::New => __('plugins.reports.reviews.considered.new'),
            ReviewConsideration::Considered => __('plugins.reports.reviews.considered.considered'),
            ReviewConsideration::Unconsidered => __('plugins.reports.reviews.considered.unconsidered'),
            ReviewConsideration::Reconsidered => __('plugins.reports.reviews.considered.reconsidered'),
            ReviewConsideration::Viewed, null => null,
        };
    }
}
