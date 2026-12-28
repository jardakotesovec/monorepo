<?php

namespace App\Http\Requests\Review;

use App\Enums\Role;
use App\Http\Requests\ApiRequest;
use App\Http\Requests\Concerns\DescribesPerson;
use App\Models\ReviewerSuggestion;
use App\Models\ReviewRound;
use App\Models\User;
use App\Models\UserGroup;
use App\Rules\UnusedEmail;
use App\Rules\Username;
use App\Support\CurrentJournal;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Somebody becomes a reviewer: with `userId` an account that exists, otherwise a new person. */
final class AddReviewerRequest extends ApiRequest
{
    use DescribesPerson;

    public function rules(CurrentJournal $journal): array
    {
        return [
            'reviewRoundId' => ['required', 'integer', Rule::exists(ReviewRound::class, 'review_round_id')->where('submission_id', $this->route('submission')->id)],
            'userGroupId' => ['required', 'integer', Rule::exists(UserGroup::class, 'user_group_id')
                ->where('context_id', $journal->id())
                ->where('role_id', Role::Reviewer->value)],
            ...$this->has('userId') ? [
                'userId' => ['required', 'integer', function (string $attribute, mixed $value, callable $fail) {
                    if ($this->account() === null) {
                        $fail('validation.exists')->translate();
                    }
                }],
            ] : [
                ...$this->personRules(),
                'email' => ['bail', 'required', 'string', 'email', 'max:255', new UnusedEmail],
                'username' => ['bail', 'required', 'string', new Username],
                // An email about the account, unless this is false.
                'notify' => ['boolean'],
            ],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return $this->has('userId') ? [] : [fn (Validator $validator) => $this->requireGivenNames($validator, null)];
    }

    /** Somebody of the journal, or whom the authors have suggested. Nobody else is known here. */
    public function account(): ?User
    {
        return once(function () {
            $user = is_numeric($this->input('userId')) ? User::query()->find($this->integer('userId')) : null;

            if ($user === null || User::query()->ofJournal($this->route('journal'))->whereKey($user->id)->exists()) {
                return $user;
            }

            return $this->route('submission')->reviewerSuggestions()->get()
                ->contains(fn (ReviewerSuggestion $suggestion) => Str::lower($suggestion->email) === Str::lower($user->email)) ? $user : null;
        });
    }

    public function userGroup(): UserGroup
    {
        return UserGroup::query()->findOrFail($this->integer('userGroupId'));
    }

    public function round(): ReviewRound
    {
        return $this->route('submission')->reviewRounds()->findOrFail($this->integer('reviewRoundId'));
    }

    /** @return array<string, mixed> of the new user */
    public function changes(): array
    {
        return Arr::except(parent::changes(), ['review_round_id', 'user_group_id', 'notify']);
    }
}
