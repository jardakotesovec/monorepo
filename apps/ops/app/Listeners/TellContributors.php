<?php

namespace App\Listeners;

use App\Mail\Posted;
use App\Mail\PreprintMails;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\User;
use Pkp\Core\Submissions\AssignedAuthors;

/** Everybody who is named in a preprint hears that it is online. Those who can sign in are told by the core, see TellAuthors. */
final readonly class TellContributors
{
    public function __construct(private PreprintMails $mails) {}

    public function handle(PublicationPublished $event): void
    {
        $submission = $event->publication->submission;

        if (! Posted::isEnabledIn($submission->context)) {
            return;
        }

        $told = AssignedAuthors::of($submission)->map(fn (User $author) => Str::lower($author->email));

        $event->publication->contributors()->get()
            ->filter(fn (Contributor $contributor) => filled($contributor->email))
            ->unique(fn (Contributor $contributor) => Str::lower($contributor->email))
            ->reject(fn (Contributor $contributor) => $told->contains(Str::lower($contributor->email)))
            ->each(fn (Contributor $contributor) => Mail::to($contributor)->send($this->mails->posted($event->publication)));
    }
}
