<?php

namespace Pkp\Core\Enums;

use Pkp\Core\Notifications\NotificationKind;

/** How a user gets to know about something. The names are those in the API. */
enum NotificationDelivery: string
{
    case None = 'none';
    case App = 'app';
    case Email = 'email';
    case AppAndEmail = 'appAndEmail';

    /** @return list<self> what users can choose for a kind of notification, the default last */
    public static function choicesFor(NotificationKind $type): array
    {
        return $type->isListed() ? [self::None, self::App, self::AppAndEmail] : [self::None, self::Email];
    }

    public function hasApp(): bool
    {
        return $this === self::App || $this === self::AppAndEmail;
    }

    public function hasEmail(): bool
    {
        return $this === self::Email || $this === self::AppAndEmail;
    }
}
