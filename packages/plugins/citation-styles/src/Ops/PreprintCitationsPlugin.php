<?php

namespace CitationStyles\Ops;

use CitationStyles\CitationStylesPlugin;
use CitationStyles\KindOfWork;

final class PreprintCitationsPlugin extends CitationStylesPlugin
{
    public function register(): void
    {
        $this->app->bind(KindOfWork::class, Preprint::class);
    }
}
