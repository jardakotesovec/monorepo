<?php

namespace App\Http\Requests;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

final class MergeUserRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['intoUserId' => ['required', 'integer']];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $into = $this->into();

            if ($into === null) {
                $validator->errors()->add('intoUserId', __('validation.exists', ['attribute' => 'intoUserId']));
            } elseif ($into->is($this->route('user'))) {
                $validator->errors()->add('intoUserId', __('account.mergeIntoItself'));
            } else {
                Gate::authorize('receiveMerge', $into);
            }
        }];
    }

    /** The account that stays. */
    public function into(): ?User
    {
        /** @var Journal $journal */
        $journal = $this->route('journal');

        // One without a role here is only found by those who could change it, see ListUsersRequest.
        return once(fn () => User::query()->ofJournal($journal)->find($this->integer('intoUserId'))
            ?? User::query()->whereKey($this->integer('intoUserId'))->get()
                ->first(fn (User $user) => Gate::allows('receiveMerge', $user)));
    }
}
