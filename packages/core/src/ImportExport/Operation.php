<?php

namespace Pkp\Core\ImportExport;

use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

/** One thing that a tool can do. Extend Import or Export. */
abstract class Operation
{
    /** Its name in addresses and commands, e.g. "submissions". Unique among the operations of the tool. */
    abstract public function name(): string;

    /** What is on its tab and its button, e.g. "Export submissions". */
    abstract public function title(): string;

    /** What people should know before they start, or null. */
    public function description(): ?string
    {
        return null;
    }

    /** What is missing in the settings, as HTML with a link to them, or null. It is shown above the form. */
    public function notice(Context $context): ?string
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
    public function options(Context $context, ?User $user): array
    {
        return [];
    }

    /**
     * Do it. Called in the queue or by a command, in the language of the user
     * and with the context of the run as the current one.
     *
     * Say how far it is with $run->progress(), and what went wrong with
     * $run->report. After an error, or if RunFailed is thrown, the run has failed.
     */
    abstract public function run(Run $run): void;
}
