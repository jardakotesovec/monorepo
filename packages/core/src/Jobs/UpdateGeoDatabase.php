<?php

namespace Pkp\Core\Jobs;

use GeoIp2\Database\Reader;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Http;
use Pkp\Core\Usage\GeoDatabase;
use Pkp\Core\Usage\UsageFiles;

/** Gets the free database of DB-IP, which comes out every month. */
final class UpdateGeoDatabase implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 3600;

    public int $timeout = 900;

    /** @return list<object> */
    public function middleware(): array
    {
        return [new WithoutOverlapping()->dontRelease()->expireAfter($this->timeout)];
    }

    public function handle(UsageFiles $files): void
    {
        $disk = $files->disk();
        $disk->makeDirectory(UsageFiles::ROOT);
        $download = $disk->path(GeoDatabase::FILE.'.gz');
        $new = $disk->path(GeoDatabase::FILE.'.new');

        try {
            Http::timeout(600)->sink($download)
                ->get('https://download.db-ip.com/free/dbip-city-lite-'.now()->format('Y-m').'.mmdb.gz')->throw();

            $from = gzopen($download, 'rb');
            $to = fopen($new, 'wb');
            stream_copy_to_stream($from, $to);
            gzclose($from);
            fclose($to);

            // Throws if this is something else. The old one stays then.
            new Reader($new)->close();
            rename($new, $disk->path(GeoDatabase::FILE));
        } finally {
            @unlink($download);
            @unlink($new);
        }
    }
}
