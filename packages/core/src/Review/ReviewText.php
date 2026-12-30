<?php

namespace Pkp\Core\Review;

use Illuminate\Support\Arr;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\ReviewFormElement;
use Pkp\Core\Support\Html;

/** What a reviewer wrote, as plain text. Load `comments`, `formResponses` and `reviewForm.elements` before. */
final readonly class ReviewText
{
    /** @param bool $forAuthor without what is meant for the editors only */
    public function __construct(private ReviewAssignment $review, private bool $forAuthor) {}

    /** All of it, for a table. */
    public function all(): string
    {
        return implode("\n\n", [
            ...array_map(fn (array $answer) => implode("\n", [$answer['question'], ...$answer['answers']]), $this->answers()),
            ...$this->comments(true),
            ...($this->forAuthor ? [] : $this->comments(false)),
        ]);
    }

    /** @return list<array{question: string, answers: list<string>}> */
    public function answers(): array
    {
        $given = $this->review->formResponses->pluck('response_value', 'review_form_element_id');

        return ($this->review->reviewForm->elements ?? collect())
            ->filter(fn (ReviewFormElement $question) => $question->included || ! $this->forAuthor)
            ->map(fn (ReviewFormElement $question) => [
                'question' => Html::text((string) $question->question),
                'answers' => $question->element_type->hasOptions()
                    ? $question->chosen($given->get($question->id))
                    : array_values(array_map(strval(...), array_filter(Arr::wrap($given->get($question->id)), filled(...)))),
            ])
            ->values()->all();
    }

    /** @return list<string> */
    public function comments(bool $forAuthor): array
    {
        return $this->review->comments
            ->where('viewable', $forAuthor)
            ->sortBy('comment_id')
            ->map(fn (ReviewComment $comment) => Html::text($comment->comments))
            ->filter()
            ->values()->all();
    }
}
