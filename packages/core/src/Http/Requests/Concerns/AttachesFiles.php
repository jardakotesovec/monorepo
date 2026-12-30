<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;

/**
 * For messages with files: one's own `uploadIds`, `submissionFileIds` of the
 * submission and `libraryFileIds`.
 */
trait AttachesFiles
{
    /**
     * @param  string  $prefix  where the lists are in the body, e.g. 'letters.authors.'
     * @param  list<FileStage>|null  $stages  of the submission files that can be chosen, null for all
     * @return array<string, list<mixed>>
     */
    protected function attachmentRules(string $prefix = '', ?array $stages = null, bool $withLibrary = false): array
    {
        $exist = fn (Closure $find) => function (string $attribute, mixed $value, Closure $fail) use ($find) {
            if (is_int($value) && $find($value) === null) {
                $fail('validation.exists')->translate();
            }
        };

        return [
            "{$prefix}uploadIds" => ['array', 'max:50'],
            "{$prefix}uploadIds.*" => ['integer:strict', 'distinct', $exist($this->findUpload(...))],
            "{$prefix}submissionFileIds" => ['array', 'max:50'],
            "{$prefix}submissionFileIds.*" => ['integer:strict', 'distinct', $exist(fn (int $id) => $this->findSubmissionFile($id, $stages))],
            ...($withLibrary ? [
                "{$prefix}libraryFileIds" => ['array', 'max:50'],
                "{$prefix}libraryFileIds.*" => ['integer:strict', 'distinct', $exist($this->findLibraryFile(...))],
            ] : []),
        ];
    }

    /** @return list<TemporaryFile|SubmissionFile|LibraryFile> after validation */
    protected function attachments(string $prefix = ''): array
    {
        return array_values(array_filter([
            ...array_map($this->findUpload(...), $this->validated("{$prefix}uploadIds", [])),
            ...array_map($this->findSubmissionFile(...), $this->validated("{$prefix}submissionFileIds", [])),
            ...array_map($this->findLibraryFile(...), $this->validated("{$prefix}libraryFileIds", [])),
        ]));
    }

    private function findUpload(int $id): ?TemporaryFile
    {
        return app(Uploads::class)->find($id, $this->user());
    }

    /** @param list<FileStage>|null $stages */
    private function findSubmissionFile(int $id, ?array $stages = null): ?SubmissionFile
    {
        /** @var Submission $submission */
        $submission = $this->route('submission');
        $file = $submission->files()->with(['file', 'genre'])->when($stages !== null, fn (Builder $files) => $files->inStage(...$stages))->find($id);

        return $file && $this->user()->can('copy', $file) ? $file : null;
    }

    private function findLibraryFile(int $id): ?LibraryFile
    {
        /** @var Submission $submission */
        $submission = $this->route('submission');

        return LibraryFile::query()
            ->where('context_id', $submission->context_id)
            ->where(fn (Builder $files) => $files->whereNull('submission_id')->orWhere('submission_id', $submission->id))
            ->find($id);
    }
}
