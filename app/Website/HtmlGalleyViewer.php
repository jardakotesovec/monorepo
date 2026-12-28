<?php

namespace App\Website;

use App\Extensions\Contracts\GalleyViewer;
use App\Files\MimeType;

final readonly class HtmlGalleyViewer implements GalleyViewer
{
    public function canShow(string $type): bool
    {
        return MimeType::isHtml($type);
    }

    public function view(): string
    {
        return 'pages.html-galley';
    }
}
