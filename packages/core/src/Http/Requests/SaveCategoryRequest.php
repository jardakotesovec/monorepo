<?php

namespace Pkp\Core\Http\Requests;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\Concerns\NamesEditors;
use Pkp\Core\Http\Requests\Concerns\TakesWebsiteFiles;
use Pkp\Core\Models\Category;
use Pkp\Core\Support\CurrentContext;

final class SaveCategoryRequest extends ApiRequest
{
    use NamesEditors, TakesWebsiteFiles;

    public function rules(CurrentContext $context): array
    {
        $category = $this->route('category');
        $inContext = Rule::exists(Category::class, 'category_id')->where('context_id', $context->id());

        return [
            ...$this->fieldRules(Category::class),
            'path' => [
                $category ? 'filled' : 'required', 'string', 'max:255', 'regex:/^[A-Za-z0-9\-_.]+$/',
                Rule::unique(Category::class)->where('context_id', $context->id())->ignore($category),
            ],
            ...$this->singleImageRules('image'),
            ...$this->editorRules(),
            'parentId' => ['sometimes', 'nullable', 'integer', $inContext, $this->notBelowItself(...)],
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
            ->where('context_id', app(CurrentContext::class)->id())
            ->pluck('parent_id', 'category_id');

        for ($id = $value; $id !== null; $id = $parents[$id] ?? null) {
            if ($id === $this->route('category')?->id) {
                $fail('api.categories.400.circularParentReference')->translate();

                return;
            }
        }
    }
}
