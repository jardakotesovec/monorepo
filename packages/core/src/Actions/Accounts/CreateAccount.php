<?php

namespace Pkp\Core\Actions\Accounts;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Events\AccountCreated;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use SensitiveParameter;

/** Makes an account for somebody else. */
final readonly class CreateAccount
{
    public function __construct(private AssignRole $assignRole, private Audit $audit) {}

    /**
     * @param  array<string, mixed>  $attributes  of the user. Without a password the person has to choose one with a link by email
     * @param  iterable<UserGroup>  $groups
     * @param  User|null  $creator  null for a command. Then there is no email, as nobody would be its sender
     * @param  list<int>|null  $mastheadIds  the groups with which the person is listed in public; by default as each group says
     * @param  string|null  $passwordHash  a password as another installation encrypted it
     */
    public function handle(array $attributes, Context $context, iterable $groups, ?User $creator, bool $notify, #[SensitiveParameter] ?string $passwordHash = null, ?array $mastheadIds = null): User
    {
        return DB::transaction(function () use ($attributes, $context, $groups, $creator, $notify, $passwordHash, $mastheadIds) {
            $user = User::create([
                ...$attributes,
                'password' => $attributes['password'] ?? Str::random(60),
            ]);
            if ($passwordHash !== null) {
                // Setting it on the model would encrypt it again.
                User::query()->whereKey($user->id)->toBase()->update(['password' => $passwordHash]);
                $user->refresh();
            }

            $this->audit->record(AuditEvent::UserCreated, ['targetUserId' => $user->id]);

            foreach ($groups as $group) {
                $this->assignRole->handle($user, $group, masthead: $mastheadIds === null ? null : in_array($group->id, $mastheadIds, true));
            }

            if ($notify && $creator !== null) {
                AccountCreated::dispatch($user, $context, $creator);
            }

            return $user;
        });
    }
}
