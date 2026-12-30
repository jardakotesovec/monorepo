<?php

namespace Pkp\Core\ImportExport;

/** Writes a file: to $run->target(), without holding all of it in memory. */
abstract class Export extends Operation
{
    /** What people choose from, or null if there is nothing to choose. Get it with $run->selection(). */
    public function selects(): ?Selection
    {
        return null;
    }

    /** Extension of the file, without a dot. */
    abstract public function extension(): string;
}
