<?php

namespace Pkp\Core\ImportExport;

/** Reads a file into the context: $run->source(). */
abstract class Import extends Operation
{
    /** @return list<string> extensions of the files it reads, without a dot */
    abstract public function accepts(): array;

    /**
     * Whether everything is taken back when there was an error. The import then
     * runs in one transaction.
     *
     * Answer false only if every record is complete by itself and the same file
     * can be read a second time without adding anything twice.
     */
    public function isAllOrNothing(): bool
    {
        return true;
    }
}
