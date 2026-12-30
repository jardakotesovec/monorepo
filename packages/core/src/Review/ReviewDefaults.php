<?php

namespace Pkp\Core\Review;

use Pkp\Core\Models\Submission;

/** What a new request to a reviewer starts with, as the context and the section have it. */
final readonly class ReviewDefaults
{
    /** A deadline of no weeks at all makes no sense, so these are used instead. */
    private const int WEEKS_TO_RESPOND = 3;

    private const int WEEKS_TO_REVIEW = 4;

    /** @return array<string, mixed> attributes of a ReviewAssignment */
    public static function for(Submission $submission): array
    {
        $context = $submission->context;
        $form = $submission->currentPublication?->section?->reviewForm;
        $weeksToRespond = $context->num_weeks_per_response ?: self::WEEKS_TO_RESPOND;

        return [
            'review_method' => $context->default_review_mode,
            'is_review_publicly_visible' => $context->default_review_public_visibility,
            'review_form_id' => $form?->is_active ? $form->id : null,
            'date_response_due' => today()->addWeeks($weeksToRespond),
            'date_due' => today()->addWeeks(max($weeksToRespond, $context->num_weeks_per_review ?: self::WEEKS_TO_REVIEW)),
        ];
    }
}
