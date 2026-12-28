<?php

namespace App\Http\Requests;

use App\Support\CurrentJournal;

final class SendBulkEmailRequest extends BulkEmailRecipientsRequest
{
    public function rules(CurrentJournal $journal): array
    {
        return [
            ...parent::rules($journal),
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
