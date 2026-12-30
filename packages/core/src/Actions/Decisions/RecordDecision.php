<?php

namespace Pkp\Core\Actions\Decisions;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Actions\Files\CopySubmissionFile;
use Pkp\Core\Actions\Review\OpenReviewRound;
use Pkp\Core\Actions\Review\UpdateReviewRoundStatus;
use Pkp\Core\Actions\Submissions\MoveToStage;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Decisions\DecisionInput;
use Pkp\Core\Decisions\DecisionKind;
use Pkp\Core\Decisions\PossibleDecision;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\DecisionRecorded;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;

/**
 * Records what an editor decided or recommended and does all that follows from
 * it, or nothing at all. What follows is said by the DecisionRules of the type.
 *
 *     $record->handle($submission, DecisionType::Accept, $editor, new DecisionInput(
 *         toAuthors: new Letter($subject, $body), files: $revisions));
 */
final readonly class RecordDecision
{
    use LocksSubmission;

    public function __construct(
        private MoveToStage $move,
        private OpenReviewRound $openRound,
        private DiscardReviewRound $discardRound,
        private UpdateReviewRoundStatus $updateRound,
        private CopySubmissionFile $copyFile,
        private SendDecisionLetters $letters,
        private ActivityLog $log,
        private Notifier $notifier,
    ) {}

    public function handle(Submission $submission, DecisionKind $type, User $editor, DecisionInput $input = new DecisionInput): Decision
    {
        return DB::transaction(function () use ($submission, $type, $editor, $input) {
            $this->lock($submission);

            $possible = new PossibleDecision($submission, $type);
            $possible->assertPossible($input->reviewRoundId);

            $decision = $possible->draft($editor);
            $decision->save();
            $this->log->record($submission, $possible->rules->isRecommendation() ? SubmissionLogEvent::RecommendationMade : SubmissionLogEvent::DecisionMade, $editor, [
                'editor_id' => $editor->id,
                'editor_name' => $editor->name(),
                'decision' => $possible->rules->label($submission),
                'round' => $possible->round?->round,
            ], $possible->rules->logMessage());

            // Before anything changes: some reviews are gone afterwards.
            $this->letters->handle($possible, $decision, $editor, $input);
            $this->apply($possible, $decision, $editor, $input);

            DecisionRecorded::dispatch($decision, $possible->fee() === null ? null : $input->requestFee);

            return $decision;
        });
    }

    private function apply(PossibleDecision $possible, Decision $decision, User $editor, DecisionInput $input): void
    {
        [$submission, $rules, $round] = [$possible->submission, $possible->rules, $possible->round];
        // Both depend on the present stage.
        $next = $rules->nextStage($submission);
        $authors = $possible->authors();

        if ($status = $rules->nextStatus()) {
            $submission->update(['status' => $status]);
        }

        if ($round && $rules->discardsRound()) {
            // Decisions go with their round, but this one stays.
            $decision->update(['review_round_id' => null]);
            $this->discardRound->handle($round, $editor);
        } elseif ($round = $rules->roundToConclude($submission, $round)) {
            $status = $rules->roundStatus($round);

            if ($status !== null || $rules->revertsDecline()) {
                $round->update(['status' => $status]);
            }

            $this->updateRound->handle($round);
        }

        $newRound = $rules->opensRound() ? $this->openRound->handle($submission, $submission->stage_id, $editor) : null;

        if ($next) {
            $this->move->handle($submission, $next, $editor);
        }

        $submission->unsetRelation('currentReviewRound');
        $this->copyFiles($possible, $input, $editor, $newRound);
        $this->notifyAuthors($possible, $authors);
    }

    private function copyFiles(PossibleDecision $possible, DecisionInput $input, User $editor, ?ReviewRound $newRound): void
    {
        $stage = $possible->rules->filesTo();

        if ($stage === null) {
            return;
        }

        $owner = $stage->ownerClass() === ReviewRound::class ? $newRound ?? $possible->submission->currentReviewRound()->first() : null;

        foreach ($input->files as $file) {
            $this->copyFile->handle($file->setRelation('submission', $possible->submission), $stage, $editor, $owner);
        }
    }

    /**
     * They find in their notifications what they have to do, until somebody decides again. That can also be what was
     * asked before, when a declined submission or an earlier round is taken up again.
     *
     * @param  Collection<int, User>  $authors
     */
    private function notifyAuthors(PossibleDecision $possible, Collection $authors): void
    {
        if ($possible->rules->isRecommendation()) {
            return;
        }

        $submission = $possible->submission;
        $this->notifier->clear($submission, [
            NotificationType::DecisionRequestRevisions, NotificationType::DecisionRequestResubmission, NotificationType::RevisionsPending,
        ]);

        if ($submission->stage_id->isReview() && $request = $submission->currentReviewRound()->first()?->status?->request()) {
            $this->notifier->send($request, $submission->context, $authors, $submission);
        }
    }
}
