<?php

namespace App\Mail\Reviews;

use App\Actions\Invitations\InviteReviewer;
use App\Mail\Variable;

/** The link to the review opens it without signing in, if the journal wants it. */
trait SignsReviewerIn
{
    #[Variable('emailTemplate.variable.recipient.reviewAssignmentUrl', secret: true)]
    public function reviewAssignmentUrl(): string
    {
        return app(InviteReviewer::class)->handle($this->review);
    }

    #[Variable]
    public function lostPasswordUrl(): string
    {
        return $this->page('login/lostPassword');
    }
}
