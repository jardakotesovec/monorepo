<?php

namespace Pkp\Core\Submissions;

use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\WizardStep;
use Pkp\Core\Extensions\Contracts\SubmissionStep;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Submission;

/** What the author of a draft goes through: the steps of the core that the application and the context use, and between them those that the application
 * and plugins have added. */
final readonly class WizardSteps
{
    public function __construct(private Extensions $extensions, private ApplicationDefinition $application) {}

    /** @return non-empty-array<string, WizardStep|SubmissionStep> in order, by their names in the API: "details", "funding:grants" */
    public function of(Submission $submission): array
    {
        $added = array_filter($this->extensions->all(SubmissionStep::class), fn (SubmissionStep $step) => $step->isFor($submission));
        $steps = [];

        foreach ($this->application->wizardSteps() as $step) {
            foreach ($added as $ofPlugin) {
                if ($ofPlugin->before() === $step) {
                    $steps[$this->nameOf($ofPlugin)] = $ofPlugin;
                }
            }

            if ($step->isUsedBy($submission->context)) {
                $steps[$step->value] = $step;
            }
        }

        return $steps;
    }

    /** Those of plugins have the name of the plugin in front, those of the application stand alone. */
    private function nameOf(SubmissionStep $step): string
    {
        $plugin = $this->extensions->pluginOf($step);

        return $plugin === null ? $step->name() : "$plugin:{$step->name()}";
    }

    /**
     * Where the author stopped. A step can be gone since then, e.g. because its plugin was switched off.
     *
     * @param  non-empty-array<string, WizardStep|SubmissionStep>  $steps
     */
    public static function reached(Submission $submission, array $steps): string
    {
        return isset($steps[$submission->submission_progress]) ? $submission->submission_progress : array_key_first($steps);
    }

    /**
     * The step in which a property is filled in.
     *
     * @param  non-empty-array<string, WizardStep|SubmissionStep>  $steps
     */
    public static function with(string $property, array $steps): string
    {
        return array_find_key($steps, fn (WizardStep|SubmissionStep $step) => $step instanceof SubmissionStep && in_array($property, $step->properties(), true))
            ?? WizardStep::of($property)->value;
    }
}
