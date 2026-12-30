<?php

namespace Urn\Omp;

use App\Identifiers\KindsOfPresses;
use App\Models\Chapter;
use App\Models\PublicationFormat;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Urn\UrnKind;
use Urn\UrnPlugin as SharedPlugin;

/** Books, chapters, publication formats and their files. */
final class UrnPlugin extends SharedPlugin
{
    protected const string SYMBOLS = 'pmcfsx';

    protected static function kinds(): array
    {
        return [
            new UrnKind(IdentifiedKind::WORK, Publication::class, 'book', 'Publication', 'submissions', '%p.%m'),
            new UrnKind(KindsOfPresses::CHAPTER, Chapter::class, 'chapter', 'Chapter', 'chapters', '%p.%m.c%c'),
            new UrnKind(IdentifiedKind::REPRESENTATION, PublicationFormat::class, 'format', 'Representation', 'representations', '%p.%m.%f'),
            new UrnKind(IdentifiedKind::FILE, SubmissionFile::class, 'file', 'SubmissionFile', 'files', '%p.%m.%s'),
        ];
    }
}
