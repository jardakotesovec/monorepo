<?php

namespace Pkp\Core\Auth;

use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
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

    /** Readers have no dashboard. They come from an address that somebody gave them, or from an account they had before. */
    public static function isDashboardOfOthers(string $address, User $user, ?Context $context): bool
    {
        return $context !== null
            && self::dashboard($user, $context) === null
            && preg_match('~/'.preg_quote($context->path, '~').'(/[\w@]+)?/dashboard([/?]|$)~', $address) === 1;
    }

    /** The list of submissions that somebody works with, or null for readers. */
    public static function dashboard(User $user, Context $context): ?string
    {
        $access = $user->accessIn($context);

        return match (true) {
            $access->isSiteAdmin, $access->hasRole(Role::Manager, Role::SectionEditor, Role::Assistant) => '/dashboard/editorial',
            // Not every application has reviews, but each can have roles of this level.
            $access->hasRole(Role::Reviewer) && WorkflowStage::reviews() !== [] => '/dashboard/reviewAssignments',
            $access->hasRole(Role::Author) => '/dashboard/mySubmissions',
            default => null,
        };
    }
}
