<?php

namespace Pkp\Core\Extensions\Contracts;

use Pkp\Core\Access\ContextPermission;
use Pkp\Core\ImportExport\Operation;

/**
 * A way to bring content into a context or to take it out as a file.
 *
 * Its page in the editorial interface, its commands and its API are made from
 * its operations. They run in the queue and tell how far they are.
 */
interface ImportExportTool
{
    /** Its name in addresses, commands and the list of what has run, e.g. "native". Never change it. */
    public function name(): string;

    /** For people. */
    public function title(): string;

    /** One sentence for the list of tools. */
    public function description(): string;

    /** What a user needs besides ContextPermission::ImportExport, e.g. ManageUsers for a tool that creates accounts. */
    public function permission(): ContextPermission;

    /** @return list<Operation> */
    public function operations(): array;
}
