<?php

namespace PdfViewer;

use Pkp\Core\Extensions\Contracts\FileViewer;

final readonly class PdfViewer implements FileViewer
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
