<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Activity\EventChanges;
use Pkp\Core\Activity\EventText;
use Pkp\Core\Models\EmailLogEntry;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\SubmissionFileRevision;

/**
 * An entry in the history of a submission: something that happened, or an email.
 * Ids are unique per `kind`.
 *
 * @property EventLogEntry|EmailLogEntry $resource
 */
final class ActivityResource extends Resource
{
    public function toArray(Request $request): array
    {
        $entry = $this->resource;

        return $entry instanceof EventLogEntry ? [
            'kind' => 'event',
            'id' => $entry->id,
            'type' => $this->enum($entry->event_type),
            'occurredAt' => $entry->date_logged->toIso8601String(),
            /** @var string|null */
            'failedAt' => null,
            'actor' => app(EventText::class)->actor($entry),
            'text' => app(EventText::class)->of($entry),
            /** @var int|null */
            'submissionFileId' => $entry->submission_file_id,
            /** @var int|null */
            'fileId' => $entry->file_id,
            /** @var string|null The upload that the entry is about, if it is still there. */
            'fileUrl' => $this->fileUrl($request, $entry->relationLoaded('upload') ? $entry->getRelation('upload') : null),
            'hasChanges' => EventChanges::exist($entry->event_type),
        ] : [
            'kind' => 'email',
            'id' => $entry->id,
            'type' => $this->enum($entry->event_type),
            'occurredAt' => $entry->date_sent->toIso8601String(),
            /** @var string|null */
            'failedAt' => $entry->date_failed?->toIso8601String(),
            'actor' => $entry->sender?->name(),
            'text' => $entry->subject,
            /** @var int|null */
            'submissionFileId' => null,
            /** @var int|null */
            'fileId' => null,
            /** @var string|null */
            'fileUrl' => null,
            'hasChanges' => false,
        ];
    }

    private function fileUrl(Request $request, ?SubmissionFileRevision $upload): ?string
    {
        return $upload ? route('api.contexts.submissions.files.revisions.content', [
            $request->route('context'), $upload->submissionFile->submission_id, $upload->submission_file_id, $upload->id,
        ]) : null;
    }
}
