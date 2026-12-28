<?php

namespace App\Http\Requests\Statistics;

use App\Http\Requests\ApiRequest;

final class UserStatisticsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'registeredFrom' => ['date_format:Y-m-d'],
            'registeredUntil' => ['date_format:Y-m-d'],
            'isDisabled' => ['boolean'],
        ];
    }
}
