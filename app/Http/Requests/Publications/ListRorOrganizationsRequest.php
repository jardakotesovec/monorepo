<?php

namespace App\Http\Requests\Publications;

use App\Http\Requests\ListRequest;

final class ListRorOrganizationsRequest extends ListRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'search' => ['nullable', 'string', 'max:255']];
    }
}
