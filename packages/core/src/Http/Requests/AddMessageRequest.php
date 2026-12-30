<?php

namespace Pkp\Core\Http\Requests;

use Pkp\Core\Http\Requests\Concerns\AttachesFiles;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Rules\HasText;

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
