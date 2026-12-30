<?php

namespace Pkp\Core\Events;

use Pkp\Core\Models\Context;

/** Somebody writes the text of an article. A plugin says in which styles the context lets them cite. */
final class ListingCitationStyles
{
    /** @param list<string> $styles as they are called in the repository of citation styles, github.com/citation-style-language/styles */
    public function __construct(public readonly Context $context, public array $styles = ['ieee']) {}
}
