<?php

namespace Pkp\Core\Http\Requests\Review;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Enums\Role;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\DescribesPerson;
use Pkp\Core\Http\Requests\Concerns\NamesReviewRound;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Rules\UnusedEmail;
use Pkp\Core\Rules\Username;
use Pkp\Core\Support\CurrentContext;

/** Somebody becomes a reviewer: with `userId` an account that exists, otherwise a new person. */
final class AddReviewerRequest extends ApiRequest
{
    use DescribesPerson, NamesReviewRound;

    public function rules(CurrentContext $context): array
    {
        return [
            'reviewRoundId' => ['required', 'integer', Rule::exists(ReviewRound::class, 'review_round_id')->where('submission_id', $this->route('submission')->id)],
            'userGroupId' => ['required', 'integer', Rule::exists(UserGroup::class, 'user_group_id')
                ->where('context_id', $context->id())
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

    /** Somebody of the context, or whom the authors have suggested. Nobody else is known here. */
    public function account(): ?User
    {
        return once(function () {
            $user = is_numeric($this->input('userId')) ? User::query()->find($this->integer('userId')) : null;

            if ($user === null || User::query()->ofContext($this->route('context'))->whereKey($user->id)->exists()) {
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
