<?php

namespace App\Installation;

use App\Models\InstalledVersion;
use Illuminate\Support\Facades\DB;

/** Keeps the history of installed versions, by which support can tell where a database comes from. */
final class ApplicationVersion
{
    /** Note that the database now belongs to the version of the code. Nothing happens if it already does. */
    public function record(): void
    {
        [$major, $minor, $revision, $build] = [...array_map(intval(...), explode('.', config('ojs.version'))), 0, 0, 0];
        $version = ['major' => $major, 'minor' => $minor, 'revision' => $revision, 'build' => $build];

        if (InstalledVersion::current()?->only(array_keys($version)) === $version) {
            return;
        }

        DB::transaction(function () use ($version) {
            InstalledVersion::query()->ofApplication()->update(['current' => false]);
            InstalledVersion::query()->updateOrCreate(
                ['product_type' => 'core', 'product' => 'ojs2', ...$version],
                ['current' => true],
            );
        });
    }
}
