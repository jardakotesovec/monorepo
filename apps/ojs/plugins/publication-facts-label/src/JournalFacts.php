<?php

namespace PublicationFacts;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;

/** Numbers about the peer reviewed sections of a journal, since the day from which on it wants to be counted. */
final readonly class JournalFacts
{
    public function __construct(private Journal $journal, private ?CarbonImmutable $since) {}

    /** All that were handed in, whatever became of them. */
    public function submitted(): int
    {
        return $this->submissions()->count();
    }

    public function published(): int
    {
        return $this->publishedOnes()->count();
    }

    /** Of all that were handed in, in percent. */
    public function acceptance(): int
    {
        $submitted = $this->submitted();

        return $submitted === 0 ? 0 : intdiv($this->published() * 100, $submitted);
    }

    /** Average of those that were reviewed. */
    public function reviewers(): float
    {
        $reviews = ReviewAssignment::query()->whereNotNull('date_completed')
            ->whereIn('submission_id', $this->publishedOnes()->select('submissions.submission_id'));

        return round($reviews->count() / max(1, $reviews->clone()->distinct()->count('submission_id')), 2);
    }

    /** Average of those that were reviewed. */
    public function daysToPublication(): ?int
    {
        $days = $this->publishedOnes()
            ->whereHas('reviewAssignments', fn (Builder $reviews) => $reviews->whereNotNull('date_completed'))
            ->join('publications', 'publications.publication_id', 'submissions.current_publication_id')
            ->whereColumn('publications.date_published', '>', 'submissions.date_submitted')
            ->toBase()->select('submissions.date_submitted', 'publications.date_published')->cursor()
            ->map(fn (object $row) => self::days(CarbonImmutable::parse($row->date_submitted), CarbonImmutable::parse($row->date_published)))
            ->average();

        return $days === null ? null : (int) $days;
    }

    public static function days(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return (int) $from->startOfDay()->diffInDays($to->startOfDay());
    }

    public function withCompetingInterests(): int
    {
        return $this->publishedOnes()
            ->whereHas('currentPublication.contributors.settingRows', fn (QueryBuilder $rows) => $rows
                ->where('setting_name', 'competingInterests')->whereNotNull('setting_value')->where('setting_value', '!=', ''))
            ->count();
    }

    public function withFunders(): int
    {
        return $this->publishedOnes()->has('funders')->count();
    }

    /** @return Builder<Submission> */
    private function publishedOnes(): Builder
    {
        return $this->submissions()->where('submissions.status', SubmissionStatus::Published);
    }

    /** @return Builder<Submission> */
    private function submissions(): Builder
    {
        return Submission::query()
            ->where('submissions.context_id', $this->journal->id)
            ->where('submissions.submission_progress', '')
            ->when($this->since, fn (Builder $query, CarbonImmutable $day) => $query->where('submissions.date_submitted', '>=', $day))
            ->whereHas('currentPublication.section', fn (Builder $sections) => $sections->where('meta_reviewed', 1));
    }
}
