<?php

namespace Pkp\Core\Http\Requests;

use Pkp\Core\Support\CurrentContext;

final class SendBulkEmailRequest extends BulkEmailRecipientsRequest
{
    public function rules(CurrentContext $context): array
    {
        return [
            ...parent::rules($context),
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'subject.required' => __('api.emails.400.missingSubject'),
            'body.required' => __('api.emails.400.missingBody'),
        ];
    }
}
