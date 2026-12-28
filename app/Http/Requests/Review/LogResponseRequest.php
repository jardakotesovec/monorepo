<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiRequest;

/** The reviewer has answered the request in another way, e.g. by email. */
final class LogResponseRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['isAccepted' => ['required', 'boolean']];
    }
}
