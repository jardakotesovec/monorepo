<?php

namespace Pkp\Core\Http\Requests\Review;

use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\WritesNotice;

/** For a change after which the reviewer gets an email or not. */
final class NoticeRequest extends ApiRequest
{
    use WritesNotice;

    public function rules(): array
    {
        return $this->noticeRules();
    }
}
