<?php

namespace Pkp\Core\Mail\Reviews;

use Pkp\Core\Mail\Submissions\SubmissionMail;
use Pkp\Core\Mail\Variables\ContextVariables;
use Pkp\Core\Mail\Variables\ReviewVariables;
use Pkp\Core\Mail\Variables\SubmissionVariables;
use Pkp\Core\Models\ReviewAssignment;

abstract class ReviewMail extends SubmissionMail
{
    protected const array SOURCES = [ContextVariables::class, SubmissionVariables::class, ReviewVariables::class];

    public function __construct(protected readonly ReviewAssignment $review)
    {
        parent::__construct($review->loadMissing('submission')->submission, new ReviewVariables($review));
    }
}
