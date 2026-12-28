<?php

namespace App\Mail\Submissions;

use App\Mail\TemplateMail;
use App\Mail\Variables\JournalVariables;
use App\Mail\Variables\SubmissionVariables;
use App\Mail\Variables\Variables;
use App\Models\Submission;

abstract class SubmissionMail extends TemplateMail
{
    protected const array SOURCES = [JournalVariables::class, SubmissionVariables::class];

    public function __construct(protected readonly Submission $submission, Variables ...$sources)
    {
        parent::__construct($submission->loadMissing('journal')->journal, new SubmissionVariables($submission), ...$sources);
    }
}
