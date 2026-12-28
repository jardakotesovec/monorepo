<?php

namespace App\Http\Requests\Submissions;

use App\Enums\AuthorView;
use App\Http\Requests\Concerns\FiltersSubmissions;
use App\Http\Requests\ListRequest;
use Illuminate\Validation\Rule;

final class ListOwnSubmissionsRequest extends ListRequest
{
    use FiltersSubmissions;

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'view' => [$this->enumRule(AuthorView::class)],
            'search' => ['nullable', 'string', 'max:255'],
            ...$this->filterRules($this->route('journal')),
            'sort' => [Rule::in(['lastActivityAt', '-lastActivityAt', 'submittedAt', '-submittedAt', 'id', '-id'])],
        ];
    }

    public function view(): AuthorView
    {
        return $this->enumCase(AuthorView::class, $this->validated('view')) ?? AuthorView::Active;
    }
}
