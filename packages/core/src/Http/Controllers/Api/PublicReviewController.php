<?php

namespace Pkp\Core\Http\Controllers\Api;

use Pkp\Core\Http\Resources\Review\PublicReviewRecordResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Queries\PublicReviews;

/** The open peer review of a work, as its page shows it. */
final class PublicReviewController
{
    public function __invoke(Context $context, Submission $submission, PublicReviews $reviews): PublicReviewRecordResource
    {
        abort_unless($submission->currentPublication?->isPublished() ?? false, 404);

        return new PublicReviewRecordResource($reviews->ofSubmission($submission));
    }
}
