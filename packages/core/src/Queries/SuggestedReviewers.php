<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Enums\Role;
use Pkp\Core\Http\Resources\Review\ReviewerSuggestionResource;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Policies\ReviewerSuggestionPolicy;

/** The reviewers that the authors propose. Editors also see which of them have an account. */
final readonly class SuggestedReviewers
{
    public function __construct(private ReviewerSuggestionPolicy $policy) {}

    /** @return Collection<int, ReviewerSuggestionResource> */
    public function of(Submission $submission, User $reader): Collection
    {
        $suggestions = $submission->reviewerSuggestions()->orderBy('reviewer_suggestion_id')->get()->toBase()
            ->each(fn (ReviewerSuggestion $suggestion) => $suggestion->setRelation('submission', $submission));

        if ($suggestions->isNotEmpty() && $this->policy->viewOutcome($reader, $suggestions->first())) {
            $accounts = $this->accounts($suggestions->pluck('email'), $submission);
            $suggestions->each(fn (ReviewerSuggestion $suggestion) => $suggestion->setRelation('account', $accounts->get(Str::lower($suggestion->email))));
        }

        return $suggestions->map(fn (ReviewerSuggestion $suggestion) => new ReviewerSuggestionResource($suggestion));
    }

    /**
     * @param  Collection<int, string>  $emails
     * @return Collection<string, User> by email in lower case
     */
    private function accounts(Collection $emails, Submission $submission): Collection
    {
        return User::query()
            ->whereIn(DB::raw('LOWER(email)'), $emails->map(Str::lower(...)))
            ->withExists(['memberships as is_reviewer' => fn ($memberships) => $memberships->active()
                ->whereHas('userGroup', fn (Builder $groups) => $groups->where('context_id', $submission->context_id)->where('role_id', Role::Reviewer))])
            ->with(['reviewAssignments' => fn ($reviews) => $reviews->where('submission_id', $submission->id)])
            ->get()
            ->toBase()
            ->keyBy(fn (User $user) => Str::lower($user->email));
    }
}
