<?php

namespace App\Http\Requests;

use App\Mail\Mailables;
use App\Mail\MailType;
use App\Models\EmailTemplate;
use App\Models\UserGroup;
use App\Support\CurrentJournal;
use Illuminate\Validation\Rule;

final class SaveEmailTemplateRequest extends ApiRequest
{
    public function rules(CurrentJournal $journal, Mailables $mailables): array
    {
        $emails = $mailables->in($journal->get());

        return [
            ...$this->fieldRules(EmailTemplate::class),
            ...($this->isMethod('POST') ? ['alternateTo' => [
                'required', 'string', Rule::in($emails->filter(fn (string $mail) => MailType::of($mail)->alternates)->keys()),
            ]] : []),
            // Null: everybody who can use templates.
            'userGroupIds' => ['sometimes', 'nullable', 'array'],
            'userGroupIds.*' => ['integer', 'distinct', Rule::exists(UserGroup::class, 'user_group_id')->where('context_id', $journal->id())],
        ];
    }

    public function messages(): array
    {
        return ['alternateTo.in' => __('api.emailTemplates.400.invalidAlternateTo')];
    }
}
