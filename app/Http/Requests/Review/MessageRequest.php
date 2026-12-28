<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiRequest;
use App\Http\Requests\Concerns\WritesNotice;
use App\Review\Notice;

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
