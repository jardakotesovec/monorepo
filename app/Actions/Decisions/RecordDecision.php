<?php

namespace App\Actions\Decisions;

use App\Actions\Concerns\LocksSubmission;
use App\Actions\Files\CopySubmissionFile;
use App\Actions\Payments\RecordPublicationFee;
use App\Actions\Payments\RequestPublicationFee;
use App\Actions\Review\OpenReviewRound;
use App\Actions\Review\UpdateReviewRoundStatus;
use App\Actions\Submissions\MoveToStage;
use App\Activity\ActivityLog;
use App\Decisions\DecisionInput;
use App\Decisions\PossibleDecision;
use App\Enums\DecisionType;
use App\Enums\FileStage;
use App\Enums\NotificationType;
use App\Enums\PublicationFeeStatus;
use App\Enums\SubmissionLogEvent;
use App\Enums\WorkflowStage;
use App\Events\DecisionRecorded;
use App\Models\Decision;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\Notifier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
        private RequestPublicationFee $requestFee,
        private RecordPublicationFee $recordFee,
        private ActivityLog $log,
        private Notifier $notifier,
    ) {}

    public function handle(Submission $submission, DecisionType $type, User $editor, DecisionInput $input = new DecisionInput): Decision
    {
        return DB::transaction(function () use ($submission, $type, $editor, $input) {
            $this->lock($submission);

            $possible = new PossibleDecision($submission, $type);
            $possible->assertPossible($input->reviewRoundId);

            $decision = $possible->draft($editor);
            $decision->save();
            $this->log->record($submission, $type->isRecommendation() ? SubmissionLogEvent::RecommendationMade : SubmissionLogEvent::DecisionMade, $editor, [
                'editor_id' => $editor->id,
                'editor_name' => $editor->name(),
                'decision' => $possible->rules->label($submission),
                'round' => $possible->round?->round,
            ], $possible->rules->logMessage());

            // Before anything changes: some reviews are gone afterwards.
            $this->letters->handle($possible, $decision, $editor, $input);
            $this->apply($possible, $decision, $editor, $input);

            DecisionRecorded::dispatch($decision);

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

        if ($possible->type === DecisionType::CancelReviewRound && $round) {
            // Decisions go with their round, but this one stays.
            $decision->update(['review_round_id' => null]);
            $this->discardRound->handle($round, $editor);
        } elseif ($round = $this->concludedRound($possible)) {
            $status = $rules->roundStatus($round);

            if ($status !== null || $possible->type === DecisionType::RevertDecline) {
                $round->update(['status' => $status]);
            }

            $this->updateRound->handle($round);
        }

        $newRound = $possible->type === DecisionType::NewReviewRound ? $this->openRound->handle($submission, $editor) : null;

        if ($next) {
            $this->move->handle($submission, $next, $editor);
        }

        $submission->unsetRelation('currentReviewRound');
        $this->copyFiles($possible, $input, $editor, $newRound);
        $this->notifyAuthors($possible, $authors);

        if ($input->requestFee !== null && $possible->fee()) {
            $input->requestFee
                ? $this->requestFee->handle($submission)
                : $this->recordFee->handle($submission, PublicationFeeStatus::Waived, $editor);
        }
    }

    /** The round whose state changes. When the submission returns from copyediting, that is the last one. */
    private function concludedRound(PossibleDecision $possible): ?ReviewRound
    {
        return match (true) {
            $possible->type === DecisionType::NewReviewRound => null,
            $possible->type === DecisionType::BackFromCopyediting => $possible->submission->currentReviewRound()->first(),
            default => $possible->round,
        };
    }

    private function copyFiles(PossibleDecision $possible, DecisionInput $input, User $editor, ?ReviewRound $newRound): void
    {
        $stage = $possible->rules->filesTo();

        if ($stage === null) {
            return;
        }

        $owner = $stage === FileStage::ReviewFile ? $newRound ?? $possible->submission->currentReviewRound()->first() : null;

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
        if ($possible->type->isRecommendation()) {
            return;
        }

        $submission = $possible->submission;
        $this->notifier->clear($submission, [
            NotificationType::DecisionRequestRevisions, NotificationType::DecisionRequestResubmission, NotificationType::RevisionsPending,
        ]);

        if ($submission->stage_id === WorkflowStage::Review && $request = $submission->currentReviewRound()->first()?->status?->request()) {
            $this->notifier->send($request, $submission->journal, $authors, $submission);
        }
    }
}
