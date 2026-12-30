<?php

namespace Pkp\Core\Http\Requests;

use Pkp\Core\Models\Site;

final class UpdateContextLanguageRequest extends ApiRequest
{
    public function rules(): array
    {
        // The interface has to be there in the language.
        $isOfSite = in_array($this->route('locale'), Site::current()->locales(), true);
        $forInterface = $isOfSite ? ['boolean'] : ['sometimes', 'declined'];

        return [
            'isOnWebsite' => $forInterface,
            'isInForms' => $forInterface,
            'isForSubmissions' => ['boolean'],
            'isForSubmissionMetadata' => ['boolean'],
            // To change these, choose another language.
            'isPrimary' => $isOfSite ? ['sometimes', 'accepted'] : ['missing'],
            'isSubmissionDefault' => ['sometimes', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return array_fill_keys(
            ['isOnWebsite.declined', 'isInForms.declined', 'isPrimary.missing'],
            __('api.contexts.400.localesNotSupported', ['locales' => $this->route('locale')]),
        );
    }
}
