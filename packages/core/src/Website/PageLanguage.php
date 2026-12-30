<?php

namespace Pkp\Core\Website;

/** The present page in one of the languages of the website. */
final readonly class PageLanguage
{
    public function __construct(
        /** E.g. "fr_CA". */
        public string $code,
        /** For the attributes `lang` and `hreflang`, e.g. "fr-CA". */
        public string $tag,
        /** In the language itself. */
        public string $name,
        public string $url,
        public bool $isCurrent,
    ) {}
}
