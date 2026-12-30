<?php

namespace UsersXml\Import;

use Carbon\CarbonImmutable;
use Pkp\Core\Actions\Accounts\AssignRole;
use Pkp\Core\Actions\Accounts\SaveUserGroup;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Models\UserGroupMembership;

/** Gives people the roles that the file names, for the time it names. */
final readonly class Roles
{
    public function __construct(private AssignRole $assign, private SaveUserGroup $save) {}

    /** @param Element $element `user` */
    public function give(Element $element, Account $account, Session $session): void
    {
        foreach ($element->all('user_user_group') as $role) {
            $this->giveOne(
                $role->text('user_group_ref'),
                [$role->text('date_start'), $role->text('date_end')],
                match ($role->text('masthead')) {
                    null => null,
                    'true', '1' => true,
                    default => false,
                },
                $account->user,
                $session,
            );
        }

        // Up to 3.4 it is only a name.
        foreach ($element->all('user_group_ref') as $name) {
            $this->giveOne($name->value(), [null, null], null, $account->user, $session);
        }
    }

    /** @param array{string|null, string|null} $dates of the first day and of the end */
    private function giveOne(?string $name, array $dates, ?bool $masthead, User $user, Session $session): void
    {
        $group = $name === null ? null : $this->group($name, $session);

        if ($group === null) {
            $name === null || $session->unknownRoles[$name] = true;

            return;
        }

        $refuse = fn (string $reason, array $values = []) => $session->warning($reason, ['userGroup' => $name, 'username' => $user->username, ...$values]);
        $moments = [];

        foreach ($dates as $date) {
            $moments[] = $moment = $date === null ? null : Moment::parse($date);

            if ($date !== null && $moment === null) {
                $refuse('plugins.importexport.user.error.invalidRoleDate', ['date' => $date]);

                return;
            }
        }

        [$from, $until] = $moments;
        // Without a day it begins now, unless it is over: then nobody knows when it began.
        $beginsNow = $from === null && $until?->isFuture() !== false;
        $from = $beginsNow ? CarbonImmutable::now() : $from;

        if ($from !== null && $until !== null && $from >= $until) {
            $refuse('plugins.importexport.user.error.invalidRolePeriod');

            return;
        }

        if ($this->isHeld($user, $group, $from, $until, $beginsNow)) {
            return;
        }

        // What a site administrator does in the contexts is not for their managers to say.
        if (! $session->run->inConsole && $session->actor?->can('manageRoles', $user) === false) {
            $refuse('plugins.importexport.users.import.error.notAllowed');

            return;
        }

        try {
            $this->assign->forPeriod($user, $group, $from, $until, $masthead);
        } catch (StateConflict) {
            $refuse('plugins.importexport.user.error.roleOverlap');
        }
    }

    /** Whether the file says nothing new, so that it can be imported twice. */
    private function isHeld(User $user, UserGroup $group, ?CarbonImmutable $from, ?CarbonImmutable $until, bool $beginsNow): bool
    {
        return $user->memberships()->where('user_group_id', $group->id)->get()->contains(fn (UserGroupMembership $role) => $beginsNow
            ? $role->isActive() && ($until === null || $role->date_end === null || $role->date_end >= $until)
            : $role->date_start?->toDateTimeString() === $from?->toDateTimeString() && $role->date_end?->toDateTimeString() === $until?->toDateTimeString());
    }

    /** The role with this name in any language. If the context has none, it gets it as the file describes it. */
    private function group(string $name, Session $session): ?UserGroup
    {
        $group = $session->groups->first(fn (UserGroup $group) => in_array($name, $group->name->all(), true));
        $described = array_find($session->describedGroups, fn (Element $group) => in_array($name, $group->localized('name', $session->context->primary_locale), true));

        if ($group !== null || $described === null) {
            return $group;
        }

        $role = Role::tryFrom((int) $described->text('role_id'));

        if ($role === null || $role === Role::SiteAdmin) {
            return null;
        }

        $is = fn (string $element) => in_array($described->text($element), ['true', '1'], true);
        $group = $session->context->userGroups()->make();
        $group->setRelation('context', $session->context);
        $stages = explode(':', $described->text('stage_assignments') ?? '');

        $this->save->handle($group, [
            'role_id' => $role,
            'is_default' => false,
            'name' => $this->texts($described, 'name', $session),
            'abbreviation' => $this->texts($described, 'abbrev', $session),
            'permit_self_registration' => $is('permit_self_registration') && $role->allowsSelfRegistration(),
            'permit_metadata_edit' => $is('permit_metadata_edit'),
            // Not in files up to 3.4, where every role was listed but those of authors, reviewers and readers.
            'masthead' => $is('masthead'),
        ], array_values(array_filter($role->possibleStages(), fn (WorkflowStage $stage) => in_array((string) $stage->value, $stages, true))), $session->actor);
        $session->groups->push($group);
        $session->newGroups[$group->id] = $name;

        return $group;
    }

    /** @return array<string, string> also in the main language of the context */
    private function texts(Element $group, string $element, Session $session): array
    {
        $texts = $group->localized($element, $session->context->primary_locale);

        return $texts === [] ? [] : [$session->context->primary_locale => reset($texts), ...$texts];
    }
}
