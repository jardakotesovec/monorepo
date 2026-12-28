<?php

namespace App\Actions\Issues;

use App\Actions\Publications\PublishPublication;
use App\Actions\Publications\UnpublishPublication;
use App\Enums\IssueAssignment;
use App\Enums\PublicationStatus;
use App\Events\IssueUnpublished;
use App\Exceptions\StateConflict;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Takes an issue offline. Its articles go with it and are published again
 * together with the issue, except those that did not wait for it the first time.
 */
final readonly class UnpublishIssue
{
    public function __construct(
        private UnpublishPublication $unpublishPublication,
        private PublishPublication $publishPublication,
        private ReplaceCurrentIssue $replaceCurrentIssue,
    ) {}

    public function handle(Issue $issue, ?User $actor): Issue
    {
        return DB::transaction(function () use ($issue, $actor) {
            if (! Issue::query()->toBase()->where('issue_id', $issue->id)->lockForUpdate()->value('published')) {
                throw new StateConflict('issue_not_published', __('editor.issues.notPublished'));
            }

            // The date stays, for the case that the issue only goes offline for a correction.
            $issue->update(['published' => false]);
            $this->replaceCurrentIssue->handle($issue);

            $issue->publications()
                ->where('status', PublicationStatus::Published)
                ->with('submission')
                ->orderBy('publication_id')
                ->get()
                ->reject(fn (Publication $publication) => $publication->issue_assignment === IssueAssignment::BeforeIssue)
                ->each(function (Publication $publication) use ($issue, $actor) {
                    $publication->setRelation('issue', $issue);
                    $this->unpublishPublication->handle($publication, $actor);
                    $this->publishPublication->handle($publication, $actor);
                });

            IssueUnpublished::dispatch($issue, $actor);

            return $issue;
        });
    }
}
