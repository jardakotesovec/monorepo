<?php

namespace Pkp\Core\Http\Requests\Review;

use Illuminate\Validation\Rule;
use Pkp\Core\Decisions\Letter;
use Pkp\Core\Decisions\PossibleDecision;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\AttachesFiles;
use Pkp\Core\Rules\HasText;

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
            'message.locale' => ['nullable', Rule::in($this->route('submission')->context->locales())],
            'message.cc' => ['array', 'max:20'],
            'message.cc.*' => ['email'],
            'message.bcc' => ['array', 'max:20'],
            'message.bcc.*' => ['email'],
            ...$this->attachmentRules('message.', PossibleDecision::attachableStages($this->route('reviewRound')->stage_id), withLibrary: true),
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
