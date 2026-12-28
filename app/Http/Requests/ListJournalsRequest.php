<?php

namespace App\Http\Requests;

final class ListJournalsRequest extends ListRequest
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
