<?php

namespace PdfViewer;

use Pkp\Core\Extensions\Contracts\FileViewer;
use Pkp\Core\Plugins\Plugin;

/** `dist/pdfjs-…` is a release of https://github.com/mozilla/pdf.js without its source maps and its example. */
final class PdfViewerPlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(FileViewer::class, PdfViewer::class);
    }
}
