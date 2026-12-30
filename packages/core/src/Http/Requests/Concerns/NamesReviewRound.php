<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Illuminate\Support\Facades\Gate;

/** Requests about a round that is named in `reviewRoundId`. Its stage can be one in which the editor has nothing to do. */
trait NamesReviewRound
{
    public function authorize(): bool
    {
        $round = is_numeric($this->input('reviewRoundId'))
            ? $this->route('submission')->reviewRounds()->find($this->integer('reviewRoundId'))?->setRelation('submission', $this->route('submission'))
            : null;

        return $round === null || Gate::allows('manageReviews', $round);
    }
}
