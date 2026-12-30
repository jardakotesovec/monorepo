<?php

namespace Pkp\Core\Website;

use Pkp\Core\Extensions\Contracts\FileViewer;
use Pkp\Core\Files\MimeType;

final readonly class HtmlViewer implements FileViewer
{
    public function canShow(string $type): bool
    {
        return MimeType::isHtml($type);
    }

    public function view(): string
    {
        return 'pages.html-text';
    }
}
