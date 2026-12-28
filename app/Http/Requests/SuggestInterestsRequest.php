<?php

namespace App\Http\Requests;

final class SuggestInterestsRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:255']];
    }
}
