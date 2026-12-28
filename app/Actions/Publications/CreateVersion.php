<?php

namespace App\Actions\Publications;

use App\Actions\Concerns\LocksSubmission;
use App\Actions\Submissions\UpdateCurrentPublication;
use App\Activity\ActivityLog;
use App\Enums\IssueAssignment;
use App\Enums\PublicationStatus;
use App\Enums\SubmissionLogEvent;
use App\Enums\VersionStage;
use App\Events\PublicationVersionCreated;
use App\Exceptions\StateConflict;
use App\Models\Affiliation;
use App\Models\Contributor;
use App\Models\CreditRole;
use App\Models\Publication;
use App\Models\Submission;
use App\Models\User;
use App\Publications\VersionNumbers;
use Illuminate\Support\Facades\DB;

/** Makes the next version of a submission: a copy of an earlier one that can be changed without touching it. */
final readonly class CreateVersion
{
    use LocksSubmission;

    /** How the journal was called when the version was published, see JournalIdentity. */
    private const array IDENTITY = [
        'journal_name', 'journal_abbreviation', 'journal_primary_locale',
        'publisher', 'publisher_location', 'online_issn', 'print_issn',
    ];

    public function __construct(
        private VersionNumbers $numbers,
        private CopyVersionFiles $copyFiles,
        private UpdateCurrentPublication $updateCurrent,
        private ActivityLog $log,
    ) {}

    /**
     * @param  VersionStage|null  $stage  null if it is the same as before
     * @param  bool  $isMinor  a small correction, e.g. 1.1 instead of 2.0
     * @param  list<int>|null  $reviewRoundIds  the rounds that the new version is the result of. Null for the only one that has no version yet
     */
    public function handle(Publication $source, ?VersionStage $stage, bool $isMinor, ?User $actor, ?array $reviewRoundIds = null): Publication
    {
        return DB::transaction(function () use ($source, $stage, $isMinor, $actor, $reviewRoundIds) {
            $submission = $this->lockVersions($source);

            if ($submission->isDraft()) {
                throw new StateConflict('submission_incomplete', __('editor.submission.workflowDecision.incomplete'));
            }

            $stage ??= $source->version_stage;
            $reviewRoundIds ??= $this->openRound($submission);
            // It is something new to cite, and not only a correction.
            $isNewWork = $submission->journal->doi_versioning && ! $isMinor;

            $version = $source->replicate(['date_published', 'last_modified', 'created_at', 'primary_contact_id', ...$isNewWork ? ['doi_id', ...self::IDENTITY] : []]);
            $version->fill([
                'status' => PublicationStatus::Queued,
                'source_publication_id' => $source->id,
                'last_modified' => now(),
                // Somebody has to look at it again, except what goes online ahead of its issue: that must not begin to wait for it.
                'issue_assignment' => $source->issue_assignment === IssueAssignment::BeforeIssue ? IssueAssignment::BeforeIssue : null,
                ...$stage === null
                    ? ['version_stage' => null, 'version_major' => null, 'version_minor' => null]
                    : $this->numbers->next($submission, $stage, $isMinor),
            ])->save();
            $version->setRelation('submission', $submission);

            $this->copyContributors($source, $version);
            $version->categories()->sync($source->categories()->pluck('categories.category_id'));

            foreach ([...$source->citations()->get(), ...$source->dataCitations()->get()] as $reference) {
                $reference->replicate()->fill(['publication_id' => $version->id])->save();
            }

            $this->copyFiles->handle($source, $version, keepDois: ! $isNewWork);

            $submission->reviewRounds()->whereKey($reviewRoundIds)->update(['publication_id' => $version->id]);
            $this->updateCurrent->handle($submission);

            $this->log->record($submission, SubmissionLogEvent::VersionCreated, $actor);
            PublicationVersionCreated::dispatch($version, $actor);

            return $version;
        });
    }

    /** @return list<int> none if it is not clear which one */
    private function openRound(Submission $submission): array
    {
        $ids = $submission->reviewRounds()->whereNull('publication_id')->pluck('review_round_id')->all();

        return count($ids) === 1 ? $ids : [];
    }

    private function copyContributors(Publication $source, Publication $version): void
    {
        foreach ($source->contributors()->with(['affiliations', 'roles', 'creditRoles'])->get() as $contributor) {
            /** @var Contributor $contributor */
            $copy = $contributor->replicate()->setRelations([])->fill(['publication_id' => $version->id]);
            $copy->save();

            $contributor->affiliations->each(fn (Affiliation $affiliation) => $affiliation->replicate()->fill(['author_id' => $copy->id])->save());
            $copy->roles()->attach($contributor->roles->modelKeys());
            $copy->creditRoles()->attach($contributor->creditRoles->mapWithKeys(fn (CreditRole $role) => [$role->id => ['credit_degree' => $role->credit->credit_degree]])->all());

            if ($contributor->id === $source->primary_contact_id) {
                $version->update(['primary_contact_id' => $copy->id]);
            }
        }
    }
}
