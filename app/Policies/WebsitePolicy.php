<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\AnnouncementType;
use App\Models\Highlight;
use App\Models\Journal;
use App\Models\NavigationMenu;
use App\Models\NavigationMenuItem;
use App\Models\Site;
use App\Models\User;

/**
 * Base for what a journal and the site have alike. In a journal it needs one
 * permission, on the site one has to be its administrator.
 */
abstract class WebsitePolicy
{
    /** Ability of JournalPolicy. */
    protected string $permission = 'manageSettings';

    public function viewAny(User $user, Journal|Site $owner): bool
    {
        return $owner instanceof Journal ? $user->can($this->permission, $owner) : $user->isSiteAdmin();
    }

    public function create(User $user, Journal|Site $owner): bool
    {
        return $this->viewAny($user, $owner);
    }

    public function view(User $user, Announcement|AnnouncementType|Highlight|NavigationMenu|NavigationMenuItem $item): bool
    {
        return $this->viewAny($user, $item->owner());
    }

    public function update(User $user, Announcement|AnnouncementType|Highlight|NavigationMenu|NavigationMenuItem $item): bool
    {
        return $this->view($user, $item);
    }

    public function delete(User $user, Announcement|AnnouncementType|Highlight|NavigationMenu|NavigationMenuItem $item): bool
    {
        return $this->view($user, $item);
    }
}
