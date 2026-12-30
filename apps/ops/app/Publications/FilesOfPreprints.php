<?php

namespace App\Publications;

use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\WorkFile;
use Pkp\Core\Publications\WorkFiles;
use Pkp\Galleys\Galley;

/** The galleys of a preprint, unless they are on another site. Everybody can read them. */
final class FilesOfPreprints implements WorkFiles
{
    public function of(Publication $preprint): array
    {
        return $preprint->getRelationValue('galleys')->toBase()
            ->filter(fn (Galley $galley) => ! $galley->isRemote() && $galley->isListed())
            ->map(fn (Galley $galley) => new WorkFile($galley->submissionFile, $galley->locale, (string) $galley->label, $galley->downloadUrl(), true))
            ->values()->all();
    }

    public function relations(): array
    {
        return ['submission.context', 'galleys.submissionFile.file', 'galleys.submissionFile.genre'];
    }
}
