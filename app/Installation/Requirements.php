<?php

namespace App\Installation;

use App\Support\SystemInformation;
use Illuminate\Support\Facades\DB;

/** What the server has to offer before an installation makes sense. */
final class Requirements
{
    /** @return list<string> what is missing */
    public function missing(): array
    {
        $driver = DB::connection()->getConfig('driver') === 'pgsql' ? 'pdo_pgsql' : 'pdo_mysql';
        $extensions = array_filter([...SystemInformation::REQUIRED_EXTENSIONS, $driver], fn (string $name) => ! extension_loaded($name));
        $directories = array_filter(
            [storage_path(), base_path('bootstrap/cache'), config('filesystems.disks.local.root'), config('filesystems.disks.public.root')],
            fn (string $path) => ! $this->isWritable($path),
        );

        return [
            ...(blank(config('app.key')) ? ['There is no APP_KEY. Run php artisan key:generate.'] : []),
            ...array_map(fn (string $name) => "The PHP extension $name is missing.", array_values($extensions)),
            ...array_map(fn (string $path) => "The directory $path is not writable.", array_values(array_unique($directories))),
        ];
    }

    private function isWritable(string $path): bool
    {
        return is_dir($path) ? is_writable($path) : @mkdir($path, 0755, true);
    }
}
