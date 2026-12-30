<?php

namespace Pkp\Core\ImportExport;

use Illuminate\Contracts\Cache\Repository;
use Pkp\Core\Models\ToolRun;

/**
 * How far a run is. It is kept in the cache, because what an import writes to
 * the database is not to be seen before it is over. It also shows that the
 * worker is still alive.
 */
final class Progress
{
    /** Longer than any single record should take, and shorter than the queue waits before it tries again. */
    private const int ALIVE_SECONDS = 540;

    private float $written = 0;

    public function __construct(private readonly Repository $cache) {}

    public function set(ToolRun $run, int $done, ?int $total): void
    {
        // Every record of a large file would be too often.
        if (microtime(true) - $this->written < 1 && $done !== 0 && $done !== $total) {
            return;
        }

        $this->written = microtime(true);
        $this->cache->put($this->key($run->id), ['done' => $done, 'total' => $total], self::ALIVE_SECONDS);
    }

    /** @return array{done: int, total: int|null}|null null if nobody is working on it */
    public function of(ToolRun $run): ?array
    {
        return $this->cache->get($this->key($run->id));
    }

    public function forget(ToolRun $run): void
    {
        $this->cache->forget($this->key($run->id));
    }

    private function key(int $id): string
    {
        return "tool-run:$id";
    }
}
