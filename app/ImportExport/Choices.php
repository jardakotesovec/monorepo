<?php

namespace App\ImportExport;

use App\Enums\WorkflowStage;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Section;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserGroup;
use App\Models\UserGroupMembership;
use App\Queries\Concerns\SearchesPeople;
use App\Queries\IssueList;
use App\Queries\SubmissionFilters;
use App\Search\SubmissionFinder;
use App\Support\Html;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/** What somebody can choose from before an export: the same short list for everything. */
final readonly class Choices
{
    use SearchesPeople;

    public function __construct(private SubmissionFinder $submissions, private IssueList $issues) {}

    /**
     * @param  array{stages?: list<WorkflowStage>, sectionIds?: list<int>, daysInactive?: int|null, userGroupIds?: list<int>}  $filters  see filters()
     * @return LengthAwarePaginator<int, array{id: int, title: string, note: string|null}>
     */
    public function of(Selection $selection, Journal $journal, User $user, ?string $search, array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $selection->of($journal);

        match ($selection) {
            Selection::Submissions, Selection::PublishedArticles => $this->submissions
                ->matching($this->filterSubmissions($query, $filters)->with('currentPublication'), $journal, $user, $search),
            // In the order of the list of issues.
            Selection::Issues, Selection::PublishedIssues => $query
                ->when($search, fn (Builder $query) => $query->whereIn('issues.issue_id', $this->issues->of($journal, null, search: $search)
                    ->reorder()->toBase()->select('issues.issue_id')))
                ->reorder()->orderBy('published')->ordered()
                ->select('issues.*')
                ->selectSub(Publication::query()->toBase()->selectRaw('count(distinct submission_id)')->whereColumn('publications.issue_id', 'issues.issue_id'), 'articles_count'),
            Selection::Users => $this->searchPeople($this->filterUsers($query, $filters), $journal, $search, byAddress: true),
        };

        return $query->paginate($perPage)->through($this->describe(...));
    }

    /**
     * What the list can be narrowed by, with the names that ListToolChoicesRequest takes.
     *
     * @return list<array{name: string, label: string, allLabel: string, options: list<array{value: int|string, label: string}>, isList: bool}>
     */
    public function filters(Selection $selection, Journal $journal): array
    {
        $filter = fn (string $name, string $label, iterable $options, string $allLabel = 'common.all') => [
            'name' => $name, 'label' => __($label), 'allLabel' => __($allLabel), 'options' => collect($options)->values()->all(), 'isList' => str_ends_with($name, 's'),
        ];

        $ofSubmissions = fn () => [
            $filter('sectionIds', 'section.section', $journal->sections()->orderBy('seq')->get()
                ->map(fn (Section $section) => ['value' => $section->id, 'label' => (string) $section->title]), 'editor.allSections'),
            $filter('daysInactive', 'submission.list.daysSinceLastActivity', array_map(fn (int $days) => ['value' => $days, 'label' => "≥ $days"], [30, 60, 90, 180])),
        ];

        return match ($selection) {
            Selection::Submissions => [
                $filter('stages', 'workflow.stage', array_map(fn (WorkflowStage $stage) => [
                    'value' => Str::camel($stage->name),
                    'label' => $stage === WorkflowStage::Done ? __('submission.status.published') : $stage->label(),
                ], WorkflowStage::cases())),
                ...$ofSubmissions(),
            ],
            Selection::PublishedArticles => $ofSubmissions(),
            Selection::Issues, Selection::PublishedIssues => [],
            Selection::Users => [
                $filter('userGroupIds', 'common.role', $journal->userGroups()->orderBy('role_id')->orderBy('user_group_id')->get()
                    ->map(fn (UserGroup $group) => ['value' => $group->id, 'label' => (string) $group->name]), 'grid.user.allRoles'),
            ],
        };
    }

    /**
     * @param  Builder<Submission>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Submission>
     */
    private function filterSubmissions(Builder $query, array $filters): Builder
    {
        SubmissionFilters::apply($query, $filters);

        return $query->when($filters['stages'] ?? [], fn (Builder $query, array $stages) => $query->whereIn('stage_id', $stages));
    }

    /**
     * @param  Builder<User>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<User>
     */
    private function filterUsers(Builder $query, array $filters): Builder
    {
        return $query->when($filters['userGroupIds'] ?? [], fn (Builder $query, array $ids) => $query
            ->whereHas('memberships', fn (Builder $memberships) => $memberships
                /** @var Builder<UserGroupMembership> $memberships */
                ->scopes('notEnded')
                ->whereIn('user_group_id', $ids)));
    }

    /** @return array{id: int, title: string, note: string|null} */
    private function describe(Submission|Issue|User $item): array
    {
        [$title, $note] = match (true) {
            $item instanceof Submission => [Html::text($item->currentPublication?->fullTitle()), null],
            $item instanceof Issue => [$item->identification(), implode(', ', array_filter([
                $item->published ? null : __('editor.issues.futureIssues'),
                __('editor.issues.numArticles').': '.(int) $item->getAttribute('articles_count'),
            ]))],
            $item instanceof User => [$item->name(), $item->email],
        };

        return ['id' => $item->id, 'title' => $title ?: (string) $item->id, 'note' => $note];
    }
}
