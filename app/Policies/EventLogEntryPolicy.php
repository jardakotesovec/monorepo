<?php

namespace App\Policies;

use App\Access\SubmissionPermission;
use App\Models\Submission;
use App\Models\User;

final class EventLogEntryPolicy
{
    /**
     * The history names the authors all over, so it is not for somebody who
     * reviews without knowing them. Reviewers are left out of it for authors,
     * see SubmissionActivity.
     */
    public function viewAny(User $user, Submission $submission): bool
    {
        $access = $user->accessTo($submission);

        return $access->has(SubmissionPermission::ViewActivityLog) && $access->has(SubmissionPermission::ViewAuthorIdentity);
    }
}
