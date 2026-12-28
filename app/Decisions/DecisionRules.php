<?php

namespace App\Decisions;

use App\Enums\DecisionType;
use App\Enums\FileStage;
use App\Enums\ReviewRoundStatus;
use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Exceptions\StateConflict;
use App\Mail\Decisions\DecisionMail;
use App\Mail\TemplateMail;
use App\Models\Decision;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use App\Models\Submission;
use Illuminate\Support\Collection;

/**
 * What one type of decision is about: when it can be taken, what it changes,
 * who is told and which files go along. RecordDecision does what is said here.
 *
 * Who may decide is said in DecisionPolicy.
 */
abstract class DecisionRules
{
    final public function __construct(protected readonly DecisionType $type) {}

    // When

    /** @return list<WorkflowStage> the stages in which it can be taken */
    abstract public function stages(): array;

    /** Why it cannot be taken now, or null. */
    final public function obstacle(Submission $submission, ?ReviewRound $round): ?StateConflict
    {
        return match (true) {
            $submission->isDraft() => new StateConflict('submission_incomplete', __('editor.submission.workflowDecision.incomplete')),
            ! in_array($submission->stage_id, $this->stages(), true) => new StateConflict('wrong_stage', __('editor.submission.workflowDecision.invalidStage')),
            $this->revertsDecline() !== ($submission->status === SubmissionStatus::Declined) => new StateConflict('wrong_status', __(
                $this->revertsDecline() ? 'editor.submission.workflowDecision.notDeclined' : 'editor.submission.workflowDecision.declined',
            )),
            default => $this->furtherObstacle($submission, $round),
        };
    }

    protected function furtherObstacle(Submission $submission, ?ReviewRound $round): ?StateConflict
    {
        return null;
    }

    /** All other decisions need a submission that is not declined. */
    protected function revertsDecline(): bool
    {
        return false;
    }

    /** The system takes the others by itself. */
    public function isForEditors(): bool
    {
        return true;
    }

    // What it changes

    /** The stage the submission goes to, or null if it stays. */
    public function nextStage(Submission $submission): ?WorkflowStage
    {
        return null;
    }

    public function nextStatus(): ?SubmissionStatus
    {
        return null;
    }

    /** What is to be stored as the state of the review round. Null: what follows from its reviews. */
    public function roundStatus(ReviewRound $round): ?ReviewRoundStatus
    {
        return null;
    }

    // Who is told

    /** @return class-string<DecisionMail>|null null if the authors are not told */
    public function mailToAuthors(Submission $submission): ?string
    {
        return null;
    }

    /** @return Collection<int, ReviewAssignment> the reviews whose reviewers can be told */
    public function reviewsToAnswer(ReviewRound $round): Collection
    {
        return collect();
    }

    public function mailToReviewer(Decision $decision, ReviewAssignment $review): ?TemplateMail
    {
        return null;
    }

    // What goes along

    /** @return array<int, bool> file stages whose files are offered, and whether they are chosen from the start */
    public function filesFrom(): array
    {
        return [];
    }

    public function filesTo(): ?FileStage
    {
        return null;
    }

    /** The authors can be asked for the publication fee, if there is one. */
    public function asksForFee(): bool
    {
        return false;
    }

    // Texts

    /** What the translation keys of its texts begin with. */
    abstract protected function key(): string;

    public function label(Submission $submission): string
    {
        return __($this->key());
    }

    /** The same once it is made. Differs for recommendations: "Recommend Accept" was "Accept Submission". */
    public function madeLabel(Submission $submission): string
    {
        return $this->label($submission);
    }

    public function description(): string
    {
        return __($this->key().'.description');
    }

    /** What the history of the submission says, as a translation key. */
    public function logMessage(): string
    {
        return $this->key().'.log';
    }

    public function completedLabel(): string
    {
        return __($this->key().'.completed');
    }

    public function completedDescription(string $title): string
    {
        return __($this->key().'.completed.description', ['title' => $title]);
    }

    public function authorsHint(): string
    {
        return __($this->key().'.notifyAuthorsDescription');
    }

    public function reviewersHint(): string
    {
        return __('editor.submission.decision.notifyReviewers.description');
    }

    public function filesHint(): string
    {
        return '';
    }
}
