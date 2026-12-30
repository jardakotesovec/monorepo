<?php

namespace App\Publications;

use Carbon\CarbonInterface;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\Release;

/** Articles that wait for their issue, and the year of the copyright if the journal takes it from the issue. */
final readonly class ReleaseWithIssue implements Release
{
    public function waitsFor(Publication $publication): ?string
    {
        return $publication->issue === null ? null : __('dashboard.toBePublishedInIssue', ['issue' => $publication->issue->identification()]);
    }

    public function copyrightDate(Publication $publication): ?CarbonInterface
    {
        $ofIssue = $publication->submission->context->copyright_year_basis === 'issue' ? $publication->issue?->date_published : null;

        return $ofIssue ?? $publication->date_published;
    }

    public function relations(): array
    {
        return ['issue'];
    }
}
