<?php

namespace Pkp\Core\Http\Requests;

final class SuggestInterestsRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:255']];
    }
}
