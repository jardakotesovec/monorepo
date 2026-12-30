<?php

namespace Pkp\Core\Policies;

final class AnnouncementTypePolicy extends WebsitePolicy
{
    protected string $permission = 'manageAnnouncements';
}
