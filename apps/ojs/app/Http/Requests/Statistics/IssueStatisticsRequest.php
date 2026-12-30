<?php

namespace App\Http\Requests\Statistics;

use Pkp\Core\Http\Requests\Statistics\StatisticsRequest;

final class IssueStatisticsRequest extends StatisticsRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'search' => ['string', 'max:255'],
            'issueIds' => ['array', 'list', 'max:100'],
            'issueIds.*' => ['integer'],
            'type' => ['in:contents,galley'],
            'sort' => ['in:views,-views'],
        ];
    }
}
