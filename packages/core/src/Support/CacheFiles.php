<?php

namespace Pkp\Core\Support;

use Symfony\Component\Finder\Finder;

/**
 * The cache in files forgets a value only when somebody asks for it again.
 * What was kept for one visitor, like the number of their requests, would stay
 * for ever.
 */
final class CacheFiles
{
    public function deleteExpired(): void
    {
        $directories = array_filter([config('cache.stores.file.path'), config('cache.stores.file.lock_path')], is_dir(...));

        foreach ($directories === [] ? [] : Finder::create()->files()->in($directories) as $file) {
            // The first ten characters are the time, see Illuminate\Cache\FileStore. The file can be gone by now.
            $expires = @file_get_contents($file->getPathname(), length: 10);

            if (is_string($expires) && ctype_digit($expires) && (int) $expires <= now()->getTimestamp()) {
                @unlink($file->getPathname());
            }
        }
    }
}
