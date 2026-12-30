<?php

namespace App\Queries;

use App\Models\Issue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\User;
use Pkp\Core\Queries\FurtherFilters;

/** Submissions whose current version is in one of some issues. */
final class IssueFilter extends FurtherFilters
{
    public function rules(Journal $journal): array
    {
        return [
            'issueIds' => ['array', 'max:100'],
            'issueIds.*' => ['integer', 'distinct', Rule::exists(Issue::class, 'issue_id')->where('journal_id', $journal->id)],
        ];
    }

    public function options(User $user, Journal $journal): array
    {
        return ['issues' => $journal->issues()->getQuery()
            ->unless($user->accessIn($journal)->has(ContextPermission::ViewUnpublished), fn (Builder $issues) => $issues->where('published', true))
            ->orderBy('published')->ordered()->get()
            ->map(fn (Issue $issue) => ['id' => $issue->id, 'label' => $issue->identification()])];
    }

    public function apply(Builder $query, array $filters): void
    {
        $query->when($filters['issueIds'] ?? [], fn (Builder $query, array $ids) => $query
            ->whereHas('currentPublication', fn (Builder $publications) => $publications->whereIn('issue_id', $ids)));
    }
}
