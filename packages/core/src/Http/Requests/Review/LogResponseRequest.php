<?php

namespace Pkp\Core\Http\Requests\Review;

use Pkp\Core\Http\Requests\ApiRequest;

/** The reviewer has answered the request in another way, e.g. by email. */
final class LogResponseRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['isAccepted' => ['required', 'boolean']];
    }
}
