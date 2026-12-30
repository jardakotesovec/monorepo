<?php

namespace App\Listeners;

use App\Enums\RelationStatus;
use Pkp\Core\Events\CheckingSubmission;

/** Authors say under which licence readers get the preprint, and whether it has appeared in a journal. */
final class RequireLicenseAndRelation
{
    public function handle(CheckingSubmission $event): void
    {
        $publication = $event->submission->currentPublication()->firstOrFail();

        if (blank($publication->license_url)) {
            $event->problems->add('licenseUrl', __('submission.licenseUrl.missing'));
        }

        if ($publication->relation_status === RelationStatus::Unknown) {
            $event->problems->add('relationStatus', __('publication.relation.missing'));
        }
    }
}
