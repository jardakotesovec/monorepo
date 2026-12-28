<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\Review\PublicReviewRecordResource;
use App\Models\Journal;
use App\Models\Submission;
use App\Queries\PublicReviews;

/** The open peer review of an article, as its page shows it. */
final class PublicReviewController
{
    public function __invoke(Journal $journal, Submission $submission, PublicReviews $reviews): PublicReviewRecordResource
    {
        abort_unless($submission->currentPublication?->isPublished() ?? false, 404);

        return new PublicReviewRecordResource($reviews->ofSubmission($submission));
    }
}
