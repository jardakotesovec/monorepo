<?php

namespace App\Http\Requests\Publications;

use App\Http\Requests\ApiRequest;

/** References as a text with one in each line: `{"text": "Smith, J. (2020). …\nBrown, …"}` */
final class ReferenceListRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['text' => $this->isMethod('PUT') ? ['present', 'nullable', 'string'] : ['required', 'string']];
    }
}
