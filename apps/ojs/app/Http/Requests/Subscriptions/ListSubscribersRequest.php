<?php

namespace App\Http\Requests\Subscriptions;

use Pkp\Core\Http\Requests\ListRequest;

final class ListSubscribersRequest extends ListRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'search' => ['required', 'string', 'min:2', 'max:255']];
    }
}
