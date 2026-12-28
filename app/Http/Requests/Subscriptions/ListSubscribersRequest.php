<?php

namespace App\Http\Requests\Subscriptions;

use App\Http\Requests\ListRequest;

final class ListSubscribersRequest extends ListRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'search' => ['required', 'string', 'min:2', 'max:255']];
    }
}
