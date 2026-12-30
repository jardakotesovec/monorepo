<?php

namespace Pkp\Core\Http\Requests;

use Pkp\Core\Enums\FileStage;
use Pkp\Core\Http\Requests\Concerns\NamesFileOwner;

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
            FileStage::Submission, ...$this->ofReviews(), FileStage::CopyeditingDraft, FileStage::Copyedited,
            FileStage::ProductionReady, FileStage::Galley,
        ];
    }
}
