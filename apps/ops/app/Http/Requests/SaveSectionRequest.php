<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\NamesEditors;
use Pkp\Core\Models\Section;
use Pkp\Core\Support\CurrentContext;

final class SaveSectionRequest extends ApiRequest
{
    use NamesEditors;

    protected const array ATTRIBUTES = ['isEditorRestricted' => 'editor_restricted', 'isIndexed' => 'meta_indexed'];

    public function rules(): array
    {
        return [
            ...$this->fieldRules(Section::class),
            'isInactive' => ['boolean'],
            'isEditorRestricted' => ['boolean'],
            'isIndexed' => ['boolean'],
            'abstractsNotRequired' => ['boolean'],
            'hideTitle' => ['boolean'],
            'hideAuthor' => ['boolean'],
            'abstractWordCount' => ['nullable', 'integer', 'min:0'],
            // The address of its page. One of 3.6 that would be refused today does not get in the way of the other fields.
            'path' => [
                'bail', $this->isMethod('POST') ? 'required' : 'filled', 'string', 'max:255',
                Rule::when($this->input('path') !== $this->route('section')?->path, ['regex:/^[a-zA-Z0-9._-]+$/D', $this->isFree(...)]),
            ],
            ...$this->editorRules(),
        ];
    }

    public function messages(): array
    {
        return ['path.regex' => __('validator.alpha_dash_period')];
    }

    public function changes(): array
    {
        return Arr::except(parent::changes(), 'editors');
    }

    /** The address of the page of one section only. */
    private function isFree(string $attribute, mixed $value, Closure $fail): void
    {
        $others = app(CurrentContext::class)->get()->sections()->whereKeyNot($this->route('section')?->id);

        if ($others->whereField('path', $value)->exists()) {
            $fail('validation.unique')->translate();
        }
    }
}
