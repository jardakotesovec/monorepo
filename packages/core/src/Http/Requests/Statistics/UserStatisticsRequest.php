<?php

namespace Pkp\Core\Http\Requests\Statistics;

use Pkp\Core\Http\Requests\ApiRequest;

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
