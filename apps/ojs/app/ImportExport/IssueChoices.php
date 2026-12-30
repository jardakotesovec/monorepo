<?php

namespace App\ImportExport;

use App\Models\Issue;
use App\Queries\IssueList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Pkp\Core\ImportExport\Choices;
use Pkp\Core\ImportExport\Selection;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** In the order of the list of issues. */
final readonly class IssueChoices implements Choices
{
    public function __construct(private IssueList $issues) {}

    public function page(Selection $selection, Journal $journal, User $user, ?string $search, array $filters, int $perPage): LengthAwarePaginator
    {
        /** @var Builder<Issue> $query */
        $query = $selection->of($journal);

        return $query
            ->when($search, fn (Builder $query) => $query->whereIn('issues.issue_id', $this->issues->of($journal, null, search: $search)
                ->reorder()->toBase()->select('issues.issue_id')))
            ->reorder()->orderBy('published')->ordered()
            ->select('issues.*')
            ->selectSub(Publication::query()->toBase()->selectRaw('count(distinct submission_id)')->whereColumn('publications.issue_id', 'issues.issue_id'), 'articles_count')
            ->paginate($perPage)
            ->through($this->describe(...));
    }

    public function filters(Selection $selection, Journal $journal): array
    {
        return [];
    }

    /** @return array{id: int, title: string, note: string|null} */
    private function describe(Issue $issue): array
    {
        return [
            'id' => $issue->id,
            'title' => $issue->identification() ?: (string) $issue->id,
            'note' => implode(', ', array_filter([
                $issue->published ? null : __('editor.issues.futureIssues'),
                __('editor.issues.numArticles').': '.(int) $issue->getAttribute('articles_count'),
            ])),
        ];
    }
}
