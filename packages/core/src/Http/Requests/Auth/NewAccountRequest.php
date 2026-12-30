<?php

namespace Pkp\Core\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Pkp\Core\Queries\RegistrationOffer;
use Pkp\Core\Support\CurrentContext;

/** The account of somebody who accepts an invitation and has none yet. */
final class NewAccountRequest extends FormRequest
{
    use AccountRules;

    public function rules(CurrentContext $context): array
    {
        return [
            ...$this->accountRules(withEmail: false),
            'emailConsent' => ['boolean'],
            ...RegistrationOffer::hasPrivacyStatement($context->get()) ? ['privacyConsent' => ['accepted']] : [],
        ];
    }

    public function messages(): array
    {
        return [...$this->accountMessages(), 'privacyConsent.accepted' => __('acceptInvitation.privacyStatement.validation')];
    }
}
