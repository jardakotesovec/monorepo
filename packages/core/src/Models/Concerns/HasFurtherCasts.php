<?php

namespace Pkp\Core\Models\Concerns;

/**
 * The casts of columns that only one application has, in a table that it shares with others. An application says them in
 * ApplicationDefinition::casts().
 */
trait HasFurtherCasts
{
    /** @var array<class-string, array<string, string>> */
    private static array $furtherCasts = [];

    /** @param array<string, string> $casts as in casts(). For a service provider. */
    public static function addCasts(array $casts): void
    {
        self::$furtherCasts[static::class] = [...self::$furtherCasts[static::class] ?? [], ...$casts];
    }

    public function initializeHasFurtherCasts(): void
    {
        $this->mergeCasts(self::$furtherCasts[static::class] ?? []);
    }
}
