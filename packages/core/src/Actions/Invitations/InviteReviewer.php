<?php

namespace Pkp\Core\Actions\Invitations;

use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Routing\Page;

/**
 * The address of a review for the mail to its reviewer. If the context wants it,
 * the reviewer gets there without signing in.
 */
final readonly class InviteReviewer
{
    public function __construct(private SendInvitation $sendInvitation) {}

    public function handle(ReviewAssignment $review): string
    {
        $context = $review->submission->context;

        if (! $context->reviewer_access_keys_enabled) {
            return Page::review($context, $review);
        }

        return $this->sendInvitation->handle(
            InvitationType::ReviewerAccess,
            $context,
            $review->reviewer,
            payload: ['reviewAssignmentId' => $review->id],
            expires: now()->addWeeks($context->num_weeks_per_review + 4),
        )->accept();
    }
}
