<?php

namespace Crossref\Ops;

use Crossref\CrossrefPlugin as SharedPlugin;
use Pkp\Core\Extensions\Contracts\DoiRegistrationAgency;

/** Preprints. */
final class CrossrefPlugin extends SharedPlugin
{
    public function boot(): void
    {
        parent::boot();

        $this->extend(DoiRegistrationAgency::class, CrossrefAgency::class);
    }
}
