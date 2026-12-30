<?php

namespace App\Submissions;

use Pkp\Core\Enums\WizardStep;
use Pkp\Core\Extensions\Contracts\SubmissionStep;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\Submission;
use Pkp\Core\Support\Localized;

/** Authors give the preprint as readers get it, so their files are galleys at once. The first step. */
final class GalleysStep implements SubmissionStep
{
    public function name(): string
    {
        return 'galleys';
    }

    public function label(): string
    {
        return __('submission.upload.uploadFiles');
    }

    public function help(Server $server): Localized
    {
        return $server->upload_files_help;
    }

    public function before(): WizardStep
    {
        return WizardStep::Details;
    }

    public function isFor(Submission $submission): bool
    {
        return true;
    }

    public function properties(): array
    {
        return ['galleys'];
    }
}
