<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Validation\Rule;
use Pkp\Core\Enums\EditorialView;
use Pkp\Core\Http\Requests\Concerns\FiltersSubmissions;
use Pkp\Core\Models\Context;
use Pkp\Core\Queries\EditorialSubmissions;

final class ListEditorialSubmissionsRequest extends ListRequest
{
    use FiltersSubmissions;

    public function rules(): array
    {
        /** @var Context $context */
        $context = $this->route('context');
        $submissions = new EditorialSubmissions($this->user(), $context);

        return [
            ...parent::rules(),
            // All that the user can see, if there is none.
            'view' => [$this->enumRule($submissions->views())],
            'search' => ['nullable', 'string', 'max:255'],
            ...$this->filterRules($context),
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
