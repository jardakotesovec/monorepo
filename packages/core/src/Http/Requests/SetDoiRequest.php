<?php

namespace Pkp\Core\Http\Requests;

use Pkp\Core\Rules\DoiName;

final class SetDoiRequest extends ApiRequest
{
    /** A context can have DOIs from an earlier publisher, so any prefix will do. */
    public function rules(): array
    {
        return ['doi' => ['present', 'nullable', 'string', 'max:255', new DoiName]];
    }
}
