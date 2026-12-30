<?php

namespace Pkp\Core\Auth;

use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

/** Where somebody goes after signing in, if they were not on their way to another page. */
final class StartPage
{
    public static function of(User $user, ?Context $context): string
    {
        // Somebody who signs in on the page of the site works in its context, if there is one that stands for it.
        $context ??= Site::current()->landingContext();

        return $context === null ? url('/') : url($context->path.self::dashboard($user, $context));
    }

    /** The list of submissions that somebody works with, or null for readers. */
    public static function dashboard(User $user, Context $context): ?string
    {
        $access = $user->accessIn($context);

        return match (true) {
            $access->isSiteAdmin, $access->hasRole(Role::Manager, Role::SectionEditor, Role::Assistant) => '/dashboard/editorial',
            $access->hasRole(Role::Reviewer) => '/dashboard/reviewAssignments',
            $access->hasRole(Role::Author) => '/dashboard/mySubmissions',
            default => null,
        };
    }
}
