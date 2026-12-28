<?php

namespace App\Http\Requests;

use App\Enums\FileStage;
use App\Http\Requests\Concerns\NamesFileOwner;

final class CopySubmissionFileRequest extends ApiRequest
{
    use NamesFileOwner;

    public function rules(): array
    {
        return $this->stageRules();
    }

    protected function stages(): array
    {
        return [
            FileStage::Submission, FileStage::ReviewFile, FileStage::ReviewRevision, FileStage::CopyeditingDraft,
            FileStage::Copyedited, FileStage::ProductionReady, FileStage::Galley,
        ];
    }
}
