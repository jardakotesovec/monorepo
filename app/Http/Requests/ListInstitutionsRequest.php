<?php

namespace App\Http\Requests;

final class ListInstitutionsRequest extends ListRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'search' => ['nullable', 'string', 'max:255']];
    }
}
