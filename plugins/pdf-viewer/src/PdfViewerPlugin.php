<?php

namespace PdfViewer;

use App\Extensions\Contracts\GalleyViewer;
use App\Plugins\Plugin;

/** `dist/pdfjs-…` is a release of https://github.com/mozilla/pdf.js without its source maps and its example. */
final class PdfViewerPlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(GalleyViewer::class, PdfViewer::class);
    }
}
