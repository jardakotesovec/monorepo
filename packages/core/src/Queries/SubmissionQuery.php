<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\Release;

/** Loads what SubmissionSummaryResource and SubmissionResource show. */
final readonly class SubmissionQuery
{
    private const array RELATIONS = [
        'context', 'currentReviewRound', 'currentPublication.contributors', 'currentPublication.section',
    ];

    public function __construct(private AccessResolver $access, private Release $release) {}

    /** @param Collection<int, Submission> $submissions of a page */
    public function prepare(Collection $submissions, User $user): void
    {
        $submissions->loadMissing([...self::RELATIONS, ...array_map(fn (string $name) => "currentPublication.$name", $this->release->relations())]);
        // For what a Release says about it, e.g. a date in the format of the context.
        $submissions->each(fn (Submission $submission) => $submission->currentPublication?->setRelation('submission', $submission));
        $this->access->preload($user, $submissions);
    }

    /** One submission with its versions and what is known about its present stage. */
    public function complete(Submission $submission, User $user): Submission
    {
        $this->prepare(new Collection([$submission->loadVersions()]), $user);

        $submission->currentPublication?->loadExists('representations as has_representations');

        return $submission
            ->load('stageAssignments.userGroup.stages')
            ->loadExists([
                'files as has_copyedited_files' => fn (Builder $files) => $files->where('file_stage', FileStage::Copyedited),
            ]);
    }
}
