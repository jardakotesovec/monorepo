<?php

namespace Pkp\Core\Decisions;

use Illuminate\Support\Collection;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Mail\Decisions\DecisionMail;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

/**
 * What one type of decision is about: when it can be taken, what it changes,
 * who is told and which files go along. RecordDecision does what is said here.
 *
 * Who may decide is said in DecisionPolicy.
 */
abstract class DecisionRules
{
    final public function __construct(
        public readonly DecisionKind $kind,
        /** The one it is about, in an application with several. */
        protected readonly WorkflowStage $review = WorkflowStage::Review,
    ) {}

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
    public function revertsDecline(): bool
    {
        return false;
    }

    /** Advice to the deciding editor. It does not move the submission. */
    public function isRecommendation(): bool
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

    /** The round whose state changes: the present one, if the submission is in review. */
    public function roundToConclude(Submission $submission, ?ReviewRound $present): ?ReviewRound
    {
        return $present;
    }

    /** What is to be stored as its state. Null: what follows from its reviews. */
    public function roundStatus(ReviewRound $round): ?ReviewRoundStatus
    {
        return null;
    }

    /** The submission gets another review round in its stage. */
    public function opensRound(): bool
    {
        return false;
    }

    /** The present round is taken back with its reviews. */
    public function discardsRound(): bool
    {
        return false;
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
