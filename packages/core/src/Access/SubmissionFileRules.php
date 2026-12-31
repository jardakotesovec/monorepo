<?php

namespace Pkp\Core\Access;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\SubmissionPermission as S;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\EditorialTaskParticipant;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Review\ReviewAction;

/**
 * What one user may do with the files of one submission. Get it with
 * $user->fileRulesFor($submission).
 *
 * The rules of SubmissionFilePolicy, in a class of their own: they need to load
 * things once for many files, and onlyVisible() has to say the same as canView().
 *
 * - The editorial team works with the files of the workflow stages they have.
 * - Authors read what is meant for them (AUTHOR_READS), and hand in files while
 *   the submission is a draft or when revisions were asked for.
 * - Reviewers read the files they were given and attach files to their review
 *   as long as they can write it.
 * - Files in a discussion are for those who take part in it.
 * - A dependent file, e.g. an image of a web page, follows its parent.
 *
 * isAnonymous() and showsUploader() say what must not be told about a file that
 * somebody may read. Use nameFor() wherever a file name leaves the server.
 */
final class SubmissionFileRules
{
    private const array AUTHOR_READS = [
        FileStage::Submission, FileStage::ReviewRevision, FileStage::InternalReviewRevision, FileStage::DecisionAttachment, FileStage::Copyedited,
        FileStage::Galley, FileStage::Jats, FileStage::BodyText, FileStage::Media,
    ];

    /** What reviewers get. */
    private const array FOR_REVIEW = [FileStage::ReviewFile, FileStage::InternalReviewFile];

    /** Decisions like these: after them the authors can send new files in the last round. */
    private const array INVITES_REVISIONS = [
        DecisionType::Accept, DecisionType::RequestRevisions, DecisionType::RequestResubmission, DecisionType::NewReviewRound,
    ];

    /** @var array{confirmed: list<int>, inWork: list<int>, all: list<int>} the user's own reviews */
    private array $ownReviews {
        get => $this->ownReviews ??= $this->loadOwnReviews();
    }

    /** @var list<int> */
    private array $filesToReview {
        get => $this->filesToReview ??= $this->loadFilesToReview();
    }

    /** @var list<int> reviews the author gets to read with the name of the reviewer */
    private array $openReviews {
        get => $this->openReviews ??= $this->authorStages() !== []
            ? $this->reviews()->whereIn('stage_id', $this->authorStages())->released()->pluck('review_id')->all()
            : [];
    }

    /** @var list<int> messages in the discussions the user takes part in */
    private array $messages {
        get => $this->messages ??= $this->loadMessages();
    }

    /** @var list<int> versions that readers have */
    private array $published {
        get => $this->published ??= $this->submission->publications()->where('status', PublicationStatus::Published)->pluck('publication_id')->all();
    }

    /** @var list<int> what readers get of versions that are online or about to be */
    private array $lockedRepresentations {
        get => $this->lockedRepresentations ??= $this->loadLockedRepresentations();
    }

    /** The round in which authors can hand in files now, 0 if there is none. */
    private int $roundForRevisions {
        get => $this->roundForRevisions ??= $this->loadRoundForRevisions();
    }

    /** @var array<int, list<int>> see ownersManaged() */
    private array $owners = [];

    public function __construct(
        private readonly User $user,
        private readonly Submission $submission,
        private readonly SubmissionAccess $access,
    ) {}

    /**
     * Works with all files of this kind as a member of the editorial team. Attachments of reviews and of decisions can
     * belong to several review stages; for somebody who works in one of them see ownersManaged().
     */
    public function manages(FileStage $stage): bool
    {
        return match ($stage) {
            FileStage::ReviewAttachment, FileStage::DecisionAttachment => $this->isEveryReviewStage($this->managedStages($stage)),
            FileStage::Galley => $this->access->has(S::ManageGalleys, WorkflowStage::Production),
            FileStage::Note => $this->access->has(S::ManageNotes),
            FileStage::Discussion => $this->access->has(S::ManageDiscussions),
            FileStage::Dependent => false,
            default => $this->access->has(S::ManageFiles, $stage->workflowStage()),
        };
    }

