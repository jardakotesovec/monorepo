<?php

namespace PdfViewer;

use App\Extensions\Contracts\GalleyViewer;

final readonly class PdfViewer implements GalleyViewer
{
    public function canShow(string $type): bool
    {
        return $type === 'application/pdf';
    }

    public function view(): string
    {
        return 'pdf-viewer::viewer';
    }
}
