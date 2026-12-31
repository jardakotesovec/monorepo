<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\UserGroup;

/** What somebody can register for. */
final class RegistrationOffer
{
    /** A context can be closed to new users. The site is closed if all of its contexts are. */
    public static function isOpen(?Context $context): bool
    {
        return $context === null
            ? Context::query()->acceptsRegistrations()->exists()
            : $context->enabled && ! $context->disable_user_reg;
    }

    /**
     * Roles to choose from, with their context. In a context everybody becomes a
     * reader, so only the roles of reviewers are a choice. The contexts are in the order of the site.
     *
     * @return Collection<int, UserGroup>
     */
    public static function groups(?Context $context): Collection
    {
        return UserGroup::query()->openToEverybody()
            ->whereIn('role_id', $context === null ? [Role::Reader, Role::Reviewer] : [Role::Reviewer])
            ->when($context, fn (Builder $query) => $query->where('context_id', $context->id))
            ->with('context')
            ->orderByDesc('role_id')->orderBy('user_group_id')
            ->get()
            ->sortBy(fn (UserGroup $group) => [$group->context->seq, $group->context_id])->values();
    }

    /** The one that people have to agree to when they register with this context. */
    public static function hasPrivacyStatement(Context $context): bool
    {
        return ! $context->privacy_statement->isEmpty()
            || (config('pkp.sitewide_privacy_statement') && ! Site::current()->privacy_statement->isEmpty());
    }
}
