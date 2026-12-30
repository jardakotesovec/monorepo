<?php

namespace Pkp\Core\Listeners;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Events\PublicationVersionCreated;
use Pkp\Core\Events\SubmissionSubmitted;
use Pkp\Core\Mail\AuthorMails;
use Pkp\Core\Mail\Submissions\SubmissionAcknowledgement;
use Pkp\Core\Mail\Submissions\SubmissionAcknowledgementToOtherAuthors;
use Pkp\Core\Mail\Submissions\VersionCreated;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Submissions\AssignedAuthors;

/** Tells the authors, and for a new version the whole team, what happens to a submission. */
final readonly class TellAuthors
{
    public function __construct(private Notifier $notifier, private AuthorMails $mails) {}

    /** Confirm that the context has it, also to co-authors, so that they can object. */
    public function handleSubmissionSubmitted(SubmissionSubmitted $event): void
    {
        $submission = $event->submission;
        $context = $submission->context;
        $authors = AssignedAuthors::of($submission);

        if (SubmissionAcknowledgement::isEnabledIn($context)) {
            $copies = $this->copies($submission);

            // The context gets one copy, not one for each author.
            foreach ($authors->values() as $position => $author) {
                Mail::to($author)->bcc($position === 0 ? $copies : [])->send($this->mails->submitted($submission, $author));
            }
        }

        if (SubmissionAcknowledgementToOtherAuthors::isEnabledIn($context)) {
            $submitter = $authors->first() ?? $event->actor;
            $known = $authors->map(fn (User $author) => Str::lower($author->email));

            $submission->currentPublication()->firstOrFail()->contributors()->get()
                ->filter(fn (Contributor $contributor) => filled($contributor->email) && ! $known->contains(Str::lower($contributor->email)))
                ->unique(fn (Contributor $contributor) => Str::lower($contributor->email))
                ->each(fn (Contributor $contributor) => Mail::to($contributor)->send(new SubmissionAcknowledgementToOtherAuthors($submission, $submitter)));
        }
    }

    public function handlePublicationPublished(PublicationPublished $event): void
    {
        $submission = $event->publication->submission;

        $this->notifier->send(
            NotificationType::PublicationPublished,
            $submission->context,
            AssignedAuthors::of($submission),
            $event->publication,
            fn () => $this->mails->published($event->publication),
        );
    }

    public function handlePublicationUnpublished(PublicationUnpublished $event): void
    {
        $this->notifier->clear($event->publication, NotificationType::PublicationPublished);
    }

    public function handlePublicationVersionCreated(PublicationVersionCreated $event): void
    {
        $submission = $event->publication->submission;
        $users = $this->assigned($submission)->reject(fn (User $user) => $user->id === $event->actor?->id);

        $this->notifier->send(NotificationType::NewVersion, $submission->context, $users, $submission, fn () => new VersionCreated($submission));
    }

    /** @return list<string> addresses that get a copy of the confirmation */
    private function copies(Submission $submission): array
    {
        $context = $submission->context;
        $others = preg_split('/[\s,;]+/', (string) $context->copy_submission_ack_address, flags: PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter([
            $context->copy_submission_ack_primary_contact ? $context->contact_email : null,
            ...array_filter($others, fn (string $address) => filter_var($address, FILTER_VALIDATE_EMAIL)),
        ])));
    }

    /** @return Collection<int, User> without those whose role has ended */
    private function assigned(Submission $submission): Collection
    {
        return User::query()->whereIn('user_id', $submission->stageAssignments()->select('user_id'))->orderBy('user_id')->get()
            ->filter(fn (User $user) => $user->can('view', $submission))->toBase();
    }
}
