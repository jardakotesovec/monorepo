<?php

namespace App\Http\Requests;

final class ListToolRunsRequest extends ListRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'tool' => ['string', 'max:64']];
    }
}
