<?php

namespace App\Listeners;

use App\Enums\FileStage;
use App\Events\PublicationChanged;
use App\Events\PublicationDeleted;
use App\Events\PublicationPublished;
use App\Events\PublicationUnpublished;
use App\Events\SubmissionDeleted;
use App\Events\SubmissionFileAdded;
use App\Events\SubmissionFileDeleted;
use App\Events\SubmissionFileRevised;
use App\Events\SubmissionImported;
use App\Jobs\UpdateSearchIndex;
use App\Models\Publication;
use App\Models\SubmissionFile;

final class KeepSearchIndex
{
    public function handlePublished(PublicationPublished $event): void
    {
        UpdateSearchIndex::dispatch($event->publication->submission_id);
    }

    public function handleImported(SubmissionImported $event): void
    {
        UpdateSearchIndex::dispatch($event->submission->id);
    }

    public function handleUnpublished(PublicationUnpublished $event): void
    {
        UpdateSearchIndex::dispatch($event->publication->submission_id);
    }

    public function handleChanged(PublicationChanged $event): void
    {
        $this->update($event->publication);
    }

    public function handlePublicationDeleted(PublicationDeleted $event): void
    {
        $this->update($event->publication);
    }

    public function handleSubmissionDeleted(SubmissionDeleted $event): void
    {
        UpdateSearchIndex::dispatch($event->submission->id);
    }

    public function handleFileAdded(SubmissionFileAdded $event): void
    {
        $this->updateForGalley($event->file);
    }

    public function handleFileRevised(SubmissionFileRevised $event): void
    {
        $this->updateForGalley($event->file);
    }

    public function handleFileDeleted(SubmissionFileDeleted $event): void
    {
        $this->updateForGalley($event->file);
    }

    /** Drafts are not in the index. */
    private function update(Publication $publication): void
    {
        if ($publication->isPublished()) {
            UpdateSearchIndex::dispatch($publication->submission_id);
        }
    }

    private function updateForGalley(SubmissionFile $file): void
    {
        if ($file->file_stage === FileStage::Galley) {
            UpdateSearchIndex::dispatch($file->submission_id);
        }
    }
}
