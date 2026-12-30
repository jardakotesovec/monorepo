<?php

namespace Pkp\Core\Enums;

/** The lists in which authors find their submissions. */
enum AuthorView: string
{
    /** Everything that is neither published nor declined, also what is not submitted yet. */
    case Active = 'active';
    case RevisionsRequested = 'revisionsRequested';
    case RevisionsSubmitted = 'revisionsSubmitted';

    /** Not submitted yet. */
    case Incomplete = 'incomplete';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Declined = 'declined';

    /** Whether submissions here can be in it at all. On a server nobody asks for revisions. */
    public function exists(): bool
    {
        return match ($this) {
            self::RevisionsRequested, self::RevisionsSubmitted => WorkflowStage::reviews() !== [],
            default => true,
        };
    }

    public function label(): string
    {
        return __(match ($this) {
            self::Active => 'submission.dashboard.view.active',
            self::RevisionsRequested => 'submission.dashboard.view.revisionsRequested',
            self::RevisionsSubmitted => 'submission.list.revisionsSubmitted',
            self::Incomplete => 'submission.dashboard.view.incompleteSubmissions',
            self::Scheduled => 'submission.dashboard.view.scheduled',
            self::Published => 'submission.dashboard.view.published',
            self::Declined => 'submission.dashboard.view.declined',
        });
    }
}
