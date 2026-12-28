<?php

namespace App\Http\Requests;

use App\Rules\LocaleCode;

/** Languages for the submissions of a journal, whether or not the interface has a translation. */
final class AddLanguagesRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'locales' => ['required', 'array', 'list', 'max:100'],
            'locales.*' => ['string', 'distinct', new LocaleCode],
        ];
    }
}
