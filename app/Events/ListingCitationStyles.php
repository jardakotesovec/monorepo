<?php

namespace App\Events;

use App\Models\Journal;

/** Somebody writes the text of an article. A plugin says in which styles the journal lets them cite. */
final class ListingCitationStyles
{
    /** @param list<string> $styles as they are called in the repository of citation styles, github.com/citation-style-language/styles */
    public function __construct(public readonly Journal $journal, public array $styles = ['ieee']) {}
}
