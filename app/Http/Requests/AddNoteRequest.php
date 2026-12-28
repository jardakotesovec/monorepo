<?php

namespace App\Http\Requests;

use App\Rules\HasText;

final class AddNoteRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['text' => ['required', 'string', 'max:65535', new HasText]];
    }
}
