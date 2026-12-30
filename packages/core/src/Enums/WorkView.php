<?php

namespace Pkp\Core\Enums;

use Pkp\Core\Models\SubmissionFile;

/** What a reader opened of a published work, in the assoc_type column of the usage statistics. Applications count more than that. */
enum WorkView: int
{
    /** With the abstract. */
    case Page = 1048585;

    /** The work itself. */
    case File = 515;

    /** Something that comes with it. For COUNTER it is no request. */
    case FurtherFile = 531;

    case Jats = 262;

    /** Of a file that readers can open. */
    public static function of(SubmissionFile $file): self
    {
        $genre = $file->loadMissing('genre')->genre;

        return $genre === null || ($genre->category === GenreCategory::Document && ! $genre->supplementary && ! $genre->dependent) ? self::File : self::FurtherFile;
    }
}
