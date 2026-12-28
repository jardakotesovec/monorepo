<?php

namespace App\Routing;

use App\Models\Journal;
use App\Support\SharedCache;
use Illuminate\Support\Str;

/**
 * What has to be known of the journals before a route is chosen: their paths,
 * languages and addresses. The first two are in the cache until a journal is saved.
 */
final readonly class JournalDirectory
{
    private const string CACHE_KEY = 'journal-languages';

    public function __construct(private SharedCache $cache) {}

    /** @return list<string>|null the languages of the journal's website, the primary one first; null if there is no such journal */
    public function locales(string $path): ?array
    {
        return $this->all()[$path] ?? null;
    }

    /** The journal's own address, e.g. https://journal.example.org */
    public function url(string $path): ?string
    {
        return config('ojs.journal_urls')[$path] ?? null;
    }

    /** The path of the journal that has this address to itself. */
    public function pathForHost(string $host): ?string
    {
        $path = array_find_key(config('ojs.journal_urls'), fn (string $url) => Str::lower(parse_url($url, PHP_URL_HOST)) === $host);

        return $path !== null && isset($this->all()[$path]) ? $path : null;
    }

    public function forget(): void
    {
        $this->cache->forget(self::CACHE_KEY);
    }

    /** @return array<string, list<string>> */
    private function all(): array
    {
        return $this->cache->remember(self::CACHE_KEY, fn () => Journal::all()
            ->mapWithKeys(fn (Journal $journal) => [$journal->path => $journal->locales()])
            ->all());
    }
}
