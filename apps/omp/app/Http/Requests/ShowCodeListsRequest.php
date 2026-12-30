<?php

namespace App\Http\Requests;

use App\Onix\CodeList;
use Pkp\Core\Http\Requests\ApiRequest;

final class ShowCodeListsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'names' => ['required', 'array', 'list'],
            'names.*' => [$this->enumRule(CodeList::class)],
        ];
    }
}
