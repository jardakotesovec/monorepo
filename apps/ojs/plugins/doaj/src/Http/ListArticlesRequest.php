<?php

namespace Doaj\Http;

use Doaj\Articles;
use Doaj\Status;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ListRequest;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;

final class ListArticlesRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'search' => ['nullable', 'string', 'max:255'],
            'status' => [Rule::in(array_map(fn (Status $status) => Str::camel($status->name), Status::cases()))],
            'issueIds' => ['array', 'list', 'max:100'],
            'issueIds.*' => ['integer'],
        ];
    }

    /** @return Builder<Publication> */
    public function articles(Journal $journal): Builder
    {
        return new Articles($journal)->matching(
            $this->validated('search'),
            array_find(Status::cases(), fn (Status $status) => Str::camel($status->name) === $this->validated('status')),
            array_map(intval(...), $this->validated('issueIds', [])),
        );
    }
}
