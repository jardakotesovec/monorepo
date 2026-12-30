<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NamesShelf;
use Pkp\Core\Http\Requests\ApiRequest;

final class OrderCatalogRequest extends ApiRequest
{
    use NamesShelf;

    public function rules(): array
    {
        return [
            ...$this->placeRules(),
            'submissionIds' => ['required', 'array', 'list'],
            'submissionIds.*' => ['integer', 'distinct'],
        ];
    }
}