    public function canView(SubmissionFile $file): bool
    {
        return $this->readsAllOf($file->file_stage) || match ($file->file_stage) {
            FileStage::ReviewFile, FileStage::InternalReviewFile => in_array($file->id, $this->filesToReview, true),
            FileStage::ReviewAttachment => in_array($file->assoc_id, [...$this->ownReviews['all'], ...$this->openReviews, ...$this->ownersManaged($file->file_stage)], true)
                || ($file->viewable && $this->isAuthorOfReviewed($file->assoc_id)),
            FileStage::DecisionAttachment => in_array($file->assoc_id, $this->ownersManaged($file->file_stage), true),
            FileStage::Discussion => in_array($file->assoc_id, $this->messages, true),
            FileStage::Dependent => $file->owner instanceof SubmissionFile && $this->canView($file->owner),
            default => false,
        };
    }

    /**
     * The same rule as canView() in SQL. Dependent files are left out, ask for
     * those of a file that the user can view.
     *
     * @param  Builder<SubmissionFile>  $query
     */
    public function onlyVisible(Builder $query): void
    {
        $query->where(function (Builder $query) {
            $query->whereIn('file_stage', array_filter(FileStage::used(), $this->readsAllOf(...)));

            if ($this->filesToReview !== []) {
                $query->orWhere(fn (Builder $query) => $query
                    ->whereIn('file_stage', self::FOR_REVIEW)->whereIn('submission_file_id', $this->filesToReview));
            }

            if (! $this->readsAllOf(FileStage::ReviewAttachment)) {
                $query->orWhere(fn (Builder $query) => $query
                    ->where('file_stage', FileStage::ReviewAttachment)
                    ->where(fn (Builder $query) => $query
                        ->whereIn('assoc_id', [...$this->ownReviews['all'], ...$this->openReviews, ...$this->ownersManaged(FileStage::ReviewAttachment)])
                        ->when($this->authorStages(), fn (Builder $query) => $query->orWhere(fn (Builder $query) => $query
                            ->where('viewable', 1)->whereIn('assoc_id', $this->reviews()->whereIn('stage_id', $this->authorStages())->select('review_id'))))));
            }

            if ($ids = $this->ownersManaged(FileStage::DecisionAttachment)) {
                $query->orWhere(fn (Builder $query) => $query->where('file_stage', FileStage::DecisionAttachment)->whereIn('assoc_id', $ids));
            }

            if (! $this->readsAllOf(FileStage::Discussion)) {
                $query->orWhere(fn (Builder $query) => $query
                    ->where('file_stage', FileStage::Discussion)->whereIn('assoc_id', $this->messages));
            }
        });
    }

    /**
     * Add a file to a stage.
     *
     * @param  Model|null  $owner  what the file is attached to, see FileStage::ownerClass()
     */
    public function canAdd(FileStage $stage, ?Model $owner = null): bool
    {
        return match ($stage) {
            FileStage::Dependent => $owner instanceof SubmissionFile && $this->canReplace($owner),
            // To a message of one's own.
            FileStage::Discussion => $this->manages($stage)
                || ($owner instanceof Note && $owner->user_id === $this->user->id && in_array($owner->id, $this->messages, true)),
            default => $this->canAddTo($stage, $owner?->getKey()),
        };
    }

    /** Put another file in its place, or delete it. */
    public function canReplace(SubmissionFile $file): bool
    {
        return match ($file->file_stage) {
            FileStage::Dependent => $file->owner instanceof SubmissionFile && $this->canReplace($file->owner),
            FileStage::Discussion => $this->manages(FileStage::Discussion) || ($this->isUploader($file) && $this->canView($file)),
            default => $this->canAddTo($file->file_stage, $file->assoc_id),
        };
    }

    /** Change its name, type and description. Authors can still do this after they have submitted. */
    public function canUpdate(SubmissionFile $file): bool
    {
        return $this->canReplace($file)
            || ($this->isUploader($file)
                && in_array($file->file_stage, [FileStage::Submission, FileStage::ReviewRevision, FileStage::InternalReviewRevision], true)
                && $this->access->isAuthor($file->file_stage->workflowStage()));
    }

