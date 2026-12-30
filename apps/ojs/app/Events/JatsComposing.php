<?php

namespace App\Events;

use DOMDocument;
use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\Publication;

/** The JATS XML of a version was made from its metadata and is about to be used. Listeners can change the document. */
final readonly class JatsComposing
{
    use Dispatchable;

    public function __construct(public DOMDocument $document, public Publication $article) {}
}
