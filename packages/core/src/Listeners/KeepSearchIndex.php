<?php

namespace Pkp\Core\Listeners;

use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Events\PublicationChanged;
use Pkp\Core\Events\PublicationDeleted;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Events\SubmissionDeleted;
use Pkp\Core\Events\SubmissionFileAdded;
use Pkp\Core\Events\SubmissionFileDeleted;
use Pkp\Core\Events\SubmissionFileRevised;
use Pkp\Core\Events\SubmissionImported;
use Pkp\Core\Jobs\UpdateSearchIndex;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;

/** The search knows what readers get: the current version of what is published, with its files. */
final readonly class KeepSearchIndex
{
    public function __construct(private ApplicationDefinition $application) {}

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
        $this->updateForReaders($event->file);
    }

    public function handleFileRevised(SubmissionFileRevised $event): void
    {
        $this->updateForReaders($event->file);
    }

    public function handleFileDeleted(SubmissionFileDeleted $event): void
    {
        $this->updateForReaders($event->file);
    }

    /** Drafts are not in the index. */
    private function update(Publication $publication): void
    {
        if ($publication->isPublished()) {
            UpdateSearchIndex::dispatch($publication->submission_id);
        }
    }

    private function updateForReaders(SubmissionFile $file): void
    {
        if ($file->file_stage->ownerClass() === $this->application->representation()) {
            UpdateSearchIndex::dispatch($file->submission_id);
        }
    }
}
