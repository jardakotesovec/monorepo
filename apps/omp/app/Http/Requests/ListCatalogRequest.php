<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NamesShelf;
use Pkp\Core\Http\Requests\ListRequest;

final class ListCatalogRequest extends ListRequest
{
    use NamesShelf;

    public function rules(): array
    {
        return [
            ...parent::rules(),
            ...$this->placeRules(),
            'search' => ['nullable', 'string', 'max:255'],
            'isFeatured' => ['boolean'],
        ];
    }
}
