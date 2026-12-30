<?php

namespace App\Website\Blocks\Homepage;

use App\Models\Issue;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Context as Journal;

/** The issue that the home page is about. */
final readonly class CurrentIssue
{
    /** With its journal. Null if there is none, or if the journal does not publish its content here. */
    public function of(Journal $journal): ?Issue
    {
        if ($journal->publishing_mode === PublishingMode::None) {
            return null;
        }

        $issue = $journal->loadMissing('currentIssue')->currentIssue;

        return $issue?->published ? $issue->setRelation('context', $journal) : null;
    }
}
