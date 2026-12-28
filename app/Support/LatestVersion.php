<?php

namespace App\Support;

use App\Models\Site;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\Factory;

/**
 * The newest version that PKP has published. Asked once a day in the background
 * (ojs:updates:check), so no page ever waits for the answer.
 */
final readonly class LatestVersion
{
    private const string CACHE_KEY = 'latest-version';

    public function __construct(private Factory $http, private Repository $cache) {}

    /** @return array{version: string, releaseDate: string, info: string}|null null if nobody has asked yet */
    public function get(): ?array
    {
        return $this->cache->get(self::CACHE_KEY);
    }

    public function isNewer(): bool
    {
        $latest = $this->get();

        return $latest !== null && version_compare($latest['version'], $this->comparable(config('ojs.version')), '>');
    }

    public function refresh(): void
    {
        $xml = $this->http->timeout(10)->get(config('ojs.updates.url'), $this->identity())->throw()->body();
        $version = simplexml_load_string($xml, options: LIBXML_NONET | LIBXML_NOERROR);

        if ($version !== false && preg_match('/^\d+(\.\d+){1,3}$/', (string) $version->release)) {
            $this->cache->put(self::CACHE_KEY, [
                'version' => $this->comparable((string) $version->release),
                'releaseDate' => (string) $version->date,
                'info' => (string) $version->info,
            ], now()->addDays(30));
        }
    }

    /**
     * Lets PKP count the installations, and find their articles.
     *
     * @return array<string, string>
     */
    private function identity(): array
    {
        return config('ojs.updates.identify')
            ? ['id' => (string) Site::current()->unique_site_id, 'oai' => rtrim(config('app.url'), '/').'/index/oai']
            : [];
    }

    /** Four parts, as "4.0.0" would otherwise be older than "4.0.0.0". */
    private function comparable(string $version): string
    {
        return implode('.', array_pad(explode('.', $version), 4, '0'));
    }
}
