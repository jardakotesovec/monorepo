<?php

namespace Pkp\Core\Website;

use Pkp\Core\Extensions\Contracts\FileViewer;
use Pkp\Core\Extensions\Extensions;

final readonly class FileViewers
{
    public function __construct(private Extensions $extensions) {}

    /** The one for files of this type, or null if they can only be downloaded. */
    public function for(string $type): ?FileViewer
    {
        return array_find(array_reverse($this->extensions->all(FileViewer::class)), fn (FileViewer $viewer) => $viewer->canShow($type));
    }
}
