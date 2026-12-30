<?php

namespace Pkp\Core\Extensions\Contracts;

use Pkp\Core\Enums\VocabularyType;
use Pkp\Core\Models\Context;
use Pkp\Core\Support\Term;

/** A classification from which the terms of a publication can be chosen, e.g. Thema for the subjects of books. */
interface TermSource
{
    public function isUsed(Context $context, VocabularyType $vocabulary): bool;

    /** Whether nothing else is offered, no terms of other publications either. */
    public function isExclusive(Context $context): bool;

    /** Whether a term of another publication can be offered: not one of this classification that is no longer in it. */
    public function keeps(Term $term): bool;

    /** @return list<Term> the best ones first */
    public function search(string $text, string $locale): array;
}
