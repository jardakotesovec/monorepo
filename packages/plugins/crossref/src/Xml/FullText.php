<?php

namespace Crossref\Xml;

/** One form in which a work can be read. */
final readonly class FullText
{
    /**
     * @param  string  $address  of the file itself, not of its page
     * @param  string|null  $type  such as "application/pdf", if it is known
     * @param  bool  $isRemote  on another site
     */
    public function __construct(public string $address, public string $locale, public ?string $type, public bool $isRemote) {}
}
