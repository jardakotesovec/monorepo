<?php

namespace Pkp\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use Pkp\Core\Publications\RorDump;
use Pkp\Core\Publications\RorRegistry;
use RuntimeException;

/**
 * Gets all organisations of the Research Organization Registry, for the search
 * in affiliations and funders. ROR puts out a new file about once a month. What
 * is wrong with it is among the failed jobs.
 */
final class UpdateRorOrganizations implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** Always leads to the newest version. */
    private const string RECORD = 'https://zenodo.org/api/records/6347574';

    public int $tries = 3;

    public int $backoff = 3600;

    public int $timeout = 1800;

    public int $uniqueFor = 7200;

    /** @return list<object> */
    public function middleware(): array
    {
        return [new WithoutOverlapping()->dontRelease()->expireAfter($this->timeout)];
    }

    public function handle(RorRegistry $registry): void
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('temp');
        $path = $disk->path('temp/ror-'.Str::random(20).'.zip');

        try {
            $this->download($path);
            self::import($registry, $path);
        } finally {
            @unlink($path);
        }
    }

    /** @return int how many organisations there are */
    public static function import(RorRegistry $registry, string $path): int
    {
        $count = LazyCollection::make(fn () => new RorDump($path)->records())->chunk(500)->sum(fn (LazyCollection $records) => $registry->save($records->values()->all()));

        return $count > 0 ? $count : throw new RuntimeException(__('admin.scheduledTask.UpdateRorRegistryDataset.error.noRecordsProcessed'));
    }

    private function download(string $path): void
    {
        $file = Http::acceptJson()->timeout(30)->get(self::RECORD)->throw()->json('files.0');
        $url = $file['links']['self'] ?? null;
        [$algorithm, $checksum] = [...explode(':', $file['checksum'] ?? '', 2), ''];

        if (! is_string($url) || ! str_starts_with($url, 'https://zenodo.org/')) {
            throw new RuntimeException(__('admin.scheduledTask.UpdateRorRegistryDataset.error.noDownloadFile'));
        }

        if (! in_array($algorithm, ['md5', 'sha256'], true)) {
            throw new RuntimeException(__('admin.scheduledTask.UpdateRorRegistryDataset.error.checksumAlgorithm'));
        }

        Http::connectTimeout(30)->timeout(900)->sink($path)->get($url)->throw();
        $actual = (string) hash_file($algorithm, $path);

        if (! hash_equals($checksum, $actual)) {
            throw new RuntimeException(__('admin.scheduledTask.UpdateRorRegistryDataset.error.checksum', ['expected' => $checksum, 'actual' => $actual]));
        }
    }
}
