<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NamesEditors;
use App\Http\Requests\Concerns\TakesWebsiteFiles;
use App\Models\Category;
use App\Support\CurrentJournal;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

final class SaveCategoryRequest extends ApiRequest
{
    use NamesEditors, TakesWebsiteFiles;

    public function rules(CurrentJournal $journal): array
    {
        $category = $this->route('category');
        $inJournal = Rule::exists(Category::class, 'category_id')->where('context_id', $journal->id());

        return [
            ...$this->fieldRules(Category::class),
            'path' => [
                $category ? 'filled' : 'required', 'string', 'max:255', 'regex:/^[A-Za-z0-9\-_.]+$/',
                Rule::unique(Category::class)->where('context_id', $journal->id())->ignore($category),
            ],
            ...$this->singleImageRules('image'),
            ...$this->editorRules(),
            'parentId' => ['sometimes', 'nullable', 'integer', $inJournal, $this->notBelowItself(...)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['path.regex' => __('grid.category.path.format'), 'path.unique' => __('grid.category.pathExists')];
    }

    public function changes(): array
    {
        return Arr::except(parent::changes(), 'editors');
    }

    private function notBelowItself(string $attribute, mixed $value, Closure $fail): void
    {
        $parents = Category::query()->without('settingRows')
            ->where('context_id', app(CurrentJournal::class)->id())
            ->pluck('parent_id', 'category_id');

        for ($id = $value; $id !== null; $id = $parents[$id] ?? null) {
            if ($id === $this->route('category')?->id) {
                $fail('api.categories.400.circularParentReference')->translate();

                return;
            }
        }
    }
}
