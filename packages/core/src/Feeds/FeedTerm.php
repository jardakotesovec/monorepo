<?php

namespace Pkp\Core\Feeds;

use Pkp\Core\Application\ApplicationDefinition;

/** What an entry is about. */
final readonly class FeedTerm
{
    /**
     * @param  string  $kind  e.g. "keywords"
     * @param  string  $label  the kind for people, e.g. "Keywords"
     */
    public function __construct(public string $kind, public string $label, public string $name) {}

    /** Tells apart keywords, sections and so on in formats that want an address for that. Nothing is there. */
    public function scheme(): string
    {
        return ApplicationDefinition::current()->homepage()."category/$this->kind";
    }
}