    /** Take it to another stage. Whether files can be added there is a question of its own. */
    public function canCopy(SubmissionFile $file): bool
    {
        return $this->access->has(S::ManageFiles) && $this->canView($file);
    }

    /**
     * Name and description could tell who wrote the submission, or who reviewed it.
     */
    public function isAnonymous(SubmissionFile $file): bool
    {
        if ($this->isUploader($file)) {
            return false;
        }

        return match ($file->file_stage) {
            FileStage::Discussion => false,
            FileStage::ReviewAttachment => ! $this->access->has(S::ViewReviewerIdentity)
                && ! in_array($file->assoc_id, [...$this->ownReviews['all'], ...$this->openReviews], true),
            default => ! $this->access->has(S::ViewAuthorIdentity),
        };
    }

    /**
     * The name of the file, or one that tells nothing.
     *
     * @param  string|null  $name  the one it had before, for an earlier version
     */
    public function nameFor(SubmissionFile $file, ?string $name = null): string
    {
        if (! $this->isAnonymous($file)) {
            return $name ?? (string) $file->name;
        }

        return str(implode(' ', array_filter([
            (string) $this->submission->context->acronym,
            __('submission.list.reviewAssignment'),
            $this->submission->id,
            (string) $file->genre?->name,
            $file->id,
        ])))->slug()->value();
    }

    /** Who uploaded files is for the editorial team. */
    public function showsUploader(SubmissionFile $file): bool
    {
        return $this->isUploader($file)
            || ($this->access->isEditorial() && $this->access->has(S::ViewAuthorIdentity) && $this->access->has(S::ViewReviewerIdentity));
    }

    private function readsAllOf(FileStage $stage): bool
    {
        return $this->manages($stage)
            || (in_array($stage, self::AUTHOR_READS, true) && $this->isAuthorOf($stage));
    }

    private function canAddTo(FileStage $stage, ?int $ownerId): bool
    {
        // As in PublicationPolicy::manageFullText().
        if (in_array($stage, [FileStage::Jats, FileStage::BodyText], true) && in_array($ownerId, $this->published, true)) {
            return false;
        }

        // Authors change what readers get only if they can edit the submission, and as long as nobody has it, see PublicationPolicy.
        if ($stage->ownerClass() === ApplicationDefinition::current()->representation() && ! $this->access->isEditorial()
            && (! $this->access->has(S::EditMetadata) || in_array($ownerId, $this->lockedRepresentations, true))) {
            return false;
        }

        // These are parts of a version, which not everybody who works with files may change.
        $isPartOfVersion = $stage->ownerClass() === Publication::class;

        return ($this->manages($stage) && (! $isPartOfVersion || $this->access->has(S::EditMetadata, WorkflowStage::Production))) || match ($stage) {
            FileStage::Submission => $this->submission->isDraft() && $this->access->isAuthor(WorkflowStage::first()),
            FileStage::ReviewRevision, FileStage::InternalReviewRevision => $this->access->isAuthor($stage->workflowStage())
                && $ownerId !== null && $ownerId === $this->roundForRevisions,
            FileStage::ReviewAttachment => in_array($ownerId, [...$this->ownReviews['inWork'], ...$this->ownersManaged($stage)], true),
            FileStage::DecisionAttachment => in_array($ownerId, $this->ownersManaged($stage), true),
            default => false,
        };
    }

    /** @return list<WorkflowStage> the review stages in which the user works with such files */
    private function managedStages(FileStage $stage): array
    {
        return array_values(array_filter(WorkflowStage::reviews(), fn (WorkflowStage $review) => $this->access->has(S::ManageFiles, $review)
            && ($stage !== FileStage::ReviewAttachment || $this->access->has(S::ManageReviews, $review))));
    }

