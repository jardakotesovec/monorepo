<?php

namespace Pkp\Core\Queries;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Files\FileOwners;
use Pkp\Core\Http\Requests\ListSubmissionFilesRequest;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/** The files of a submission that a user may see. */
final readonly class SubmissionFileQuery
{
    /**
     * For SubmissionFileResource. Only the review round itself is needed, not its settings.
     *
     * @return array<array-key, mixed>
     */
    public static function relations(): array
    {
        return ['file', 'genre', 'uploader', 'reviewRounds' => fn (Builder $query) => $query->without('settingRows')];
    }

    /** @return Collection<int, SubmissionFile> oldest first */
    public function get(Submission $submission, User $user, ListSubmissionFilesRequest $filters): Collection
    {
        if ($filters->has('parentFileId')) {
            return $this->dependentFiles($submission, $user, $filters->integer('parentFileId'));
        }

        $query = $submission->files()->with(self::relations())->orderBy('submission_file_id');
        $user->fileRulesFor($submission)->onlyVisible($query->getQuery());

        if ($stages = $filters->stages()) {
            $query->inStage(...$stages);
        }

        if ($filters->has('reviewRoundId')) {
            $query->whereHas('reviewRounds', fn (Builder $query) => $query->whereKey($filters->integer('reviewRoundId')));
        }

        foreach (Arr::except(FileOwners::all(), ['reviewRoundId', 'parentFileId']) as $filter => $owner) {
            if ($filters->has($filter)) {
                $query->where('assoc_type', (new $owner)->getMorphClass())->where('assoc_id', $filters->integer($filter));
            }
        }

        return $query->get();
    }

    /** @return Collection<int, SubmissionFile> */
    private function dependentFiles(Submission $submission, User $user, int $parentId): Collection
    {
        $parent = $submission->files()->findOrFail($parentId);
        abort_unless($user->can('view', $parent), 403);

        return $submission->files()
            ->with(self::relations())
            ->inStage(FileStage::Dependent)
            ->where('assoc_type', $parent->getMorphClass())
            ->where('assoc_id', $parent->id)
            ->orderBy('submission_file_id')
            ->get()
            ->each(fn (SubmissionFile $file) => $file->setRelation('owner', $parent));
    }
}
