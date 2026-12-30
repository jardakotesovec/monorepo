<?php

namespace Funding;

use Pkp\Core\Enums\WizardStep;
use Pkp\Core\Extensions\Contracts\SubmissionStep;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Support\Localized;

/** What is asked for in it is in resources/js/editorial.js. */
final class FundingStep implements SubmissionStep
{
    public function name(): string
    {
        return 'grants';
    }

    public function label(): string
    {
        return __('plugins.funding.title');
    }

    /** A setting of the plugin that is `localized()` has the text of the context in all languages. */
    public function help(Context $context): Localized
    {
        return new Localized([app()->getLocale() => '<p>'.__('plugins.funding.step.help').'</p>']);
    }

    public function before(): WizardStep
    {
        return WizardStep::Editors;
    }

    public function isFor(Submission $submission): bool
    {
        return true;
    }

    public function properties(): array
    {
        return ['funderRole', 'grants'];
    }
}
