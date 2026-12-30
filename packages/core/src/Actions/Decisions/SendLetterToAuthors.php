<?php

namespace Pkp\Core\Actions\Decisions;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Pkp\Core\Decisions\Letter;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Mail\Placeholders;
use Pkp\Core\Mail\Submissions\OtherAuthorsInformed;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/** What an editor has written to the authors who work with the submission, with a copy for the others if the context wants it. */
final readonly class SendLetterToAuthors
{
    /**
     * @param  Collection<int, User>  $authors
     * @param  Closure(): TemplateMail  $mail  makes the email that the letter is written for
     */
    public function handle(Submission $submission, Collection $authors, Letter $letter, Closure $mail, User $editor): void
    {
        Mail::to($authors)->send($letter->writeTo($mail(), $editor, $submission, $authors));

        // From now on the authors can read these attachments of reviewers with the submission, too.
        foreach ($letter->files as $file) {
            if ($file instanceof SubmissionFile && $file->file_stage === FileStage::ReviewAttachment) {
                $file->update(['viewable' => true]);
            }
        }

        if (OtherAuthorsInformed::isEnabledIn($submission->context)) {
            $values = Placeholders::ofHtml($mail()->sentBy($editor)->to($authors->all())->preview($submission->context->primary_locale));
            $told = array_map(Str::lower(...), [...$authors->pluck('email'), ...$letter->cc, ...$letter->bcc]);
            $this->informOthers($submission, $authors->first(), $told, $values->fill($letter->subject), $values->fill($letter->body), $editor);
        }
    }

    /**
     * Each address once, also if several contributors share it.
     *
     * @param  list<string>  $told  addresses that have got the letter itself, in lower case
     */
    private function informOthers(Submission $submission, User $author, array $told, string $subject, string $message, User $editor): void
    {
        $submission->currentPublication()->with('contributors')->first()?->contributors
            ->filter(fn (Contributor $contributor) => filled($contributor->email) && ! in_array(Str::lower($contributor->email), $told, true))
            ->unique(fn (Contributor $contributor) => Str::lower($contributor->email))
            ->each(fn (Contributor $contributor) => Mail::to($contributor)->send(
                new OtherAuthorsInformed($submission, $author, $message)->sentBy($editor)->under($subject),
            ));
    }
}
