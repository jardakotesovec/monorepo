<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiRequest;
use App\Http\Requests\Concerns\WritesNotice;

/** For a change after which the reviewer gets an email or not. */
final class NoticeRequest extends ApiRequest
{
    use WritesNotice;

    public function rules(): array
    {
        return $this->noticeRules();
    }
}
