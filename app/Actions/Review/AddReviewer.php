<?php

namespace App\Actions\Review;

use App\Actions\Accounts\AssignRole;
use App\Actions\Accounts\CreateAccount;
use App\Mail\Accounts\ReviewerAccountCreated;
use App\Models\Journal;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Makes somebody a reviewer of the journal who can then be assigned. */
final readonly class AddReviewer
{
    public function __construct(private CreateAccount $createAccount, private AssignRole $assignRole) {}

    /**
     * @param  array<string, mixed>  $attributes  of the user, as for CreateAccount
     * @param  bool  $notify  with an email about the account
     */
    public function withNewAccount(array $attributes, Journal $journal, UserGroup $group, User $editor, bool $notify = true): User
    {
        return DB::transaction(function () use ($attributes, $journal, $group, $editor, $notify) {
            $reviewer = $this->createAccount->handle($attributes, $journal, [$group], $editor, notify: false);

            if ($notify) {
                Mail::to($reviewer)->send(new ReviewerAccountCreated($journal)->sentBy($editor)->answeredByJournal());
            }

            return $reviewer;
        });
    }

    public function fromAccount(User $user, UserGroup $group): User
    {
        $this->assignRole->handle($user, $group);

        return $user;
    }
}
