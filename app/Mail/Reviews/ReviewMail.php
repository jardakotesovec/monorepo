<?php

namespace App\Mail\Reviews;

use App\Mail\Submissions\SubmissionMail;
use App\Mail\Variables\JournalVariables;
use App\Mail\Variables\ReviewVariables;
use App\Mail\Variables\SubmissionVariables;
use App\Models\ReviewAssignment;

abstract class ReviewMail extends SubmissionMail
{
    protected const array SOURCES = [JournalVariables::class, SubmissionVariables::class, ReviewVariables::class];

    public function __construct(protected readonly ReviewAssignment $review)
    {
        parent::__construct($review->loadMissing('submission')->submission, new ReviewVariables($review));
    }
}
