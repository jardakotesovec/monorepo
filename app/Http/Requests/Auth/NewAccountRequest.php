<?php

namespace App\Http\Requests\Auth;

use App\Queries\RegistrationOffer;
use App\Support\CurrentJournal;
use Illuminate\Foundation\Http\FormRequest;

/** The account of somebody who accepts an invitation and has none yet. */
final class NewAccountRequest extends FormRequest
{
    use AccountRules;

    public function rules(CurrentJournal $journal): array
    {
        return [
            ...$this->accountRules(withEmail: false),
            'emailConsent' => ['boolean'],
            ...RegistrationOffer::hasPrivacyStatement($journal->get()) ? ['privacyConsent' => ['accepted']] : [],
        ];
    }

    public function messages(): array
    {
        return [...$this->accountMessages(), 'privacyConsent.accepted' => __('acceptInvitation.privacyStatement.validation')];
    }
}
