<?php

namespace App\Publications;

use App\Models\PublicationFormat;
use App\Sales\FileAccess;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Publications\WorkFile;
use Pkp\Core\Publications\WorkFiles;

/** The files of the formats that a press offers, unless they are on another site. */
final class FilesOfBooks implements WorkFiles
{
    public function of(Publication $book): array
    {
        return $book->getRelationValue('publicationFormats')->toBase()
            ->filter(fn (PublicationFormat $format) => $format->isOffered() && ! $format->isRemote())
            ->flatMap(fn (PublicationFormat $format) => $format->files->map(fn (SubmissionFile $file) => new WorkFile(
                $file,
                $book->submission->locale,
                (string) $format->name,
                $format->downloadUrl($file),
                FileAccess::isOpenToAll($file, $book->submission->context),
            )))
            ->values()->all();
    }

    public function relations(): array
    {
        return ['submission.context', 'publicationFormats.files.file'];
    }
}
