<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\NamesEditors;
use Pkp\Core\Http\Requests\Concerns\TakesWebsiteFiles;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Support\CurrentContext;

final class SaveSeriesRequest extends ApiRequest
{
    use NamesEditors, TakesWebsiteFiles;

    protected const array ATTRIBUTES = ['isEditorRestricted' => 'editor_restricted', 'isFeatured' => 'featured'];

    public function rules(CurrentContext $press): array
    {
        return [
            ...$this->fieldRules(Series::class),
            'isInactive' => ['boolean'],
            'isEditorRestricted' => ['boolean'],
            'isFeatured' => ['boolean'],
            // The address of its page. One of 3.6 that would be refused today does not get in the way of the other fields.
            'path' => [
                $this->isMethod('POST') ? 'required' : 'filled', 'string', 'max:255',
                Rule::when($this->input('path') !== $this->route('section')?->path, 'regex:/^[a-zA-Z0-9._-]+$/D'),
                Rule::unique(Series::class)->where('press_id', $press->id())->ignore($this->route('section')),
            ],
            'reviewFormId' => ['bail', 'nullable', 'integer', $this->canBeChosen(...)],
            ...$this->singleImageRules('image'),
            'categoryIds' => ['array', 'list'],
            'categoryIds.*' => ['integer', 'distinct', Rule::exists(Category::class, 'category_id')->where('context_id', $press->id())],
            ...$this->editorRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'path.regex' => __('grid.category.path.format'),
            'path.unique' => __('grid.series.pathExists'),
        ];
    }

    public function changes(): array
    {
        return Arr::except(parent::changes(), 'editors');
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            $online = $this->input('onlineIssn', $this->route('section')?->online_issn);
            $print = $this->input('printIssn', $this->route('section')?->print_issn);

            if ($this->hasAny('onlineIssn', 'printIssn') && filled($print) && $print === $online) {
                $validator->errors()->add($this->has('printIssn') ? 'printIssn' : 'onlineIssn', __('catalog.manage.series.issn.equalValidation'));
            }
        }];
    }

    /** A form that is not used any more stays where it is. */
    private function canBeChosen(string $attribute, mixed $value, Closure $fail): void
    {
        $present = $this->route('section')?->review_form_id;

        if ((int) $value !== $present && ! app(CurrentContext::class)->get()->reviewForms()->active()->whereKey($value)->exists()) {
            $fail('validation.exists')->translate();
        }
    }
}
