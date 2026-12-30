<?php

namespace App\Http\Requests\Payments;

use App\Enums\PublicationFeeStatus;
use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;

final class RecordPublicationFeeRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(PublicationFeeStatus::class)]];
    }
}
