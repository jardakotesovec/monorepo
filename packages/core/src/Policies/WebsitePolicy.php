<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\AnnouncementType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Highlight;
use Pkp\Core\Models\NavigationMenu;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

/**
 * Base for what a context and the site have alike. In a context it needs one
 * permission, on the site one has to be its administrator.
 */
abstract class WebsitePolicy
{
    /** Ability of ContextPolicy. */
    protected string $permission = 'manageSettings';

    public function viewAny(User $user, Context|Site $owner): bool
    {
        return $owner instanceof Context ? $user->can($this->permission, $owner) : $user->isSiteAdmin();
    }

    public function create(User $user, Context|Site $owner): bool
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
