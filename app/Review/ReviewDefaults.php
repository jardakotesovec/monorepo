<?php

namespace App\Review;

use App\Models\Submission;

/** What a new request to a reviewer starts with, as the journal and the section have it. */
final readonly class ReviewDefaults
{
    /** A deadline of no weeks at all makes no sense, so these are used instead. */
    private const int WEEKS_TO_RESPOND = 3;

    private const int WEEKS_TO_REVIEW = 4;

    /** @return array<string, mixed> attributes of a ReviewAssignment */
    public static function for(Submission $submission): array
    {
        $journal = $submission->journal;
        $form = $submission->currentPublication?->section?->reviewForm;
        $weeksToRespond = $journal->num_weeks_per_response ?: self::WEEKS_TO_RESPOND;

        return [
            'review_method' => $journal->default_review_mode,
            'is_review_publicly_visible' => $journal->default_review_public_visibility,
            'review_form_id' => $form?->is_active ? $form->id : null,
            'date_response_due' => today()->addWeeks($weeksToRespond),
            'date_due' => today()->addWeeks(max($weeksToRespond, $journal->num_weeks_per_review ?: self::WEEKS_TO_REVIEW)),
        ];
    }
}
