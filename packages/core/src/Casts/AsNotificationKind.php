<?php

namespace Pkp\Core\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Pkp\Core\Notifications\NotificationKind;
use Pkp\Core\Notifications\NotificationTypes;

/**
 * Null for numbers that nobody knows any more, or whose plugin is gone. They stay as they are.
 *
 * @implements CastsAttributes<NotificationKind, NotificationKind|int>
 */
final readonly class AsNotificationKind implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?NotificationKind
    {
        return $value === null ? null : app(NotificationTypes::class)->find((int) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): int|string|null
    {
        return $value instanceof NotificationKind ? $value->value : $value;
    }
}
