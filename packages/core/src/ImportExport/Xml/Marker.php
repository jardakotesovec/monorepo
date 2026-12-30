<?php

namespace Pkp\Core\ImportExport\Xml;

/** Where an element that holds records begins or ends. */
final readonly class Marker
{
    /** @param Element $element without its children */
    public function __construct(public Element $element, public bool $isEnd) {}

    public function begins(string $name): bool
    {
        return ! $this->isEnd && $this->element->name === $name;
    }

    public function ends(string $name): bool
    {
        return $this->isEnd && $this->element->name === $name;
    }
}
