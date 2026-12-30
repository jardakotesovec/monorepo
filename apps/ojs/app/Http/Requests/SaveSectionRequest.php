<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Support\Arr;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\NamesEditors;
use Pkp\Core\Models\Section;
use Pkp\Core\Support\CurrentContext;

final class SaveSectionRequest extends ApiRequest
{
    use NamesEditors;

    protected const array ATTRIBUTES = ['isEditorRestricted' => 'editor_restricted', 'isIndexed' => 'meta_indexed', 'isPeerReviewed' => 'meta_reviewed'];

    public function rules(CurrentContext $journal): array
    {
        return [
            ...$this->fieldRules(Section::class),
            'isInactive' => ['boolean'],
            'isEditorRestricted' => ['boolean'],
            'isIndexed' => ['boolean'],
            'isPeerReviewed' => ['boolean'],
            'abstractsNotRequired' => ['boolean'],
            'hideTitle' => ['boolean'],
            'hideAuthor' => ['boolean'],
            'abstractWordCount' => ['nullable', 'integer', 'min:0'],
            'reviewFormId' => ['bail', 'nullable', 'integer', $this->canBeChosen(...)],
            ...$this->editorRules(),
        ];
    }

    public function changes(): array
    {
        return Arr::except(parent::changes(), 'editors');
    }

    /** A form that is not used any more stays where it is. */
    private function canBeChosen(string $attribute, mixed $value, Closure $fail): void
    {
        $present = $this->route('section')?->review_form_id;

        if ((int) $value !== $present && ! app(CurrentContext::class)->get()->reviewForms()->active()->whereKey($value)->exists()) {
            $fail('manager.sections.form.reviewFormId')->translate();
        }
    }
}
