<?php

namespace App\Http\Requests;

use App\Enums\FileStage;
use App\Enums\MediaVariant;
use App\Http\Requests\Concerns\DescribesFile;
use App\Http\Requests\Concerns\NamesFileOwner;
use Illuminate\Validation\Rule;

final class StoreSubmissionFileRequest extends ApiRequest
{
    use DescribesFile, NamesFileOwner;

    public function rules(): array
    {
        $isMedia = $this->stage() === FileStage::Media;

        return [
            'uploadId' => $this->uploadRules(),
            ...$this->stageRules(),
            ...$this->descriptionRules($this->route('submission'), $this->stage()),
            'variantType' => [Rule::requiredIf($isMedia), Rule::prohibitedIf(! $isMedia), $this->enumRule(MediaVariant::class)],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [$this->checkVariant(...)];
    }

    protected function stages(): array
    {
        // Messages, JATS and the body text have endpoints of their own.
        return [
            FileStage::Submission, FileStage::ReviewFile, FileStage::ReviewAttachment, FileStage::ReviewRevision,
            FileStage::CopyeditingDraft, FileStage::Copyedited, FileStage::ProductionReady, FileStage::Galley,
            FileStage::Dependent, FileStage::Media,
        ];
    }
}
