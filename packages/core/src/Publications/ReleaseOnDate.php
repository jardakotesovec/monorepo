<?php

namespace Pkp\Core\Publications;

use Carbon\CarbonInterface;
use Pkp\Core\Localization\Dates;
use Pkp\Core\Models\Publication;

/** For applications in which a version can wait for its date, see PublishOnDate. */
final readonly class ReleaseOnDate implements Release
{
    public function waitsFor(Publication $publication): ?string
    {
        $date = $publication->date_published;

        return $date === null ? null : __('publication.scheduledOn', ['date' => Dates::long($date, $publication->submission->context)]);
    }

    public function copyrightDate(Publication $publication): ?CarbonInterface
    {
        return $publication->date_published;
    }

    public function relations(): array
    {
        return [];
    }
}
