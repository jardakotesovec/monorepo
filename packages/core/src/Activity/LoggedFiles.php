<?php

namespace Pkp\Core\Activity;

use Illuminate\Support\Collection;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\TaskLogEvent;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\SubmissionFileRevision;
use Pkp\Core\Models\User;

/** Finds the uploads that entries of the history are about, as long as they are still there. */
final readonly class LoggedFiles
{
    private const array UPLOADS = [SubmissionLogEvent::FileUploaded, SubmissionLogEvent::FileRevised, TaskLogEvent::FileUploaded];

    /**
     * Sets the relation `upload` of the entries: the revision that was uploaded
     * then, null if there is none or the reader may not download it.
     *
     * @param  Collection<array-key, EventLogEntry>  $entries
     */
    public static function load(Collection $entries, User $reader): void
    {
        $uploads = $entries->filter(fn (EventLogEntry $entry) => in_array($entry->event_type, self::UPLOADS, true)
            // Without a name it was hidden from the reader.
            && $entry->submission_file_id !== null && filled((string) $entry->filename))->keyBy('log_id');

        $files = SubmissionFile::query()
            ->with(['revisions', 'submission'])
            ->findMany($uploads->pluck('submission_file_id')->unique())
            ->filter(fn (SubmissionFile $file) => $reader->can('viewHistory', $file))
            ->keyBy('submission_file_id');

        foreach ($entries as $entry) {
            $file = $uploads->has($entry->id) ? $files->get($entry->submission_file_id) : null;
            $revision = $file?->revisions->first(fn (SubmissionFileRevision $revision) => $revision->file_id === ($entry->file_id ?? $file->file_id));

            $entry->setRelation('upload', $revision?->setRelation('submissionFile', $file));
        }
    }
}
