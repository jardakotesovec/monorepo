<?php

namespace Pkp\Core\Actions\Accounts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Invitations\SendInvitation;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\UserRegistered;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\NotificationOptOut;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;

/** Makes the account of somebody who registers themselves. */
final readonly class RegisterUser
{
    public function __construct(private AssignRole $assignRole, private SendInvitation $sendInvitation, private ApplicationDefinition $application) {}

    /**
     * @param  array<string, mixed>  $attributes  of the user
     * @param  Collection<int, UserGroup>  $groups  roles they asked for, all of them open to everybody
     * @param  bool  $wantsNews  agrees to mails about new issues and announcements
     * @return User disabled until the email address is confirmed, if the site wants this
     */
    public function handle(array $attributes, ?Context $context, Collection $groups, bool $wantsNews): User
    {
        return DB::transaction(function () use ($attributes, $context, $groups, $wantsNews) {
            $user = User::create([
                ...$attributes,
                ...config('pkp.validate_email')
                    ? ['disabled' => true, 'disabled_reason' => __('user.login.accountNotValidated', ['email' => $attributes['email']])]
                    : [],
            ]);

            if ($context !== null && $groups->isEmpty()) {
                $groups = UserGroup::query()->openToEverybody()
                    ->where('context_id', $context->id)->where('role_id', Role::Reader)
                    ->orderByDesc('is_default')->orderBy('user_group_id')->limit(1)->get();
            }

            foreach ($groups as $group) {
                $this->assignRole->handle($user, $group);
            }

            if (! $wantsNews) {
                NotificationOptOut::fromNews($user, $groups->load('context')->pluck('context')->push($context)->filter()->unique($this->application->context()->key));
            }

            if ($user->disabled) {
                $this->sendInvitation->handle(InvitationType::Registration, $context, $user, expires: now()->addDays(config('pkp.validate_email_days')));
            }

            UserRegistered::dispatch($user, $context);

            return $user;
        });
    }
}
