<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Validation\Rule;
use Pkp\Core\Mail\Mailables;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Models\EmailTemplate;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Support\CurrentContext;

final class SaveEmailTemplateRequest extends ApiRequest
{
    public function rules(CurrentContext $context, Mailables $mailables): array
    {
        $emails = $mailables->in($context->get());

        return [
            ...$this->fieldRules(EmailTemplate::class),
            ...($this->isMethod('POST') ? ['alternateTo' => [
                'required', 'string', Rule::in($emails->filter(fn (string $mail) => MailType::of($mail)->alternates)->keys()),
            ]] : []),
            // Null: everybody who can use templates.
            'userGroupIds' => ['sometimes', 'nullable', 'array'],
            'userGroupIds.*' => ['integer', 'distinct', Rule::exists(UserGroup::class, 'user_group_id')->where('context_id', $context->id())],
        ];
    }

    public function messages(): array
    {
        return ['alternateTo.in' => __('api.emailTemplates.400.invalidAlternateTo')];
    }
}
