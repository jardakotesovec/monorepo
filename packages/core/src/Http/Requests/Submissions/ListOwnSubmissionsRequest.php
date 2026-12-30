<?php

namespace Pkp\Core\Http\Requests\Submissions;

use Illuminate\Validation\Rule;
use Pkp\Core\Enums\AuthorView;
use Pkp\Core\Http\Requests\Concerns\FiltersSubmissions;
use Pkp\Core\Http\Requests\ListRequest;

final class ListOwnSubmissionsRequest extends ListRequest
{
    use FiltersSubmissions;

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'view' => [$this->enumRule(AuthorView::class)],
            'search' => ['nullable', 'string', 'max:255'],
            ...$this->filterRules($this->route('context')),
            'sort' => [Rule::in(['lastActivityAt', '-lastActivityAt', 'submittedAt', '-submittedAt', 'id', '-id'])],
        ];
    }

    public function view(): AuthorView
    {
        return $this->enumCase(AuthorView::class, $this->validated('view')) ?? AuthorView::Active;
    }
}
