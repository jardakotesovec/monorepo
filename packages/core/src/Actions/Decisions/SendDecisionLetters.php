<?php

namespace Pkp\Core\Actions\Decisions;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Pkp\Core\Actions\Tasks\CreateTask;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Decisions\DecisionInput;
use Pkp\Core\Decisions\Letter;
use Pkp\Core\Decisions\PossibleDecision;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\ReviewAssignmentChanged;
use Pkp\Core\Mail\Decisions\RecommendationMade;
use Pkp\Core\Mail\Decisions\ReviewersInformed;
use Pkp\Core\Mail\Placeholders;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Tasks\TaskInput;

/** Tells authors, reviewers and editors of a decision what the editor has written to them. */
final readonly class SendDecisionLetters
{
    public function __construct(private SendLetterToAuthors $lettersToAuthors, private CreateTask $createTask, private ActivityLog $log, private Notifier $notifier) {}

    public function handle(PossibleDecision $possible, Decision $decision, User $editor, DecisionInput $input): void
    {
        if ($input->toAuthors) {
            $this->toAuthors($possible, $decision, $editor, $input->toAuthors);
        }

        if ($input->toReviewers) {
            $this->toReviewers($possible, $decision, $editor, $input->toReviewers);
        }

        if ($input->toEditors) {
            $this->toEditors($possible, $decision, $editor, $input->toEditors);
        }
    }

    private function toAuthors(PossibleDecision $possible, Decision $decision, User $editor, Letter $letter): void
    {
        $authors = $possible->authors()->filter($letter->isFor(...));
        $mail = $possible->rules->mailToAuthors($possible->submission);

        if ($authors->isEmpty() || $mail === null) {
            return;
        }

        $this->lettersToAuthors->handle($possible->submission, $authors, $letter, fn () => new $mail($decision), $editor);
    }

    private function toReviewers(PossibleDecision $possible, Decision $decision, User $editor, Letter $letter): void
    {
        $reviews = $possible->reviews()->filter(fn (ReviewAssignment $review) => $letter->isFor($review->reviewer));

        foreach ($reviews as $review) {
            $review->setRelation('submission', $possible->submission);
            $mail = $possible->rules->mailToReviewer($decision, $review);

            if ($mail === null) {
                continue;
            }

            Mail::to($review->reviewer)->send($letter->writeTo($mail, $editor, $possible->submission, [$review->reviewer]));

            if ($mail instanceof ReviewersInformed) {
                $this->acknowledge($review, $editor);
            }
        }

        if ($reviews->isNotEmpty()) {
            $this->log->record($possible->submission, SubmissionLogEvent::DecisionEmailSent, $editor, [
                'recipient_count' => $reviews->count(),
                'subject' => $letter->subject,
            ]);
        }
    }

    /** Who tells the reviewers what came of their reviews has read them, and thanks for them. */
    private function acknowledge(ReviewAssignment $review, User $editor): void
    {
        $review->date_acknowledged ??= now();

        if (! $review->considered?->isConfirmed()) {
            $review->considered = $review->considered === ReviewConsideration::Unconsidered ? ReviewConsideration::Reconsidered : ReviewConsideration::Considered;
            $review->date_considered = now();
        }

        $review->save();
        ReviewAssignmentChanged::dispatch($review, $editor);
    }

    /** A recommendation begins a discussion with those who decide. They get the letter as the email about it. */
    private function toEditors(PossibleDecision $possible, Decision $decision, User $editor, Letter $letter): void
    {
        $editors = $possible->decidingEditors()->filter($letter->isFor(...))->values();

        if ($editors->isEmpty()) {
            return;
        }

        $submission = $possible->submission;
        $subject = $this->fill($letter->subject, new RecommendationMade($decision), $editor, $editors, $submission);
        $body = $this->fill($letter->body, new RecommendationMade($decision), $editor, $editors, $submission);
        $task = $this->createTask->handle($submission, $submission->stage_id, new TaskInput(
            title: Str::limit($subject, 250),
            text: $body,
            participantIds: $editors->pluck('user_id')->push($editor->id)->unique()->values()->all(),
            files: $letter->files,
        ), $editor, notify: false);

        // An upload belongs to the discussion now and is no longer where it was.
        $files = $task->headnote()->firstOrFail()->files()->with('file')->get()->all();
        $toEditors = new Letter($subject, $body, $letter->locale, files: $files);
        $this->notifier->send(NotificationType::NewTask, $submission->context, $editors, $task,
            mail: fn (User $reader) => $toEditors->writeTo(new RecommendationMade($decision), $editor, $submission, [$reader]));

        // Not together with an editor, whose email has a link to turn such emails off.
        if ($letter->cc || $letter->bcc) {
            Mail::cc($letter->cc)->bcc($letter->bcc)->send($toEditors->writeTo(new RecommendationMade($decision), $editor, $submission, $editors));
        }
    }

    /** @param Collection<int, User> $recipients */
    private function fill(string $text, TemplateMail $mail, User $editor, Collection $recipients, Submission $submission): string
    {
        return Placeholders::ofHtml($mail->sentBy($editor)->to($recipients->all())->preview($submission->context->primary_locale))->fill($text);
    }
}
