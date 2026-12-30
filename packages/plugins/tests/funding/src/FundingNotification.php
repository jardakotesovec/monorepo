<?php

namespace Funding;

use Pkp\Core\Enums\NotificationCategory;
use Pkp\Core\Notifications\NotificationKind;

/** The numbers are in the database and have to differ from those of the application and of other plugins. */
enum FundingNotification: int implements NotificationKind
{
    case ReportDue = 0x46550001;
    case GrantConfirmed = 0x46550002;

    public function category(): NotificationCategory
    {
        return NotificationCategory::Submissions;
    }

    public function isListed(): bool
    {
        return true;
    }

    public function message(): string
    {
        return match ($this) {
            self::ReportDue => 'plugins.funding.notification.reportDue',
            self::GrantConfirmed => 'plugins.funding.notification.grantConfirmed',
        };
    }

    public function label(): string
    {
        return __($this->message().'.label');
    }
}
