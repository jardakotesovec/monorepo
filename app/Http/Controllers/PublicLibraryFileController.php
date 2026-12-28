<?php

namespace App\Http\Controllers;

use App\Files\Download;
use App\Models\Journal;
use App\Models\LibraryFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A file of the library that the journal shares with everybody, e.g. a form for authors. */
final class PublicLibraryFileController
{
    public function __invoke(Journal $journal, LibraryFile $libraryFile, Download $download): StreamedResponse
    {
        abort_unless($libraryFile->public_access && $libraryFile->submission_id === null, 404);

        return $download->send($libraryFile->path(), $libraryFile->downloadName(), $libraryFile->file_type, inline: true);
    }
}
