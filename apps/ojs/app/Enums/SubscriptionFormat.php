<?php

namespace App\Enums;

/** What a subscriber gets, stored in subscription_types.format. */
enum SubscriptionFormat: int
{
    case Online = 1;
    case Print = 16;
    case PrintAndOnline = 17;

    public function label(): string
    {
        return __(match ($this) {
            self::Online => 'subscriptionTypes.format.online',
            self::Print => 'subscriptionTypes.format.print',
            self::PrintAndOnline => 'subscriptionTypes.format.printOnline',
        });
    }

    public function includesOnlineAccess(): bool
    {
        return $this !== self::Print;
    }

    /** @return list<self> */
    public static function withOnlineAccess(): array
    {
        return array_values(array_filter(self::cases(), fn (self $format) => $format->includesOnlineAccess()));
    }
}
