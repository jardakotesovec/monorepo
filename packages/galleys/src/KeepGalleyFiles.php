<?php

namespace Pkp\Galleys;

use Pkp\Core\Events\SubmissionFileChanging;

/** Galleys of other versions stay as they are when the file they share is replaced or deleted. */
final readonly class KeepGalleyFiles
{
    public function __construct(private SeparateSharedGalleys $separate) {}

    public function handle(SubmissionFileChanging $event): void
    {
        $this->separate->handle($event->file);

        if ($event->isDeleted) {
            $event->file->galleys()->update(['submission_file_id' => null]);
        }
    }
}
