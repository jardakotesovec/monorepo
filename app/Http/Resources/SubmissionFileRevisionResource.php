<?php

namespace App\Http\Resources;

use App\Models\SubmissionFileRevision;
use Illuminate\Http\Request;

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
            'url' => route('api.journals.submissions.files.revisions.content', [
                $request->route('journal'), $this->submissionFile->submission_id, $this->submission_file_id, $this->id,
            ]),
        ];
    }
}