    /**
     * For those who work in one of several review stages: the reviews, or for decisions the rounds, in that stage.
     *
     * @return list<int>
     */
    private function ownersManaged(FileStage $stage): array
    {
        $managed = $this->managedStages($stage);

        return $managed === [] || $this->isEveryReviewStage($managed) ? [] : $this->owners[$stage->value] ??= ($stage === FileStage::ReviewAttachment
            ? $this->reviews()->whereIn('stage_id', $managed)->pluck('review_id')
            : ReviewRound::query()->without('settingRows')->where('submission_id', $this->submission->id)->whereIn('stage_id', $managed)->pluck('review_round_id'))->all();
    }

    /** @return list<WorkflowStage> */
    private function authorStages(): array
    {
        return array_values(array_filter(WorkflowStage::reviews(), $this->access->isAuthor(...)));
    }

    /** @param list<WorkflowStage> $stages */
    private function isEveryReviewStage(array $stages): bool
    {
        return $stages !== [] && $stages === WorkflowStage::reviews();
    }

    private function isAuthorOf(FileStage $stage): bool
    {
        return $stage === FileStage::DecisionAttachment
            ? $this->isEveryReviewStage($this->authorStages())
            : $this->access->isAuthor($stage->workflowStage());
    }

    private function isAuthorOfReviewed(?int $reviewId): bool
    {
        $stages = $this->authorStages();

        return $this->isEveryReviewStage($stages) || $this->reviews()->whereIn('stage_id', $stages)->whereKey($reviewId)->exists();
    }

    private function isUploader(SubmissionFile $file): bool
    {
        return $file->uploader_user_id === $this->user->id;
    }

    /** @return Builder<ReviewAssignment> */
    private function reviews(): Builder
    {
        return ReviewAssignment::query()->without('settingRows')->where('submission_id', $this->submission->id);
    }

    /** @return array{confirmed: list<int>, inWork: list<int>, all: list<int>} */
    private function loadOwnReviews(): array
    {
        $reviews = $this->access->isReviewer()
            ? $this->reviews()->active()->where('reviewer_id', $this->user->id)->get()->each->setRelation('submission', $this->submission)
            : collect();

        return [
            'all' => $reviews->pluck('review_id')->all(),
            'confirmed' => $reviews->whereNotNull('date_confirmed')->pluck('review_id')->all(),
            'inWork' => $reviews->filter(ReviewAction::Write->isPossible(...))->pluck('review_id')->all(),
        ];
    }

    /** @return list<int> */
    private function loadFilesToReview(): array
    {
        if (! $this->access->isReviewer()) {
            return [];
        }

        $onlyAfterAccepting = $this->submission->context->restrict_reviewer_file_access;

        return DB::table('review_files')
            ->whereIn('review_id', $this->ownReviews[$onlyAfterAccepting ? 'confirmed' : 'all'])
            ->pluck('submission_file_id')
            ->all();
    }

    /** @return list<int> */
    private function loadMessages(): array
    {
        $tasks = EditorialTask::query()
            ->whereBelongsTo($this->submission)
            ->whereIn('edit_task_id', EditorialTaskParticipant::query()->where('user_id', $this->user->id)->select('edit_task_id'));

        return $this->access->isNone() ? [] : Note::query()
            ->where('assoc_type', (new EditorialTask)->getMorphClass())
            ->whereIn('assoc_id', $tasks->select('edit_task_id'))
            ->pluck('note_id')
            ->all();
    }

    private function loadRoundForRevisions(): int
    {
        $last = ReviewRound::query()->without('settingRows')
            ->where('submission_id', $this->submission->id)
            ->withExists(['decisions as invites_revisions' => fn (Builder $query) => $query->whereIn('decision', app(Decisions::class)->like(...self::INVITES_REVISIONS))])
            ->newestFirst()
            ->first();

        return $last?->getAttribute('invites_revisions') ? $last->id : 0;
    }

    /** @return list<int> */
    private function loadLockedRepresentations(): array
    {
        $locked = $this->submission->publications()->get()->filter(fn (Publication $publication) => $publication->status->isLocked());

        return $locked->flatMap(fn (Publication $publication) => $publication->representations()->pluck(
            $publication->representations()->getRelated()->getQualifiedKeyName(),
        ))->all();
    }
}
