<?php

namespace App\Reports;

use App\Access\JournalPermission;
use App\Extensions\Contracts\Report;
use App\Fields\Field;
use App\Localization\CountryNames;
use App\Models\Journal;
use App\Models\User;
use App\Models\UserGroup;
use App\Models\UserGroupMembership;
use App\Support\Html;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** The people of a journal with their addresses and roles. */
final class UserReport implements Report
{
    public function name(): string
    {
        return 'users';
    }

    public function title(): string
    {
        return __('manager.statistics.reports.users');
    }

    public function description(): string
    {
        return __('manager.statistics.reports.users.description');
    }

    /** It has the addresses of everybody. */
    public function permission(): JournalPermission
    {
        return JournalPermission::ManageUsers;
    }

    public function options(Journal $journal, User $user): array
    {
        $groups = self::groups($journal);

        return [
            Field::list('userGroupIds')->rules('required')->default($groups->modelKeys())
                ->options($groups->mapWithKeys(fn (UserGroup $group) => [$group->id => (string) $group->name])->all())
                ->label('user.group')->description('manager.export.usersToCsv.description'),
        ];
    }

    /** Everybody who can sign in and has one of these roles now, with all roles they have now. */
    public function rows(ReportRequest $request): Generator
    {
        $groups = self::groups($request->journal);
        $chosen = array_map(intval(...), $request->option('userGroupIds'));

        yield [
            __('common.id'), __('user.givenName'), __('user.familyName'), __('user.email'), __('user.phone'), __('common.country'),
            __('common.mailingAddress'), __('user.dateRegistered'),
            ...$groups->map(fn (UserGroup $group) => (string) $group->name),
        ];

        $users = User::query()
            ->whereHas('memberships', fn (Builder $query) => $query->active()->whereIn('user_group_id', $chosen))
            ->where('disabled', 0)
            ->with(['memberships' => fn ($query) => $query->active()]);

        foreach ($users->lazyById(200, 'user_id') as $user) {
            $own = $user->memberships->map(fn (UserGroupMembership $membership) => $membership->user_group_id);

            yield [
                $user->id, $user->given_name->best(), $user->family_name->best(), $user->email, $user->phone,
                $user->country === null ? null : CountryNames::all()[$user->country] ?? $user->country,
                Html::text($user->mailing_address), $user->date_registered,
                ...$groups->map(fn (UserGroup $group) => __($own->contains($group->id) ? 'common.yes' : 'common.no')),
            ];
        }
    }

    /** @return Collection<int, UserGroup> */
    private static function groups(Journal $journal): Collection
    {
        return $journal->userGroups()->orderBy('role_id')->orderBy('user_group_id')->get();
    }
}
