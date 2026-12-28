<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NamesEditors;
use App\Models\Section;
use App\Support\CurrentJournal;
use Closure;
use Illuminate\Support\Arr;

final class SaveSectionRequest extends ApiRequest
{
    use NamesEditors;

    protected const array ATTRIBUTES = ['isEditorRestricted' => 'editor_restricted', 'isIndexed' => 'meta_indexed', 'isPeerReviewed' => 'meta_reviewed'];

    public function rules(CurrentJournal $journal): array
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
            'reviewFormId' => ['nullable', 'integer', $this->canBeChosen(...)],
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

        if ((int) $value !== $present && ! app(CurrentJournal::class)->get()->reviewForms()->active()->whereKey($value)->exists()) {
            $fail('manager.sections.form.reviewFormId')->translate();
        }
    }
}
