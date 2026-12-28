<?php

namespace App\Actions\Invitations;

use App\Enums\InvitationType;
use App\Models\ReviewAssignment;
use App\Routing\Page;

/**
 * The address of a review for the mail to its reviewer. If the journal wants it,
 * the reviewer gets there without signing in.
 */
final readonly class InviteReviewer
{
    public function __construct(private SendInvitation $sendInvitation) {}

    public function handle(ReviewAssignment $review): string
    {
        $journal = $review->submission->journal;

        if (! $journal->reviewer_access_keys_enabled) {
            return Page::review($journal, $review);
        }

        return $this->sendInvitation->handle(
            InvitationType::ReviewerAccess,
            $journal,
            $review->reviewer,
            payload: ['reviewAssignmentId' => $review->id],
            expires: now()->addWeeks($journal->num_weeks_per_review + 4),
        )->accept();
    }
}
