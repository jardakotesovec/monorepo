<?php

namespace Pkp\Core\Notifications;

use BackedEnum;
use Pkp\Core\Enums\NotificationCategory;

/**
 * What a notification is about: a case of NotificationType, or of an enum of a plugin, made known with
 * Plugin::addNotifications(). The value is a number that nobody else uses.
 */
interface NotificationKind extends BackedEnum
{
    /** Where users find it among the notifications that they can turn off. Null if they cannot. */
    public function category(): ?NotificationCategory;

    /** Does it appear in the application? The others are only sent by email. */
    public function isListed(): bool;

    /** Key of the text in the application. It can use the {$title} of the submission. */
    public function message(): string;

    /** What the user turns on and off, translated. */
    public function label(): string;
}
