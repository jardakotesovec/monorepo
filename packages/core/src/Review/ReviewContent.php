<?php

namespace Pkp\Core\Review;

use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\ReviewFormResponse;

/**
 * What a reviewer says: comments or the answers to a review form, a
 * recommendation and competing interests.
 *
 * Only what is given is written, so it can be a part of it. An empty text
 * takes back what was there.
 */
final readonly class ReviewContent
{
    /**
     * @param  array<string, string|null>  $comments  with the keys "forAuthor" and "forEditor"
     * @param  array<int, string|int|list<int>|null>  $answers  by id of the form element
     * @param  array{int|null}|null  $recommendation  the id in an array, because it can be taken back as well
     */
    public function __construct(
        public array $comments = [],
        public array $answers = [],
        public ?array $recommendation = null,
        public ?CompetingInterests $interests = null,
    ) {}

    /** What the review says now. Load `comments` and `formResponses` before. */
    public static function of(ReviewAssignment $review): self
    {
        return new self(
            ['forAuthor' => self::comment($review, true)?->comments, 'forEditor' => self::comment($review, false)?->comments],
            $review->formResponses->mapWithKeys(fn (ReviewFormResponse $response) => [$response->review_form_element_id => $response->response_value])->all(),
            [$review->reviewer_recommendation_id],
            $review->competing_interests_declared ? new CompetingInterests($review->competing_interests) : null,
        );
    }

    /** Saves it to the review, which has to be saved afterwards. */
    public function writeTo(ReviewAssignment $review): void
    {
        foreach ($this->comments as $for => $text) {
            $comment = self::comment($review, $for === 'forAuthor') ?? $review->comments()->make([
                'submission_id' => $review->submission_id,
                'author_id' => $review->reviewer_id,
                'viewable' => $for === 'forAuthor',
            ]);

            if ($comment->exists || filled($text)) {
                $comment->fill(['comments' => $text ?? ''])->save();
            }
        }

        foreach ($this->answers as $elementId => $answer) {
            $review->formResponses()->updateOrCreate(['review_form_element_id' => $elementId], ['response_value' => $answer]);
        }

        if ($this->recommendation !== null) {
            $review->reviewer_recommendation_id = $this->recommendation[0];
        }

        $review->fill($this->interests?->attributes() ?? []);
        $review->unsetRelation('comments')->unsetRelation('formResponses')->unsetRelation('recommendation');
    }

    /** Reviews from other systems can have several comments of a kind. The last one is the one that is edited. */
    public static function comment(ReviewAssignment $review, bool $forAuthor): ?ReviewComment
    {
        return $review->comments->where('viewable', $forAuthor)->sortBy('comment_id')->last();
    }
}
