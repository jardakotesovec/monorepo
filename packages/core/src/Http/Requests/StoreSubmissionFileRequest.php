<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Validation\Rule;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\MediaVariant;
use Pkp\Core\Http\Requests\Concerns\DescribesFile;
use Pkp\Core\Http\Requests\Concerns\NamesFileOwner;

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
            FileStage::Submission, ...$this->ofReviews(), FileStage::ReviewAttachment,
            FileStage::CopyeditingDraft, FileStage::Copyedited, FileStage::ProductionReady, FileStage::Galley,
            FileStage::Dependent, FileStage::Media,
        ];
    }
}
