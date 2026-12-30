<?php

namespace Pkp\Core\Http\Requests;

final class ListContextsRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'search' => ['string', 'max:255'],
            'isEnabled' => ['boolean'],
        ];
    }
}
