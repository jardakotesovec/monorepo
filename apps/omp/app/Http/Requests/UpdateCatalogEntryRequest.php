<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NamesShelf;
use Pkp\Core\Http\Requests\ApiRequest;

final class UpdateCatalogEntryRequest extends ApiRequest
{
    use NamesShelf;

    public function rules(): array
    {
        return [
            ...$this->placeRules(),
            'isFeatured' => ['boolean'],
            'isNewRelease' => ['boolean'],
        ];
    }
}
