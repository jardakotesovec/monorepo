<?php

namespace App\Actions\Publications;

use App\Activity\ActivityLog;
use App\Enums\SubmissionLogEvent;
use App\Events\PublicationChanged;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Notes that something about a version was changed. Call it in the transaction of the change, once per request.
 *
 * The submission keeps its `last_modified`: feeds are in this order, and a correction is no news.
 */
final readonly class MarkPublicationChanged
{
    public function __construct(private ActivityLog $log) {}

    public function handle(Publication $publication, ?User $actor, bool $isMetadata = true): void
    {
        DB::transaction(function () use ($publication, $actor, $isMetadata) {
            // First, while wasChanged() still says what it was.
            PublicationChanged::dispatch($publication, $actor);
            $publication->update(['last_modified' => now()]);

            // Nobody is interested in how a draft came about. Files have entries of their own, lists such as the references none.
            if ($isMetadata && ! $publication->submission->isDraft()) {
                $this->log->record($publication->submission, SubmissionLogEvent::MetadataUpdated, $actor);
            }
        });
    }
}
