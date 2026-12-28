<?php

namespace App\Extensions\Contracts;

use App\Access\JournalPermission;
use App\Fields\Field;
use App\Models\Journal;
use App\Models\User;
use App\Reports\ReportRequest;

/**
 * A table about the journal, to open in a spreadsheet program.
 *
 * Its place on the page of the reports, the form for its options and the
 * download follow from this.
 */
interface Report
{
    /** Its name in addresses and files, e.g. "articles". Never change it. */
    public function name(): string;

    /** For people. */
    public function title(): string;

    /** What is in it, in a sentence or two. */
    public function description(): string;

    /**
     * Who may have it as a whole. What a user may not know about a single
     * submission has to be left out by rows().
     */
    public function permission(): JournalPermission;

    /**
     * What can be chosen before. Without a choice all of them have their default.
     *
     * @return list<Field>
     */
    public function options(Journal $journal, User $user): array;

    /**
     * The lines, usually with the names of the columns as the first one. Yield
     * them: the file is sent while it is made, however long it is. Dates and
     * booleans can be given as they are, and nothing has to be escaped.
     *
     * @return iterable<list<mixed>>
     */
    public function rows(ReportRequest $request): iterable;
}
