<?php

namespace Pkp\Core\Extensions\Contracts;

use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Reports\ReportRequest;

/**
 * A table about the context, to open in a spreadsheet program.
 *
 * Its place on the page of the reports, the form for its options and the
 * download follow from this.
 */
interface Report
{
    /** Its name in addresses and files, e.g. "users". Never change it. */
    public function name(): string;

    /** For people. */
    public function title(): string;

    /** What is in it, in a sentence or two. */
    public function description(): string;

    /**
     * Who may have it as a whole. What a user may not know about a single
     * submission has to be left out by rows().
     */
    public function permission(): ContextPermission;

    /**
     * What can be chosen before. Without a choice all of them have their default.
     *
     * @return list<Field>
     */
    public function options(Context $context, User $user): array;

    /**
     * The lines, usually with the names of the columns as the first one. Yield
     * them: the file is sent while it is made, however long it is. Dates and
     * booleans can be given as they are, and nothing has to be escaped.
     *
     * @return iterable<list<mixed>>
     */
    public function rows(ReportRequest $request): iterable;
}
