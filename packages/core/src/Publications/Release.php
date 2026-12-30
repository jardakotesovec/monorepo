<?php

namespace Pkp\Core\Publications;

use Carbon\CarbonInterface;
use Pkp\Core\Models\Publication;

/** When a version comes out: with something else, as an article with its issue, or on a day of its own as in ReleaseOnDate. */
interface Release
{
    /** For a version that is scheduled: what it waits for, in a sentence for editors and authors. */
    public function waitsFor(Publication $publication): ?string;

    /** The day whose year the copyright gets. Null as long as there is none. */
    public function copyrightDate(Publication $publication): ?CarbonInterface;

    /** @return list<string> what the other two read of a publication, beside its submission and context */
    public function relations(): array;
}
