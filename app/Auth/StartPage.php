<?php

namespace App\Auth;

use App\Enums\Role;
use App\Models\Journal;
use App\Models\Site;
use App\Models\User;

/** Where somebody goes after signing in, if they were not on their way to another page. */
final class StartPage
{
    public static function of(User $user, ?Journal $journal): string
    {
        // Somebody who signs in on the page of the site works in its journal, if there is one that stands for it.
        $journal ??= Site::current()->landingJournal();

        return $journal === null ? url('/') : url($journal->path.self::dashboard($user, $journal));
    }

    /** The list of submissions that somebody works with, or null for readers. */
    public static function dashboard(User $user, Journal $journal): ?string
    {
        $access = $user->accessIn($journal);

        return match (true) {
            $access->isSiteAdmin, $access->hasRole(Role::Manager, Role::SectionEditor, Role::Assistant) => '/dashboard/editorial',
            $access->hasRole(Role::Reviewer) => '/dashboard/reviewAssignments',
            $access->hasRole(Role::Author) => '/dashboard/mySubmissions',
            default => null,
        };
    }
}
