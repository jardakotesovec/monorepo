<?php

namespace App\Mail;

use App\Access\Posting;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Mail\AuthorMails;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** The emails of a preprint server to authors. */
final class PreprintMails extends AuthorMails
{
    public function __construct(private readonly Posting $posting) {}

    public function submitted(Submission $submission, User $author): TemplateMail
    {
        $publication = $submission->currentPublication()->firstOrFail()->setRelation('submission', $submission);

        return SubmissionAcknowledgementCanPost::isEnabledIn($submission->context) && $this->posting->canPost($author, $publication)
            ? new SubmissionAcknowledgementCanPost($submission)
            : parent::submitted($submission, $author);
    }

    /** A server that does not confirm it still tells the authors who want to know, as everywhere. */
    public function published(Publication $publication): TemplateMail
    {
        return Posted::isEnabledIn($publication->submission->context) ? $this->posted($publication) : parent::published($publication);
    }

    /** The confirmation, also for contributors without an account. */
    public function posted(Publication $publication): Posted|NewVersionPosted
    {
        $submission = $publication->submission;
        $isFirst = $submission->publications()->whereKeyNot($publication->id)->where('status', PublicationStatus::Published)->doesntExist();

        return $isFirst ? new Posted($submission) : new NewVersionPosted($submission);
    }
}
