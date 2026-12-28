<?php

namespace App\Website;

use App\Extensions\Contracts\GalleyViewer;
use App\Extensions\Extensions;

final readonly class GalleyViewers
{
    public function __construct(private Extensions $extensions) {}

    /** The one for files of this type, or null if they can only be downloaded. */
    public function for(string $type): ?GalleyViewer
    {
        return array_find(array_reverse($this->extensions->all(GalleyViewer::class)), fn (GalleyViewer $viewer) => $viewer->canShow($type));
    }
}
