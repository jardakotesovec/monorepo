<?php

namespace App\Actions\Issues;

use App\Models\Issue;

/** When the current issue goes offline, the newest one that is online takes its place. */
final readonly class ReplaceCurrentIssue
{
    public function handle(Issue $former): void
    {
        $journal = $former->context;

        if ($journal->getAttribute('current_issue_id') !== $former->id) {
            return;
        }

        $journal->update(['current_issue_id' => $journal->issues()
            ->published()
            ->whereKeyNot($former->id)
            ->orderByDesc('date_published')
            ->orderByDesc('issue_id')
            ->value('issue_id')]);
    }
}
