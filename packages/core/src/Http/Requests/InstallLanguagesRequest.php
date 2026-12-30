<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Validation\Rule;
use Pkp\Core\Localization\Languages;

final class InstallLanguagesRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'locales' => ['required', 'array', 'list'],
            'locales.*' => ['string', 'distinct', Rule::in(Languages::codes())],
        ];
    }
}
