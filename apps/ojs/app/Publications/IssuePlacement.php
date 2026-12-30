<?php

namespace App\Publications;

use App\Enums\IssueAssignment;
use App\Models\Issue;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Publication;

/** The place of an article in an issue. Articles go online with their issue, before it, or without one. */
final readonly class IssuePlacement
{
    /** First in a transaction, as PublishIssue does: if the issue is being published at this moment, it would not find the article any more. */
    public function lock(?int $issueId): void
    {
        $issueId === null || Issue::lockRow($issueId);
    }

    /**
     * What follows for a version if an editor chooses another issue or assignment. Needs a version that is locked.
     *
     * @param  array<string, mixed>  $changes  by attribute name
     * @return array<string, mixed> further changes
     */
    public function follow(Publication $publication, array $changes): array
    {
        $moved = (clone $publication)->fill(array_intersect_key($changes, ['issue_id' => 0, 'issue_assignment' => 0]))->unsetRelation('issue');

        if ($moved->isDirty('issue_id', 'issue_assignment')) {
            $this->ensureStatusFits($moved);
        }

        return $moved->isDirty('issue_id') ? ['seq' => $this->end($moved->issue_id)] : [];
    }

    /** Last in the table of contents. */
    private function end(?int $issueId): float
    {
        return $issueId === null ? 0 : 1 + (float) Publication::query()->where('issue_id', $issueId)->max('seq');
    }

    /** What is online or waits for its issue has to keep to that. */
    private function ensureStatusFits(Publication $publication): void
    {
        $assignment = IssueAssignment::of($publication);
        $waits = $publication->issue_assignment === IssueAssignment::WithIssue && $assignment !== IssueAssignment::PublishedIssue;

        if (($publication->status === PublicationStatus::Scheduled && $assignment !== IssueAssignment::WithIssue)
            || ($publication->isPublished() && $waits)) {
            throw new StateConflict('unpublish_first', __('editor.submission.workflowDecision.published'));
        }
    }
}
