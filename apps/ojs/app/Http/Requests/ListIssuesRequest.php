<?php

namespace App\Http\Requests;

use Pkp\Core\Http\Requests\ListRequest;

final class ListIssuesRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'isPublished' => ['boolean'],
            'volume' => ['integer', 'max:32767'],
            'number' => ['string', 'max:40'],
            'year' => ['integer', 'max:32767'],
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function published(): ?bool
    {
        return $this->has('isPublished') ? $this->boolean('isPublished') : null;
    }
}
