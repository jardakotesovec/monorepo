<?php

namespace Pkp\Core\Http\Requests\Review;

use Illuminate\Validation\Validator;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\DescribesReviewConditions;
use Pkp\Core\Http\Requests\Concerns\WritesNotice;

/** The reviewer gets new dates. */
final class ResendReviewRequestRequest extends ApiRequest
{
    use DescribesReviewConditions, WritesNotice;

    public function rules(): array
    {
        return [...$this->dateRules('required'), ...$this->noticeRules()];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->requireDatesInOrder($validator, [])];
    }
}
