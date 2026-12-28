<?php

namespace App\Http\Requests;

use App\Localization\Languages;
use Illuminate\Validation\Rule;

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
