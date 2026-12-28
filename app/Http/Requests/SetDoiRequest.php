<?php

namespace App\Http\Requests;

use App\Rules\DoiName;

final class SetDoiRequest extends ApiRequest
{
    /** Journals have DOIs from earlier publishers, so any prefix will do. */
    public function rules(): array
    {
        return ['doi' => ['present', 'nullable', 'string', 'max:255', new DoiName]];
    }
}
