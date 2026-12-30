<?php

namespace Pkp\Core\Publications;

use Pkp\Core\Models\Publication;

/** Which files of a work readers can download, for those who send people there: the search, search engines, harvesters and citations. */
interface WorkFiles
{
    /** @return list<WorkFile> in the order of the page, also those that not everybody can open */
    public function of(Publication $work): array;

    /** @return list<string> what of() reads. Load these before asking for more than one */
    public function relations(): array;
}
