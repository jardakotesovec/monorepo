<?php

namespace App\Http\Requests\Review;

use App\Decisions\Letter;
use App\Decisions\PossibleDecision;
use App\Enums\WorkflowStage;
use App\Http\Requests\ApiRequest;
use App\Http\Requests\Concerns\AttachesFiles;
use App\Rules\HasText;
use Illuminate\Validation\Rule;

/** An email to the authors about the reviews of a round. */
final class WriteToAuthorsRequest extends ApiRequest
{
    use AttachesFiles;

    public function rules(): array
    {
        return [
            'message' => ['required', 'array:subject,body,locale,cc,bcc,uploadIds,submissionFileIds,libraryFileIds'],
            'message.subject' => ['required', 'string', 'max:255'],
            'message.body' => ['required', 'string', new HasText],
            'message.locale' => ['nullable', Rule::in($this->route('submission')->journal->locales())],
            'message.cc' => ['array', 'max:20'],
            'message.cc.*' => ['email'],
            'message.bcc' => ['array', 'max:20'],
            'message.bcc.*' => ['email'],
            ...$this->attachmentRules('message.', PossibleDecision::attachableStages(WorkflowStage::Review), withLibrary: true),
        ];
    }

    public function letter(): Letter
    {
        $message = $this->validated('message');

        return new Letter(
            subject: $message['subject'],
            body: $message['body'],
            locale: $message['locale'] ?? null,
            cc: $message['cc'] ?? [],
            bcc: $message['bcc'] ?? [],
            files: $this->attachments('message.'),
        );
    }
}
