<?php

namespace App\ImportExport;

use App\Models\Issue;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\ImportExport\Selection;
use Pkp\Core\Models\Context as Journal;

/** What an export can be about besides CommonSelection. */
enum IssueSelection: string implements Selection
{
    case Issues = 'issues';

    case PublishedIssues = 'publishedIssues';

    public function name(): string
    {
        return $this->value;
    }

    /** @return Builder<Issue> */
    public function of(Journal $journal): Builder
    {
        return $journal->issues()->getQuery()
            ->when($this === self::PublishedIssues, fn (Builder $issues) => $issues->published())
            ->orderByDesc('issue_id');
    }

    public function choices(): string
    {
        return IssueChoices::class;
    }
}
