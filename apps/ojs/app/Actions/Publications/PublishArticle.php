<?php

namespace App\Actions\Publications;

use App\Enums\IssueAssignment;
use App\Publications\IssuePlacement;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Actions\Publications\PublishPublication;
use Pkp\Core\Actions\Publications\SchedulePublication;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** Puts an article online, or lets it wait for its issue if the editor chose that. */
final readonly class PublishArticle
{
    use LocksSubmission;

    public function __construct(
        private IssuePlacement $placement,
        private SchedulePublication $schedule,
        private PublishPublication $publish,
    ) {}

    public function handle(Publication $publication, ?User $actor): void
    {
        DB::transaction(function () use ($publication, $actor) {
            $this->placement->lock($publication->issue_id);
            // As it is now, somebody may just have chosen another issue.
            $this->lockVersions($publication);

            IssueAssignment::of($publication) === IssueAssignment::WithIssue
                ? $this->schedule->handle($publication, $actor)
                : $this->publish->handle($publication, $actor);
        });
    }
}
