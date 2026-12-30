<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\SubmissionFileRevision;

/** @mixin SubmissionFileRevision */
final class SubmissionFileRevisionResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fileId' => $this->file_id,
            'mimeType' => $this->file->mimetype,
            'isCurrent' => $this->file_id === $this->submissionFile->file_id,
            'url' => route('api.contexts.submissions.files.revisions.content', [
                $request->route('context'), $this->submissionFile->submission_id, $this->submission_file_id, $this->id,
            ]),
        ];
    }
}
