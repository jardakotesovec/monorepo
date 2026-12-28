<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiRequest;
use App\Http\Requests\Concerns\DescribesReviewConditions;
use App\Http\Requests\Concerns\WritesNotice;
use App\Models\ReviewRound;
use App\Models\User;
use App\Review\ReviewDefaults;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** What is left out is as in GET …/reviewRounds/{reviewRound}/newAssignment. */
final class AssignReviewerRequest extends ApiRequest
{
    use DescribesReviewConditions, WritesNotice;

    public function rules(): array
    {
        return [
            'reviewRoundId' => ['required', 'integer', Rule::exists(ReviewRound::class, 'review_round_id')->where('submission_id', $this->route('submission')->id)],
            'reviewerId' => ['required', 'integer', function (string $attribute, mixed $value, callable $fail) {
                if (! User::query()->ofJournal($this->route('journal'))->whereKey($value)->exists()) {
                    $fail('validation.exists')->translate();
                }
            }],
            ...$this->conditionRules($this->round()),
            ...$this->noticeRules(),
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        $defaults = ReviewDefaults::for($this->route('submission'));

        return [fn (Validator $validator) => $this->requireDatesInOrder($validator, [
            'responseDueDate' => $defaults['date_response_due'], 'dueDate' => $defaults['date_due'],
        ])];
    }

    public function round(): ?ReviewRound
    {
        return once(fn () => is_numeric($this->input('reviewRoundId'))
            ? $this->route('submission')->reviewRounds()->find($this->integer('reviewRoundId'))?->setRelation('submission', $this->route('submission'))
            : null);
    }
}
