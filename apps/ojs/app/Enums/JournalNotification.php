<?php

namespace App\Enums;

use Pkp\Core\Enums\NotificationCategory;
use Pkp\Core\Notifications\NotificationKind;

/** What journals tell their readers beside the news of the core. */
enum JournalNotification: int implements NotificationKind
{
    case IssuePublished = 0x10000015;
    case OpenAccess = 0x300000B;

    public function category(): NotificationCategory
    {
        return NotificationCategory::Readers;
    }

    public function isListed(): bool
    {
        return false;
    }

    public function message(): string
    {
        return match ($this) {
            self::IssuePublished => 'notification.type.issuePublished',
            self::OpenAccess => 'notification.type.openAccess',
        };
    }

    public function label(): string
    {
        return __($this->message());
    }
}
