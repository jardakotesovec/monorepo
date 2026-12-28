<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiRequest;
use App\Http\Requests\Concerns\DescribesReviewConditions;
use App\Http\Requests\Concerns\WritesNotice;
use Illuminate\Validation\Validator;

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
