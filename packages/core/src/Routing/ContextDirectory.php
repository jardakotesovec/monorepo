<?php

namespace Pkp\Core\Routing;

use Illuminate\Support\Str;
use Pkp\Core\Models\Context;
use Pkp\Core\Support\SharedCache;

/**
 * What has to be known of the contexts before a route is chosen: their paths,
 * languages and addresses. The first two are in the cache until a context is saved.
 */
final readonly class ContextDirectory
{
    private const string CACHE_KEY = 'journal-languages';

    public function __construct(private SharedCache $cache) {}

    /** @return list<string>|null the languages of the context's website, the primary one first; null if there is no such context */
    public function locales(string $path): ?array
    {
        return $this->all()[$path] ?? null;
    }

    /** The context's own address, e.g. https://context.example.org */
    public function url(string $path): ?string
    {
        return config('pkp.journal_urls')[$path] ?? null;
    }

    /** The path of the context that has this address to itself. */
    public function pathForHost(string $host): ?string
    {
        $path = array_find_key(config('pkp.journal_urls'), fn (string $url) => Str::lower(parse_url($url, PHP_URL_HOST)) === $host);

        return $path !== null && isset($this->all()[$path]) ? $path : null;
    }

    public function forget(): void
    {
        $this->cache->forget(self::CACHE_KEY);
    }

    /** @return array<string, list<string>> */
    private function all(): array
    {
        return $this->cache->remember(self::CACHE_KEY, fn () => Context::all()
            ->mapWithKeys(fn (Context $context) => [$context->path => $context->locales()])
            ->all());
    }
}
