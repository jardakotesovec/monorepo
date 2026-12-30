<?php

namespace Pkp\Core\Http\Resources\Review;

use Illuminate\Support\Str;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\ReviewFormElement;
use Pkp\Core\Support\Html;

/**
 * The text of a review for those who read or write it. Needs `comments`,
 * `formResponses`, `recommendation` and `reviewForm.elements`.
 */
trait DescribesReview
{
    /**
     * @param  bool  $forAuthor  without what is meant for the editors only
     */
    protected function content(ReviewAssignment $review, bool $forAuthor): array
    {
        return [
            'recommendation' => $review->recommendation ? [
                'id' => $review->recommendation->id,
                'title' => $review->recommendation->title,
                'type' => $this->enum($review->recommendation->type),
            ] : null,
            'comments' => $review->comments
                ->filter(fn (ReviewComment $comment) => filled($comment->comments) && ($comment->viewable || ! $forAuthor))
                ->sortBy('comment_id')
                ->map(fn (ReviewComment $comment) => [
                    'id' => $comment->id,
                    'text' => Html::clean($comment->comments),
                    'isForAuthor' => $comment->viewable,
                    'postedAt' => $comment->date_posted?->toIso8601String(),
                ])
                ->values()->all(),
            'form' => $review->reviewForm === null ? null : [
                'id' => $review->reviewForm->id,
                'title' => $review->reviewForm->title,
                'description' => $review->reviewForm->description,
                'questions' => $this->questions($review, $forAuthor),
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function questions(ReviewAssignment $review, bool $forAuthor): array
    {
        $answers = $review->formResponses->pluck('response_value', 'review_form_element_id');

        return $review->reviewForm->elements
            ->filter(fn (ReviewFormElement $question) => $question->included || ! $forAuthor)
            ->map(fn (ReviewFormElement $question) => [
                'id' => $question->id,
                'type' => Str::camel($question->element_type->name),
                'question' => $question->question,
                'description' => $question->description,
                'isRequired' => $question->required,
                'isForAuthor' => $question->included,
                'options' => $question->element_type->hasOptions() ? $question->optionList() : null,
                /** @var string|int|list<int>|null */
                'answer' => $answers->get($question->id),
            ])
            ->values()->all();
    }
}
