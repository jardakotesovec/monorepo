<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AttachesFiles;
use App\Models\SubmissionFile;
use App\Models\TemporaryFile;
use App\Rules\HasText;

final class AddMessageRequest extends ApiRequest
{
    use AttachesFiles;

    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'max:65535', new HasText],
            ...$this->attachmentRules(),
        ];
    }

    /** @return list<TemporaryFile|SubmissionFile> */
    public function files(): array
    {
        return $this->attachments();
    }
}
