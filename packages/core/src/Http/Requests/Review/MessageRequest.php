<?php

namespace Pkp\Core\Http\Requests\Review;

use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\WritesNotice;
use Pkp\Core\Review\Notice;

/** For something that is an email: with a text, or with that of the template where there is one. */
final class MessageRequest extends ApiRequest
{
    use WritesNotice;

    public function rules(): array
    {
        return $this->messageRules($this->routeIs('*.message') ? 'required' : 'nullable');
    }

    public function notice(): Notice
    {
        return new Notice($this->user(), $this->validated('message.subject'), $this->validated('message.body'));
    }
}
