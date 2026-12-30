<?php

namespace Pkp\Core\Http\Requests\Statistics;

final class EditorialStatisticsRequest extends StatisticsRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Submissions arrive and are decided today, too.
            'startDate' => ['date_format:Y-m-d', 'after_or_equal:'.self::EARLIEST],
            'endDate' => ['date_format:Y-m-d', 'after_or_equal:'.($this->filled('startDate') ? 'startDate' : self::EARLIEST)],
            'sectionIds' => ['array', 'list', 'max:100'],
            'sectionIds.*' => ['integer'],
        ];
    }
}
