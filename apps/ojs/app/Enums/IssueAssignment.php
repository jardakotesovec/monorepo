<?php

namespace App\Enums;

use Pkp\Core\Models\Publication;

/** What the editor chose for a version with regard to issues, and with it when the version goes online. */
enum IssueAssignment: int
{
    /** Goes online by itself. */
    case NoIssue = 1;

    /** Goes online now, ahead of its issue (continuous publication). */
    case BeforeIssue = 2;

    /** Goes online together with its issue. */
    case WithIssue = 3;

    /** Is added to an issue that readers can see already. */
    case PublishedIssue = 4;

    /** The choice of the editor as far as it is still true. Null if there is none yet. */
    public static function of(Publication $publication): ?self
    {
        return match (true) {
            $publication->issue_id === null => $publication->isPublished() || $publication->issue_assignment === self::NoIssue ? self::NoIssue : null,
            (bool) $publication->issue->published => self::PublishedIssue,
            $publication->isPublished() || $publication->issue_assignment === self::BeforeIssue => self::BeforeIssue,
            default => self::WithIssue,
        };
    }

    public function label(): string
    {
        return __(match ($this) {
            self::NoIssue => 'publication.assignToIssue.noIssue',
            self::BeforeIssue => 'publication.assignToIssue.futureIssuePublish',
            self::WithIssue => 'publication.assignToIssue.futureIssueSchedule',
            self::PublishedIssue => 'publication.assignToIssue.currentBackIssue',
        });
    }

    /** Whether the issue has to be published already. Null if there is no issue. */
    public function needsPublishedIssue(): ?bool
    {
        return match ($this) {
            self::NoIssue => null,
            self::BeforeIssue, self::WithIssue => false,
            self::PublishedIssue => true,
        };
    }
}
