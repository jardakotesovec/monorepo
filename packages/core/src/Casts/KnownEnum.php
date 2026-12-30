<?php

namespace Pkp\Core\Casts;

use BackedEnum;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * An enum for a column that can hold numbers nobody knows any more, e.g. in a
 * log that is many years old. Those read as null and stay as they are.
 *
 * @implements CastsAttributes<BackedEnum, BackedEnum|int>
 */
final readonly class KnownEnum implements CastsAttributes
{
    /** @param class-string<BackedEnum> $enum */
    public function __construct(private string $enum) {}

    public function get(Model $model, string $key, mixed $value, array $attributes): ?BackedEnum
    {
        return $value === null ? null : $this->enum::tryFrom((int) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): int|string|null
    {
        return $value instanceof BackedEnum ? $value->value : $value;
    }
}
