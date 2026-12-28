<?php

namespace App\Http\Requests;

use App\Enums\EditorialView;
use App\Http\Requests\Concerns\FiltersSubmissions;
use App\Models\Journal;
use App\Queries\EditorialSubmissions;
use Illuminate\Validation\Rule;

final class ListEditorialSubmissionsRequest extends ListRequest
{
    use FiltersSubmissions;

    public function rules(): array
    {
        /** @var Journal $journal */
        $journal = $this->route('journal');
        $submissions = new EditorialSubmissions($this->user(), $journal);

        return [
            ...parent::rules(),
            // All that the user can see, if there is none.
            'view' => [$this->enumRule($submissions->views())],
            'search' => ['nullable', 'string', 'max:255'],
            ...$this->filterRules($journal),
            'editorIds' => $submissions->seesAll() ? ['array', 'max:100'] : ['prohibited'],
            'editorIds.*' => ['integer', 'distinct'],
            'sort' => [Rule::in(['id', '-id', 'lastActivityAt', '-lastActivityAt'])],
        ];
    }

    public function view(): ?EditorialView
    {
        return $this->enumCase(EditorialView::class, $this->validated('view'));
    }
}
