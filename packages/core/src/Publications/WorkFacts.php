<?php

namespace Pkp\Core\Publications;

use Pkp\Core\Models\Publication;

/** What a work is, in the words of those who cite, collect and register works. WorkMetadata has what every work has. */
interface WorkFacts
{
    public function of(Publication $work): WorkDescription;

    /** Its type on a record of ORCID, e.g. "journal-article". Null if neither works of this kind nor reviews of them are sent there. */
    public function orcidType(): ?string;

    /** @return list<string> what of() reads. Load these before asking for more than one */
    public function relations(): array;
}
