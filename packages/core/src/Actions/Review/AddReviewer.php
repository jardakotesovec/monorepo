<?php

namespace Pkp\Core\Actions\Review;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Pkp\Core\Actions\Accounts\AssignRole;
use Pkp\Core\Actions\Accounts\CreateAccount;
use Pkp\Core\Mail\Accounts\ReviewerAccountCreated;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;

/** Makes somebody a reviewer of the context who can then be assigned. */
final readonly class AddReviewer
{
    public function __construct(private CreateAccount $createAccount, private AssignRole $assignRole) {}

    /**
     * @param  array<string, mixed>  $attributes  of the user, as for CreateAccount
     * @param  bool  $notify  with an email about the account
     */
    public function withNewAccount(array $attributes, Context $context, UserGroup $group, User $editor, bool $notify = true): User
    {
        return DB::transaction(function () use ($attributes, $context, $group, $editor, $notify) {
            $reviewer = $this->createAccount->handle($attributes, $context, [$group], $editor, notify: false);

            if ($notify) {
                Mail::to($reviewer)->send(new ReviewerAccountCreated($context)->sentBy($editor)->answeredByContext());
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
