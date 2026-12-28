<?php

namespace App\Queries;

use App\Enums\Role;
use App\Models\Journal;
use App\Models\Site;
use App\Models\UserGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** What somebody can register for. */
final class RegistrationOffer
{
    /** A journal can be closed to new users. The site is closed if all of its journals are. */
    public static function isOpen(?Journal $journal): bool
    {
        return $journal === null
            ? Journal::query()->acceptsRegistrations()->exists()
            : $journal->enabled && ! $journal->disable_user_reg;
    }

    /**
     * Roles to choose from, with their journal. In a journal everybody becomes a
     * reader, so only the roles of reviewers are a choice.
     *
     * @return Collection<int, UserGroup>
     */
    public static function groups(?Journal $journal): Collection
    {
        return UserGroup::query()->openToEverybody()
            ->whereIn('role_id', $journal === null ? [Role::Reader, Role::Reviewer] : [Role::Reviewer])
            ->when($journal, fn (Builder $query) => $query->where('context_id', $journal->id))
            ->with('journal')
            ->orderByDesc('role_id')->orderBy('user_group_id')
            ->get();
    }

    /** The one that people have to agree to when they register with this journal. */
    public static function hasPrivacyStatement(Journal $journal): bool
    {
        return ! $journal->privacy_statement->isEmpty()
            || (config('ojs.sitewide_privacy_statement') && ! Site::current()->privacy_statement->isEmpty());
    }
}
