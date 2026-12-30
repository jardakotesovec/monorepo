<?php

namespace Pkp\Core\Actions\Publications;

use Pkp\Core\Actions\Files\CopyFileToVersion;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\VariantGroup;

/** Gives a new version media, JATS and full text of its own. What readers get is copied by the application. */
final readonly class CopyVersionFiles
{
    public function __construct(private CopyFileToVersion $copyFile) {}

    public function handle(Publication $source, Publication $version): void
    {
        $groups = [];

        foreach ($source->files()->orderBy('submission_file_id')->get() as $file) {
            $copy = $this->copyFile->handle($file, $version);

            if ($file->variant_group_id !== null) {
                $groups[$file->variant_group_id] ??= VariantGroup::create()->id;
                $copy->update(['variant_group_id' => $groups[$file->variant_group_id]]);
            }
        }
    }
}
