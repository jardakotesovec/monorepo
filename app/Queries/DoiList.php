<?php

namespace App\Queries;

use App\Dois\CitableReviews;
use App\Dois\DoiInventory;
use App\Dois\DoiSettings;
use App\Enums\DoiFilter;
use App\Enums\DoiStatus;
use App\Enums\DoiType;
use App\Enums\PublicationStatus;
use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Models\Issue;
use App\Models\Submission;
use App\Models\User;
use App\Search\SubmissionFinder;
use App\Support\SearchPhrase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** Submissions and issues that have DOIs or can get them. */
final readonly class DoiList
{
    /** @param list<int> $issueIds only what is in one of these issues; all if empty */
    public function __construct(
        private DoiSettings $settings,
        private ?DoiFilter $filter = null,
        private array $issueIds = [],
        private ?string $search = null,
    ) {}

    /** @return LengthAwarePaginator<int, Submission> */
    public function submissions(User $user, int $perPage): LengthAwarePaginator
    {
        $query = ($this->filter === DoiFilter::NotAccepted ? $this->notAccepted() : $this->withDoiTypes())
            ->when($this->issueIds, fn (Builder $query) => $query->whereHas('publications', fn (Builder $publications) => $publications->whereIn('issue_id', $this->issueIds)))
            ->when($this->filter !== null && $this->filter !== DoiFilter::NotAccepted, fn (Builder $query) => $this->filter($query));

        return new SubmissionFinder()->matching($query, $this->settings->journal, $user, $this->search)
            ->with([...DoiInventory::RELATIONS, 'currentPublication.contributors'])
            ->orderByDesc('submission_id')
            ->paginate($perPage);
    }

    /** @return LengthAwarePaginator<int, Issue> */
    public function issues(int $perPage): LengthAwarePaginator
    {
        $pattern = SearchPhrase::containing(trim((string) $this->search));
        $status = $this->filter?->status();

        return Issue::query()
            ->where('journal_id', $this->settings->journal->id)
            ->when($this->filter === DoiFilter::NotAccepted, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->when(! $this->settings->has(DoiType::Issue), fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->when($this->issueIds, fn (Builder $query) => $query->whereKey($this->issueIds))
            ->when($this->filter === DoiFilter::NeedsDoi, fn (Builder $query) => $query->whereNull('doi_id'))
            ->when($this->filter === DoiFilter::HasDoi, fn (Builder $query) => $query->whereNotNull('doi_id'))
            ->when($this->filter === DoiFilter::Unregistered, fn (Builder $query) => $query->published())
            ->when($status, fn (Builder $query) => $query->whereRelation('doi', 'status', $status))
            ->when(filled($this->search), fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereHas('settingRows', fn (Builder $rows) => $rows->where('setting_name', 'title')->whereLike('setting_value', $pattern))
                ->orWhereHas('doi', fn (Builder $doi) => $doi->whereLike('doi', $pattern))
                ->orWhereLike('number', $pattern)
                ->when(ctype_digit((string) $this->search) && strlen($this->search) < 6, fn (Builder $query) => $query
                    ->orWhere('volume', (int) $this->search)->orWhere('year', (int) $this->search))))
            ->with('doi')
            ->orderByDesc('date_published')
            ->orderByDesc('issue_id')
            ->paginate($perPage);
    }

    /**
     * What the agency has to be told about.
     *
     * @return Builder<Submission>
     */
    public function submissionsToDeposit(): Builder
    {
        return $this->withDoi($this->withDoiTypes(), DoiStatus::depositable(), publishedOnly: true);
    }

    /** @return Builder<Issue> */
    public function issuesToDeposit(): Builder
    {
        return Issue::query()->published()
            ->where('journal_id', $this->settings->journal->id)
            ->when(! $this->settings->has(DoiType::Issue), fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->whereHas('doi', fn (Builder $doi) => $doi->depositable());
    }

    /** @return Builder<Submission> accepted, or with a DOI already */
    private function withDoiTypes(): Builder
    {
        return $this->submitted()
            ->where(fn (Builder $query) => $query
                ->whereIn('status', [SubmissionStatus::Published, SubmissionStatus::Scheduled])
                ->orWhere(fn (Builder $query) => $query
                    ->whereIn('stage_id', [WorkflowStage::Copyediting, WorkflowStage::Production, WorkflowStage::Done])
                    ->where('status', SubmissionStatus::Queued))
                ->orWhereHas('publications', fn (Builder $publications) => $publications->whereNotNull('doi_id')));
    }

    /** @return Builder<Submission> for journals that give out DOIs early, by hand */
    private function notAccepted(): Builder
    {
        return $this->submitted()
            ->whereIn('stage_id', [WorkflowStage::Submission, WorkflowStage::Review])
            ->where('status', SubmissionStatus::Queued)
            ->whereDoesntHave('publications', fn (Builder $publications) => $publications->whereNotNull('doi_id'));
    }

    /** @return Builder<Submission> none if only issues get a DOI */
    private function submitted(): Builder
    {
        return Submission::query()
            ->where('context_id', $this->settings->journal->id)
            ->where('submission_progress', '')
            ->when(array_diff(array_column($this->settings->types, 'value'), [DoiType::Issue->value]) === [], fn (Builder $query) => $query->whereRaw('1 = 0'));
    }

    /** @param Builder<Submission> $query */
    private function filter(Builder $query): void
    {
        match (true) {
            $this->filter === DoiFilter::NeedsDoi => $this->withoutDoi($query),
            $this->filter === DoiFilter::HasDoi => $this->withDoi($query, DoiStatus::cases()),
            default => $this->withDoi($query, [$this->filter->status()], $this->filter === DoiFilter::Unregistered),
        };
    }

    /**
     * @param  Builder<Submission>  $query
     * @param  list<DoiStatus>  $statuses
     * @return Builder<Submission>
     */
    private function withDoi(Builder $query, array $statuses, bool $publishedOnly = false): Builder
    {
        $hasStatus = fn (Builder $doi) => $doi->whereIn('status', $statuses);
        $isPublic = fn (Builder $publications) => $publications->when($publishedOnly, fn (Builder $query) => $query->where('publications.status', PublicationStatus::Published));

        return $query->where(fn (Builder $query) => $query
            ->whereRaw('1 = 0')
            ->when($this->settings->has(DoiType::Publication), fn (Builder $query) => $query
                ->orWhereHas('publications', fn (Builder $publications) => $isPublic($publications)->whereHas('doi', $hasStatus)))
            ->when($this->settings->has(DoiType::Galley), fn (Builder $query) => $query
                ->orWhereHas('publications', fn (Builder $publications) => $isPublic($publications)->whereHas('galleys.doi', $hasStatus)))
            ->when($this->settings->has(DoiType::Review), fn (Builder $query) => $query
                ->orWhereIn('submission_id', CitableReviews::query()->select('submission_id')->whereHas('doi', $hasStatus))));
    }

    /** @param Builder<Submission> $query */
    private function withoutDoi(Builder $query): void
    {
        // Older versions that were never published need none.
        $listed = fn (Builder $publications) => $publications->where(fn (Builder $query) => $query
            ->where('publications.status', PublicationStatus::Published)
            ->orWhereColumn('publications.publication_id', 'submissions.current_publication_id'));

        $query->where(fn (Builder $query) => $query
            ->whereRaw('1 = 0')
            ->when($this->settings->has(DoiType::Publication), fn (Builder $query) => $query
                ->orWhereHas('publications', fn (Builder $publications) => $listed($publications)->whereNull('doi_id')))
            ->when($this->settings->has(DoiType::Galley), fn (Builder $query) => $query
                ->orWhereHas('publications', fn (Builder $publications) => $listed($publications)
                    ->whereHas('galleys', fn (Builder $galleys) => $galleys->whereNull('doi_id'))))
            ->when($this->settings->has(DoiType::Review), fn (Builder $query) => $query
                ->orWhereIn('submission_id', CitableReviews::query()->select('submission_id')->whereNull('doi_id'))));
    }
}
