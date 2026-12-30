<?php

namespace Pkp\Core\Identifiers;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;

/** What an application has that can get a DOI or another public identifier, and what its patterns are made of. */
interface IdentifiedKinds
{
    /** @return list<IdentifiedKind> in the order in which people see them */
    public function in(Context $context): array;

    /**
     * What can be in a pattern such as "%j.%a", by the symbol. Null for what the item does not have. A MissingPart instead
     * says why, in words for people.
     *
     * @return array<string, string|int|MissingPart|null>
     */
    public function symbols(Model $item, Context $context): array;
}
