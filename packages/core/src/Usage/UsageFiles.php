<?php

namespace Pkp\Core\Usage;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\LocalFilesystemAdapter;
use Illuminate\Support\Facades\Storage;

/**
 * Where the usage statistics keep their files: one log a day, which is deleted
 * from `usageEventLogs` or `stage` once it is in the database.
 */
final class UsageFiles
{
    public const string ROOT = 'usageStats';

    private const string CURRENT = self::ROOT.'/usageEventLogs';

    /** Administrators put logs to be read again into "stage". Versions before 4 left those that failed in the last two. */
    private const array WAITING = [self::CURRENT, self::ROOT.'/stage', self::ROOT.'/processing', self::ROOT.'/dispatch'];

    private const string ARCHIVE = self::ROOT.'/archive';

    private const string REJECTED = self::ROOT.'/reject';

    public function today(): string
    {
        return self::CURRENT.'/usage_events_'.now()->format('Ymd').'.log';
    }

    /** @return array<string, string> path by the name of the log, the oldest first. Without that of today, which still grows */
    public function waiting(): array
    {
        return $this->logsIn(self::WAITING);
    }

    /** @return array<string, string> of a month, also those that were read before */
    public function ofMonth(string $month): array
    {
        return array_filter(
            [...$this->logsIn([self::ARCHIVE]), ...$this->waiting()],
            fn (string $name) => str_starts_with($name, "usage_events_$month"),
            ARRAY_FILTER_USE_KEY,
        );
    }

    /** @return CarbonImmutable|null null if this is not the name of a log */
    public static function dateOf(string $name): ?CarbonImmutable
    {
        return preg_match('/^usage_events_(\d{4})(\d\d)(\d\d)\.log$/D', $name, $date) === 1 && checkdate((int) $date[2], (int) $date[3], (int) $date[1])
            ? CarbonImmutable::create((int) $date[1], (int) $date[2], (int) $date[3])
            : null;
    }

    public function archive(string $path, bool $compress): void
    {
        $target = self::ARCHIVE.'/'.basename($path);

        if ($compress && ! str_ends_with($path, '.gz')) {
            $this->compress($path, "$target.gz");
            $this->disk()->delete([$path, $target]);
        } elseif ($path !== $target) {
            $this->disk()->move($path, $target);
        }
    }

    public function reject(string $path): void
    {
        $this->disk()->move($path, self::REJECTED.'/'.basename($path));
    }

    /** @return LocalFilesystemAdapter these files are read and written line by line */
    public function disk(): Filesystem
    {
        $disk = Storage::disk('local');

        return $disk instanceof LocalFilesystemAdapter ? $disk : throw new \LogicException('Usage statistics need files on this server.');
    }

    /**
     * @param  list<string>  $folders
     * @return array<string, string>
     */
    private function logsIn(array $folders): array
    {
        $logs = [];

        foreach ($folders as $folder) {
            foreach ($this->disk()->files($folder) as $path) {
                $name = basename($path, '.gz');

                if (self::dateOf($name)?->isBefore(today())) {
                    $logs[$name] = $path;
                }
            }
        }

        ksort($logs);

        return $logs;
    }

    private function compress(string $path, string $target): void
    {
        $this->disk()->makeDirectory(dirname($target));
        $from = fopen($this->disk()->path($path), 'rb');
        $to = gzopen($this->disk()->path($target), 'wb');
        stream_copy_to_stream($from, $to);
        fclose($from);
        gzclose($to);
    }
}
