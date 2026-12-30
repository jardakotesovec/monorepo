<?php

namespace Pkp\Core\Submissions;

use Illuminate\Support\Facades\Gate;
use Pkp\Core\Models\Submission;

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

    public static function scheduled(string $text): self
    {
        return new self('scheduled', $text);
    }
}
