<?php

namespace Pkp\Core\Http\Requests\Publications;

use Pkp\Core\Http\Requests\ListRequest;

final class ListRorOrganizationsRequest extends ListRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'search' => ['nullable', 'string', 'max:255']];
    }
}
