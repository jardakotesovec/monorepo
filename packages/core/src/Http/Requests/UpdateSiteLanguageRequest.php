<?php

namespace Pkp\Core\Http\Requests;

final class UpdateSiteLanguageRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'isEnabled' => ['boolean'],
            // To change it, choose another language.
            'isPrimary' => ['sometimes', 'accepted'],
        ];
    }
}
