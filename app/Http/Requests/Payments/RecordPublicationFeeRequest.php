<?php

namespace App\Http\Requests\Payments;

use App\Enums\PublicationFeeStatus;
use App\Http\Requests\ApiRequest;
use Illuminate\Validation\Rule;

final class RecordPublicationFeeRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(PublicationFeeStatus::class)]];
    }
}
