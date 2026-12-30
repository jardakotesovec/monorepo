<?php

namespace Pkp\Core\Website;

/** One line of a menu as a reader sees it. */
final readonly class MenuEntry
{
    /** @param list<self> $children */
    public function __construct(
        public string $title,
        public string $url,
        /** E.g. NMI_TYPE_USER_LOGOUT, which needs a form because it changes something. */
        public string $type,
        public array $children = [],
    ) {}
}
