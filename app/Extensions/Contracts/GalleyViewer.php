<?php

namespace App\Extensions\Contracts;

/**
 * Shows the full text of an article or a whole issue in the page. The one that was added last
 * is asked first, so a plugin can take the place of those of the application.
 * What nobody shows is downloaded.
 */
interface GalleyViewer
{
    /** @param string $type of the file, e.g. "application/pdf" */
    public function canShow(string $type): bool;

    /**
     * The view, best made from `<x-layout.galley>`. It gets `head`, `title`,
     * `backUrl`, `downloadUrl` and `notice`, which go to the layout, and
     * `fileUrl`, the address of the file for an `<iframe>` or a script.
     */
    public function view(): string;
}
