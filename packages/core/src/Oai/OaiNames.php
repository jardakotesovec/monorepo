<?php

namespace Pkp\Core\Oai;

/** What harvesters know records and sets by. None of it can ever change. */
final readonly class OaiNames
{
    public function __construct(
        /** Before the number in an identifier: "preprint" in "oai:example.org:preprint/12". */
        public string $record,
        /**
         * Sets across all contexts and sections, by the name in an address. Tombstone needs a boolean field for each, which
         * says that the record was in it.
         *
         * @var array<string, string>
         */
        public array $sets = [],
    ) {}
}
