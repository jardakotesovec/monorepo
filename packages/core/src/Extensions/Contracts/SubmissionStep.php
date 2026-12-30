<?php

namespace Pkp\Core\Extensions\Contracts;

use Pkp\Core\Enums\WizardStep;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Support\Localized;

/**
 * One more step for authors on the way to submitting. The API and the scripts have it with the name of the plugin in
 * front: `funding:grants`. Without a plugin, from an application, it is only `grants`. What the step asks for is said by the script of the plugin, with `addPublicationFields()` and
 * `addWizardSection()`.
 */
interface SubmissionStep
{
    /**
     * In camelCase. Drafts keep the step that was reached, so never change it. With the name of the plugin in front it
     * has no more than 50 characters.
     */
    public function name(): string;

    /** For people, short: it is shown beside the other steps. */
    public function label(): string;

    /** What the author reads at the beginning of the step, with HTML. */
    public function help(Context $context): Localized;

    /** It comes right before this one, also if the context does not use that. Before `WizardStep::Review` is the end. */
    public function before(): WizardStep;

    /** Whether the author of this draft goes through it, e.g. only in some sections. This can change until it is submitted. */
    public function isFor(Submission $submission): bool;

    /**
     * What is filled in here, by the names in `CheckingSubmission`. So the API can say in which step something is missing.
     *
     * @return list<string> e.g. ['funderRole', 'grants']
     */
    public function properties(): array;
}
