<?php

namespace App\Listeners;

use App\Models\PublicationFormat;
use Pkp\Core\Dois\DoiAssigner;
use Pkp\Core\Dois\DoiEntry;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Enums\DoiCreationTime;
use Pkp\Core\Events\SubmissionFileAdded;

/** A file that is added to a publication format gets its DOI at once, if the press wants that. The rest is in KeepDois. */
final readonly class KeepDoisOfFiles
{
    public function __construct(private DoiItems $items, private DoiAssigner $assigner) {}

    public function handle(SubmissionFileAdded $event): void
    {
        $file = $event->file->loadMissing('submission.context', 'owner');

        if (! $file->owner instanceof PublicationFormat || $file->submission->isDraft()) {
            return;
        }

        $settings = new DoiSettings($file->submission->context);

        if ($settings->creationTime === DoiCreationTime::Immediately && ! $settings->isManual()) {
            $entry = array_find($this->items->of($file->owner->publication), fn (DoiEntry $entry) => $entry->item->is($file));

            if ($entry !== null) {
                $this->assigner->assign($entry, $settings, $event->actor);
            }
        }
    }
}
