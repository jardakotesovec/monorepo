<?php

namespace Pkp\Core\Application;

/** What submissions are made to: a section, or a series. */
final readonly class SectionTable
{
    /**
     * @param  string  $key  also the column of a version that points to it
     * @param  string  $contextKey  the column that points to the journal, press or server
     * @param  bool  $isRequired  whether every submission belongs to one
     * @param  bool  $asksForAbstracts  whether a submission needs an abstract, unless its section says that it does not
     */
    public function __construct(
        public string $table,
        public string $key,
        public string $contextKey,
        public bool $isRequired = true,
        public bool $asksForAbstracts = true,
    ) {}
}
