<?php

namespace Pkp\Core\Installation;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\InstalledVersion;

/** Keeps the history of installed versions, by which support can tell where a database comes from. */
final class ApplicationVersion
{
    /** Whether the database belongs to the version of the code. */
    public function isRecorded(): bool
    {
        return InstalledVersion::current()?->only(array_keys($this->ofCode())) === $this->ofCode();
    }

    /** Note that the database now belongs to the version of the code. Nothing happens if it already does. */
    public function record(): void
    {
        if ($this->isRecorded()) {
            return;
        }

        DB::transaction(function () {
            InstalledVersion::query()->ofApplication()->update(['current' => false]);
            InstalledVersion::query()->updateOrCreate(
                ['product_type' => 'core', 'product' => ApplicationDefinition::current()->product(), ...$this->ofCode()],
                ['current' => true],
            );
        });
    }

    /** @return array{major: int, minor: int, revision: int, build: int} */
    private function ofCode(): array
    {
        [$major, $minor, $revision, $build] = [...array_map(intval(...), explode('.', config('pkp.version'))), 0, 0, 0];

        return ['major' => $major, 'minor' => $minor, 'revision' => $revision, 'build' => $build];
    }
}
