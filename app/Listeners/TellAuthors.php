<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\PublicationPublished;
use App\Events\PublicationUnpublished;
use App\Events\PublicationVersionCreated;
use App\Events\SubmissionSubmitted;
use App\Mail\Submissions\PublicationPublished as PublicationPublishedMail;
use App\Mail\Submissions\SubmissionAcknowledgement;
use App\Mail\Submissions\SubmissionAcknowledgementToOtherAuthors;
use App\Mail\Submissions\VersionCreated;
use App\Models\Contributor;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\Notifier;
use App\Submissions\AssignedAuthors;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Tells the authors, and for a new version the whole team, what happens to a submission. */
final readonly class TellAuthors
{
    public function __construct(private Notifier $notifier) {}

    /** Confirm that the journal has it, also to co-authors, so that they can object. */
    public function handleSubmissionSubmitted(SubmissionSubmitted $event): void
    {
        $submission = $event->submission;
        $journal = $submission->journal;
        $authors = AssignedAuthors::of($submission);

        if (SubmissionAcknowledgement::isEnabledIn($journal)) {
            $copies = $this->copies($submission);

            // The journal gets one copy, not one for each author.
            foreach ($authors->values() as $position => $author) {
                Mail::to($author)->bcc($position === 0 ? $copies : [])->send(new SubmissionAcknowledgement($submission));
            }
        }

        if (SubmissionAcknowledgementToOtherAuthors::isEnabledIn($journal)) {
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
            $submission->journal,
            AssignedAuthors::of($submission),
            $event->publication,
            fn () => new PublicationPublishedMail($event->publication),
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

        $this->notifier->send(NotificationType::NewVersion, $submission->journal, $users, $submission, fn () => new VersionCreated($submission));
    }

    /** @return list<string> addresses that get a copy of the confirmation */
    private function copies(Submission $submission): array
    {
        $journal = $submission->journal;
        $others = preg_split('/[\s,;]+/', (string) $journal->copy_submission_ack_address, flags: PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter([
            $journal->copy_submission_ack_primary_contact ? $journal->contact_email : null,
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
