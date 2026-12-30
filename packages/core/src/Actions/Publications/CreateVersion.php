<?php

namespace Pkp\Core\Actions\Publications;

use Closure;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Actions\Submissions\UpdateCurrentPublication;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Events\PublicationVersionCreated;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\CreditRole;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\VersionCopy;
use Pkp\Core\Publications\VersionNumbers;

/** Makes the next version of a submission: a copy of an earlier one that can be changed without touching it. */
final readonly class CreateVersion
{
    use LocksSubmission;

    /** How the context was called when the version was published, see ContextIdentity. */
    private const array IDENTITY = [
        'journal_name', 'journal_abbreviation', 'journal_primary_locale',
        'publisher', 'publisher_location', 'code_type', 'code_value', 'online_issn', 'print_issn',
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
     * @param  Closure(VersionCopy): void  $copy  copies what only this application has: its ContentsOfVersion::copy()
     * @param  list<int>|null  $reviewRoundIds  the rounds that the new version is the result of. Null for the only one that has no version yet
     */
    public function handle(Publication $source, ?VersionStage $stage, bool $isMinor, ?User $actor, Closure $copy, ?array $reviewRoundIds = null): Publication
    {
        return DB::transaction(function () use ($source, $stage, $isMinor, $actor, $copy, $reviewRoundIds) {
            $submission = $this->lockVersions($source);

            if ($submission->isDraft()) {
                throw new StateConflict('submission_incomplete', __('editor.submission.workflowDecision.incomplete'));
            }

            $stage ??= $source->version_stage;
            $reviewRoundIds ??= $this->openRound($submission);
            // It is something new to cite, and not only a correction.
            $isNewWork = $submission->context->doi_versioning && ! $isMinor;

            $version = $source->replicate(['date_published', 'last_modified', 'created_at', 'primary_contact_id', ...$isNewWork ? ['doi_id', ...self::IDENTITY] : []]);
            $version->fill([
                'status' => PublicationStatus::Queued,
                'source_publication_id' => $source->id,
                'last_modified' => now(),
                ...$stage === null
                    ? ['version_stage' => null, 'version_major' => null, 'version_minor' => null]
                    : $this->numbers->next($submission, $stage, $isMinor),
            ])->save();
            $version->setRelation('submission', $submission);

            $contributorIds = $this->copyContributors($source, $version);
            $version->categories()->sync($source->categories()->pluck('categories.category_id'));

            foreach ([...$source->citations()->get(), ...$source->dataCitations()->get()] as $reference) {
                $reference->replicate()->fill(['publication_id' => $version->id])->save();
            }

            $this->copyFiles->handle($source, $version);

            $copy(new VersionCopy($source, $version, keepsDois: ! $isNewWork, contributorIds: $contributorIds));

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

    /** @return array<int, int> the new ids by the old ones */
    private function copyContributors(Publication $source, Publication $version): array
    {
        $ids = [];

        foreach ($source->contributors()->with(['affiliations', 'roles', 'creditRoles'])->get() as $contributor) {
            /** @var Contributor $contributor */
            $copy = $contributor->replicate()->setRelations([])->fill(['publication_id' => $version->id]);
            $copy->save();
            $ids[$contributor->id] = $copy->id;

            $contributor->affiliations->each(fn (Affiliation $affiliation) => $affiliation->replicate()->fill(['author_id' => $copy->id])->save());
            $copy->roles()->attach($contributor->roles->modelKeys());
            $copy->creditRoles()->attach($contributor->creditRoles->mapWithKeys(fn (CreditRole $role) => [$role->id => ['credit_degree' => $role->credit->credit_degree]])->all());

            if ($contributor->id === $source->primary_contact_id) {
                $version->update(['primary_contact_id' => $copy->id]);
            }
        }

        return $ids;
    }
}
