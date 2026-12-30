<?php

namespace Pkp\Core\Mail\Submissions;

use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variables\ContextVariables;
use Pkp\Core\Mail\Variables\SubmissionVariables;
use Pkp\Core\Mail\Variables\Variables;
use Pkp\Core\Models\Submission;

abstract class SubmissionMail extends TemplateMail
{
    protected const array SOURCES = [ContextVariables::class, SubmissionVariables::class];

    public function __construct(protected readonly Submission $submission, Variables ...$sources)
    {
        parent::__construct($submission->loadMissing('context')->context, new SubmissionVariables($submission), ...$sources);
    }
}
