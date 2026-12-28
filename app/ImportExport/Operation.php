<?php

namespace App\ImportExport;

use App\Fields\Field;
use App\Models\Journal;
use App\Models\User;

/** One thing that a tool can do. Extend Import or Export. */
abstract class Operation
{
    /** Its name in addresses and commands, e.g. "issues". Unique among the operations of the tool. */
    abstract public function name(): string;

    /** What is on its tab and its button, e.g. "Export issues". */
    abstract public function title(): string;

    /** What people should know before they start, or null. */
    public function description(): ?string
    {
        return null;
    }

    /**
     * What can be chosen before it starts. The form, the check of the input and
     * the options of the command follow from the fields.
     *
     * @param  User|null  $user  null in a command, whoever is named there: who runs it can do everything on this server
     * @return list<Field>
     */
    public function options(Journal $journal, ?User $user): array
    {
        return [];
    }

    /**
     * Do it. Called in the queue or by a command, in the language of the user
     * and with the journal of the run as the current one.
     *
     * Say how far it is with $run->progress(), and what went wrong with
     * $run->report. After an error, or if RunFailed is thrown, the run has failed.
     */
    abstract public function run(Run $run): void;
}
