<?php

namespace Pkp\Core\Installation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDOException;
use Pkp\Core\Support\SystemInformation;

/** What the server has to offer before an installation makes sense. */
final class Requirements
{
    /** The nightly tests in .github/workflows run on them. */
    private const array OLDEST_DATABASES = ['PostgreSQL' => '13', 'MySQL' => '8.0', 'MariaDB' => '10.6'];

    /**
     * @return list<string> what is missing
     *
     * @throws PDOException if the database cannot be reached
     */
    public function missing(): array
    {
        $files = config('filesystems.disks.local.root');

        // Before it is made there.
        if ($this->canVisitorsOpen($files)) {
            return ["The directory for uploads (FILES_DIR) has to be a full path outside of the document root, not $files."];
        }

        $driver = DB::connection()->getConfig('driver') === 'pgsql' ? 'pdo_pgsql' : 'pdo_mysql';
        $redis = in_array('redis', [config('cache.default'), config('queue.default'), config('session.driver')], true) ? ['redis'] : [];
        $extensions = array_filter([...SystemInformation::REQUIRED_EXTENSIONS, $driver, ...$redis], fn (string $name) => ! extension_loaded($name));
        $directories = array_filter(
            [storage_path(), base_path('bootstrap/cache'), $files, config('filesystems.disks.public.root')],
            fn (string $path) => ! $this->isWritable($path),
        );

        $missing = [
            ...(blank(config('app.key')) ? ['There is no APP_KEY. Run php artisan key:generate.'] : []),
            ...array_map(fn (string $name) => "The PHP extension $name is missing.", array_values($extensions)),
            ...array_map(fn (string $path) => "The directory $path is not writable.", array_values(array_unique($directories))),
        ];

        // It cannot be asked without its extension.
        return $missing ?: $this->oldDatabase();
    }

    /** @return list<string> */
    private function oldDatabase(): array
    {
        [$name, $version] = [DB::connection()->getDriverTitle(), DB::connection()->getServerVersion()];
        $oldest = self::OLDEST_DATABASES[$name];

        return version_compare($version, $oldest, '<') ? ["The database is $name $version, but $oldest or later is needed."] : [];
    }

    /** Without a full path it would be in public/ whenever a web server asks for it. */
    private function canVisitorsOpen(string $path): bool
    {
        $isFull = str_starts_with($path, '/') || preg_match('~^[A-Za-z]:[\\\\/]~', $path);

        return ! $isFull || Str::startsWith((realpath($path) ?: $path).'/', [public_path().'/', realpath(public_path()).'/']);
    }

    private function isWritable(string $path): bool
    {
        return is_dir($path) ? is_writable($path) : @mkdir($path, 0755, true);
    }
}
