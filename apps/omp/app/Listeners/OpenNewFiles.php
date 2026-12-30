<?php

namespace App\Listeners;

use App\Enums\SalesType;
use App\Files\Terms;
use App\Models\PublicationFormat;
use Pkp\Core\Events\SubmissionFileAdded;

/** Whoever adds a file to a format wants readers to have it as soon as the format is available. */
final class OpenNewFiles
{
    public function handle(SubmissionFileAdded $event): void
    {
        if ($event->file->owner instanceof PublicationFormat) {
            Terms::set($event->file, SalesType::OpenAccess);
        }
    }
}
