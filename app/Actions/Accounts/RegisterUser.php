<?php

namespace App\Actions\Accounts;

use App\Actions\Invitations\SendInvitation;
use App\Enums\InvitationType;
use App\Enums\Role;
use App\Events\UserRegistered;
use App\Models\Journal;
use App\Models\NotificationOptOut;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Makes the account of somebody who registers themselves. */
final readonly class RegisterUser
{
    public function __construct(private AssignRole $assignRole, private SendInvitation $sendInvitation) {}

    /**
     * @param  array<string, mixed>  $attributes  of the user
     * @param  Collection<int, UserGroup>  $groups  roles they asked for, all of them open to everybody
     * @param  bool  $wantsNews  agrees to mails about new issues and announcements
     * @return User disabled until the email address is confirmed, if the site wants this
     */
    public function handle(array $attributes, ?Journal $journal, Collection $groups, bool $wantsNews): User
    {
        return DB::transaction(function () use ($attributes, $journal, $groups, $wantsNews) {
            $user = User::create([
                ...$attributes,
                ...config('ojs.validate_email')
                    ? ['disabled' => true, 'disabled_reason' => __('user.login.accountNotValidated', ['email' => $attributes['email']])]
                    : [],
            ]);

            if ($journal !== null && $groups->isEmpty()) {
                $groups = UserGroup::query()->openToEverybody()
                    ->where('context_id', $journal->id)->where('role_id', Role::Reader)
                    ->orderByDesc('is_default')->orderBy('user_group_id')->limit(1)->get();
            }

            foreach ($groups as $group) {
                $this->assignRole->handle($user, $group);
            }

            if (! $wantsNews) {
                NotificationOptOut::fromNews($user, $groups->load('journal')->pluck('journal')->push($journal)->filter()->unique('journal_id'));
            }

            if ($user->disabled) {
                $this->sendInvitation->handle(InvitationType::Registration, $journal, $user, expires: now()->addDays(config('ojs.validate_email_days')));
            }

            UserRegistered::dispatch($user, $journal);

            return $user;
        });
    }
}
