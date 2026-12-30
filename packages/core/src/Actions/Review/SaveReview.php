<?php

namespace Pkp\Core\Actions\Review;

use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Review\ReviewAction;
use Pkp\Core\Review\ReviewContent;

/** Keeps what the reviewer has written so far. */
final readonly class SaveReview
{
    public function __construct(private ChangeReview $change) {}

    /** @param int|null $step how far the reviewer has come, never back */
    public function handle(ReviewAssignment $review, ReviewContent $content, ?int $step = null): void
    {
        $this->change->handle($review, ReviewAction::Write, function () use ($review, $content, $step) {
            $content->writeTo($review);
            $review->update(['step' => max($review->step, $step)]);
        });
    }
}
