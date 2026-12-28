<?php

namespace App\Http\Requests;

use App\Dois\DoiSettings;
use App\Enums\DoiFilter;
use App\Models\Journal;
use App\Queries\DoiList;
use Illuminate\Validation\Rule;

final class ListDoisRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'filter' => [Rule::enum(DoiFilter::class)],
            'issueIds' => ['array', 'list', 'max:100'],
            'issueIds.*' => ['integer'],
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function list(Journal $journal): DoiList
    {
        return new DoiList(
            new DoiSettings($journal),
            $this->enum('filter', DoiFilter::class),
            array_map(intval(...), $this->validated('issueIds', [])),
            $this->validated('search'),
        );
    }
}
