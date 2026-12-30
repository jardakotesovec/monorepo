<?php

namespace App\Listeners;

use App\Models\Issue;
use App\Models\IssueGalley;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Submissions\EraseSubmissions;
use Pkp\Core\Events\ContextDeleting;

/** What belongs to the issues of a journal. They themselves go with it. */
final readonly class EraseIssues
{
    public function handle(ContextDeleting $event): void
    {
        $issues = DB::table('issues')->where('journal_id', $event->context->id)->select('issue_id');

        EraseSubmissions::deleteOwned(Issue::class, $issues);
        EraseSubmissions::deleteOwned(IssueGalley::class, DB::table('issue_galleys')->whereIn('issue_id', $issues)->select('galley_id'));
    }
}
