<?php

namespace App\Http\Requests;

use App\Enums\FileStage;
use App\Http\Requests\Concerns\FindsFileOwner;
use App\Models\SubmissionFile;
use Illuminate\Support\Str;

final class ListSubmissionFilesRequest extends ApiRequest
{
    use FindsFileOwner;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'fileStages' => ['array', 'list'],
            // Dependent files are listed by their parent.
            'fileStages.*' => [$this->enumRule(array_values(array_filter(FileStage::cases(), fn (FileStage $stage) => $stage !== FileStage::Dependent)))],
            'reviewRoundId' => ['integer'],
            'reviewAssignmentId' => ['integer'],
            'galleyId' => ['integer'],
            'publicationId' => ['integer'],
            'parentFileId' => ['integer'],
        ];
    }

    /** @return list<FileStage> */
    public function stages(): array
    {
        return array_map(fn (string $name) => $this->enumCase(FileStage::class, $name), $this->validated('fileStages', []));
    }

    /**
     * To which of the listed stages the user can add files.
     *
     * @return list<string>
     */
    public function stagesToAddTo(): array
    {
        $stages = $this->has('parentFileId') ? [FileStage::Dependent] : $this->stages();
        $canAdd = fn (FileStage $stage) => $this->user()->can('create', [SubmissionFile::class, $this->route('submission'), $stage, $this->findOwner($stage)]);

        return array_values(array_map(fn (FileStage $stage) => Str::camel($stage->name), array_filter($stages, $canAdd)));
    }
}
