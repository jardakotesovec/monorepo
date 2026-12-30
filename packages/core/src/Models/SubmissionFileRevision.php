<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Enums\SubmissionLogEvent;

/** One file that a submission file has or had. The highest id is the newest. */
final class SubmissionFileRevision extends Model
{
    protected $primaryKey = 'revision_id';

    /** @return BelongsTo<SubmissionFile, $this> */
    public function submissionFile(): BelongsTo
    {
        return $this->belongsTo(SubmissionFile::class, 'submission_file_id');
    }

    /** @return BelongsTo<StoredFile, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'file_id');
    }

    /** What the file was called when this version was uploaded, null if it is the present one or nobody knows. */
    public function name(): ?string
    {
        if ($this->file_id === $this->submissionFile->file_id) {
            return null;
        }

        $upload = $this->submissionFile->eventLog()
            ->whereIn('event_type', [SubmissionLogEvent::FileUploaded, SubmissionLogEvent::FileRevised])
            ->whereField('file_id', $this->file_id)
            ->latest('log_id')
            ->first();

        return filled($name = (string) $upload?->filename) ? $name : null;
    }
}
