<?php

namespace Pkp\Core\Mail;

use Pkp\Core\Mail\Submissions\PublicationPublished;
use Pkp\Core\Mail\Submissions\SubmissionAcknowledgement;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/**
 * What TellAuthors writes to the authors who can sign in. An application with other emails for them extends it, and binds its
 * own in its TopicServiceProvider.
 */
class AuthorMails
{
    /** The context has it. */
    public function submitted(Submission $submission, User $author): TemplateMail
    {
        return new SubmissionAcknowledgement($submission);
    }

    /** A version is online. */
    public function published(Publication $publication): TemplateMail
    {
        return new PublicationPublished($publication);
    }
}
