<?php

namespace Pkp\Core\Support;

use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Behind /up, for monitoring: the site can only work with its database and its files. */
final readonly class HealthCheck
{
    public function __construct(private FilesystemManager $files) {}

    /** @throws \Throwable if the site cannot work */
    public function handle(): void
    {
        DB::select('select 1');

        foreach (['local', 'public'] as $disk) {
            if (! is_writable($this->files->disk($disk)->path(''))) {
                throw new RuntimeException("The directory of the disk [$disk] is not writable.");
            }
        }
    }
}
