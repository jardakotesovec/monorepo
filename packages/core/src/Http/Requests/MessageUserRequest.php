<?php

namespace Pkp\Core\Http\Requests;

use Pkp\Core\Http\Requests\Concerns\WritesNotice;

/** An email that a manager writes to one person. */
final class MessageUserRequest extends ApiRequest
{
    use WritesNotice;

    public function rules(): array
    {
        return $this->messageRules('required');
    }
}
