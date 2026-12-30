<?php

namespace Pkp\Core\Http\Requests;

use Pkp\Core\Rules\HasText;

final class AddNoteRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['text' => ['required', 'string', 'max:65535', new HasText]];
    }
}
