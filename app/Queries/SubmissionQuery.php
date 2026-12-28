<?php

namespace App\Queries;

use App\Access\AccessResolver;
use App\Enums\FileStage;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/** Loads what SubmissionSummaryResource and SubmissionResource show. */
final readonly class SubmissionQuery
{
    private const array RELATIONS = [
        'journal', 'currentReviewRound', 'currentPublication.contributors', 'currentPublication.section',
    ];

    public function __construct(private AccessResolver $access) {}

    /** @param Collection<int, Submission> $submissions of a page */
    public function prepare(Collection $submissions, User $user): void
    {
        $submissions->loadMissing(self::RELATIONS);
        $this->access->preload($user, $submissions);
    }

    /** One submission with its versions and what is known about its present stage. */
    public function complete(Submission $submission, User $user): Submission
    {
        $this->prepare(new Collection([$submission->loadVersions()]), $user);

        $submission->currentPublication?->loadExists('galleys as has_galleys');

        return $submission
            ->load('stageAssignments.userGroup.stages')
            ->loadExists([
                'files as has_copyedited_files' => fn (Builder $files) => $files->where('file_stage', FileStage::Copyedited),
            ]);
    }
}
