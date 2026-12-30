<?php

namespace Pkp\Core\Enums;

/** Way of notification that a user can turn off, stored in notification_subscription_settings.setting_name. */
enum NotificationChannel: string
{
    /** Turns off the notification altogether, the email included. */
    case Any = 'blocked_notification';
    case Email = 'blocked_emailed_notification';
}
