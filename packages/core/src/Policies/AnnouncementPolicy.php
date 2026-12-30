<?php

namespace Pkp\Core\Policies;

final class AnnouncementPolicy extends WebsitePolicy
{
    protected string $permission = 'manageAnnouncements';
}
