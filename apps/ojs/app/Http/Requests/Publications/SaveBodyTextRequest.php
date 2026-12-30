<?php

namespace App\Http\Requests\Publications;

use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;
use stdClass;

#[FailOnUnknownFields(false)]
final class SaveBodyTextRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'locale' => ['required', 'string', Rule::in($this->route('publication')->languages())],
            // What is in it is a matter of the editor.
            'document' => ['required', 'array'],
            'document.type' => ['required', 'in:doc'],
            'document.content' => ['nullable', 'array'],
            'citationStyle' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/'],
        ];
    }

    /** As the editor sent it. In the input of the request the texts have lost the spaces at their ends. */
    public function document(): stdClass
    {
        return json_decode($this->getContent())->document ?? abort(415);
    }
}
