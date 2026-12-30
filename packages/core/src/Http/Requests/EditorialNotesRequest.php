<?php

namespace Pkp\Core\Http\Requests;

final class EditorialNotesRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['editorialNotes' => ['present', 'nullable', 'string', 'max:20000']];
    }
}
