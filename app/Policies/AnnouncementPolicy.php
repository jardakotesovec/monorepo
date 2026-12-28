<?php

namespace App\Policies;

final class AnnouncementPolicy extends WebsitePolicy
{
    protected string $permission = 'manageAnnouncements';
}
