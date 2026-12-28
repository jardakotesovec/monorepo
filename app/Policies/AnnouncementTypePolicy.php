<?php

namespace App\Policies;

final class AnnouncementTypePolicy extends WebsitePolicy
{
    protected string $permission = 'manageAnnouncements';
}
