<?php

namespace Pkp\Core\Support;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Connection;
use Illuminate\Support\Str;

/**
 * Keeps what was read from the database until it changes there, for all
 * requests, and in memory for the present one.
 *
 * Another request can read the old rows while a transaction is not finished, and
 * write them to the cache after it is. So the entries belong to a version, which
 * is replaced after the commit: what was read before it is never asked for again.
 */
final class SharedCache
{
    /** Entries of former versions are never asked for, so they have to go by themselves. */
    private const int A_DAY = 86400;

    /** @var array<string, mixed> */
    private array $values = [];

    /** @var array<string, int> how often it changed in transactions that are not finished. Nobody else may see that yet */
    private array $changes = [];

    public function __construct(private readonly Repository $cache, private readonly Connection $database) {}

    /**
     * @template T of array
     *
     * @param  callable(): T  $read
     * @return T
     */
    public function remember(string $key, callable $read): array
    {
        return $this->values[$key] ??= ($this->changes[$key] ?? 0) > 0 ? $read() : $this->shared($key, $read);
    }

    /** To be called after the rows were changed, inside of the transaction or after it. */
    public function forget(string $key): void
    {
        unset($this->values[$key]);
        $this->changes[$key] = ($this->changes[$key] ?? 0) + 1;

        $this->database->afterRollBack(fn () => $this->finish($key));
        $this->database->afterCommit(function () use ($key) {
            $this->finish($key);
            $this->cache->forever($this->versionKey($key), $this->newVersion());
        });
    }

    private function finish(string $key): void
    {
        unset($this->values[$key]);
        $this->changes[$key]--;
    }

    private function shared(string $key, callable $read): array
    {
        // Has to be known before the database is read.
        $version = $this->cache->rememberForever($this->versionKey($key), $this->newVersion(...));

        return $this->cache->remember("$key:$version", self::A_DAY, $read(...));
    }

    private function versionKey(string $key): string
    {
        return "$key:version";
    }

    private function newVersion(): string
    {
        return Str::random(16);
    }
}
