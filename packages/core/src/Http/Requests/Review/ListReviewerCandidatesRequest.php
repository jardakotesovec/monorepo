<?php

namespace Pkp\Core\Http\Requests\Review;

use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\Concerns\NamesReviewRound;
use Pkp\Core\Http\Requests\ListRequest;
use Pkp\Core\Models\ReviewRound;

final class ListReviewerCandidatesRequest extends ListRequest
{
    use NamesReviewRound;

    /** Numbers that the statistics of a reviewer are compared with. */
    private const array STATISTICS = [
        'ratingFrom', 'completedFrom', 'activeFrom', 'activeTo', 'daysSinceAssignedFrom', 'daysSinceAssignedTo', 'averageDaysTo',
    ];

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'reviewRoundId' => ['required', 'integer', Rule::exists(ReviewRound::class, 'review_round_id')->where('submission_id', $this->route('submission')->id)],
            'search' => ['nullable', 'string', 'max:255'],
            // Others are people of the context who are no reviewers yet.
            'pool' => ['in:reviewers,others'],
            ...array_fill_keys(self::STATISTICS, ['integer', 'between:0,10000']),
        ];
    }

    public function round(): ReviewRound
    {
        return $this->route('submission')->reviewRounds()->findOrFail($this->integer('reviewRoundId'));
    }

    /** @return array<string, int> */
    public function statistics(): array
    {
        return array_map(intval(...), array_intersect_key($this->validated(), array_flip(self::STATISTICS)));
    }
}
