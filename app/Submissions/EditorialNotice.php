<?php

namespace App\Submissions;

use App\Models\Issue;
use App\Models\Submission;
use Illuminate\Support\Facades\Gate;

/** What there is to say about a submission to somebody who works on it. */
final readonly class EditorialNotice
{
    /** @param bool $isAction the reader can do it: the client offers it as a button */
    public function __construct(public string $code, public string $text, public bool $isAction = false) {}

    public static function incomplete(Submission $submission): self
    {
        return new self('incomplete', __('submission.list.completeSubmission'), Gate::allows('update', $submission));
    }

    public static function copyeditedFiles(Submission $submission): self
    {
        return new self('copyeditedFiles', __('dashboard.copyEditedFilesUploaded', ['count' => $submission->getAttribute('copyedited_files')]));
    }

    public static function scheduled(Issue $issue): self
    {
        return new self('scheduled', __('dashboard.toBePublishedInIssue', ['issue' => $issue->identification()]));
    }
}
