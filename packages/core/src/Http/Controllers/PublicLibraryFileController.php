<?php

namespace Pkp\Core\Http\Controllers;

use Pkp\Core\Files\Download;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\LibraryFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A file of the library that the context shares with everybody, e.g. a form for authors. */
final class PublicLibraryFileController
{
    public function __invoke(Context $context, LibraryFile $libraryFile, Download $download): StreamedResponse
    {
        abort_unless($libraryFile->public_access && $libraryFile->submission_id === null, 404);

        return $download->send($libraryFile->path(), $libraryFile->downloadName(), $libraryFile->file_type, inline: true);
    }
}
