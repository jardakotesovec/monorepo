<?php

namespace Pkp\Core\Http\Requests;

use Pkp\Core\Http\Requests\Concerns\DescribesFile;

final class ReviseSubmissionFileRequest extends ApiRequest
{
    use DescribesFile;

    public function rules(): array
    {
        $file = $this->route('file');

        return [
            'uploadId' => $this->uploadRules(),
            ...$this->descriptionRules($this->route('submission'), $file->file_stage, $file->genre_id),
        ];
    }
}
