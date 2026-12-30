<?php

namespace Pkp\Core\Queries;

use Illuminate\Support\Collection;
use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\User;
use Pkp\Core\Support\Localized;

/** What lists of submissions can be filtered by: the names for the ids that SubmissionFilters takes. */
final readonly class SubmissionFilterOptions
{
    public function __construct(private User $user, private Context $context) {}

    /** @return array<string, Collection<int, covariant array{id: int, label: string}>|list<array{name: string, label: string, options: list<array{value: string, label: string}>}>> */
    public function all(): array
    {
        $access = $this->user->accessIn($this->context);

        return [
            // Also those that take no submissions any more: the old ones are still there.
            'sections' => $this->context->sections()->orderBy('seq')->get()
                ->map(fn (Section $section) => $this->option($section->id, (string) $section->name())),
            'categories' => $this->categories(),
            ...app(FurtherFilters::class)->options($this->user, $this->context),
            ...$access->has(ContextPermission::AccessAllSubmissions) ? ['editors' => $this->editors()] : [],
            'plugins' => $this->ofPlugins(),
        ];
    }

    /** @return list<array{name: string, label: string, options: list<array{value: string, label: string}>}> with the name of the parameter */
    private function ofPlugins(): array
    {
        $filters = [];

        foreach (SubmissionFilters::ofPlugins() as $name => $filter) {
            $options = $filter->options($this->user, $this->context);
            $options === [] || $filters[] = [
                'name' => $name,
                'label' => $filter->label(),
                'options' => array_map(fn (int|string $value, string $label) => ['value' => (string) $value, 'label' => $label], array_keys($options), $options),
            ];
        }

        return $filters;
    }

    /** @return Collection<int, array{id: int, label: string, parentId: int|null, title: Localized}> with the whole way as the label */
    private function categories(): Collection
    {
        $list = app(CategoryList::class);
        $categories = $list->all($this->context);

        return $categories
            ->map(fn (Category $category) => [
                ...$this->option($category->id, implode(' > ', array_map(fn (Category $step) => (string) $step->title, [...$list->above($category, $categories), $category]))),
                'parentId' => $category->parent_id,
                'title' => $category->title,
            ])
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /** @return Collection<int, array{id: int, label: string}> */
    private function editors(): Collection
    {
        return User::query()->inRole($this->context, Role::Manager, Role::SectionEditor)->get()
            ->map(fn (User $user) => $this->option($user->id, $user->name()))
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /** @return array{id: int, label: string} */
    private function option(int $id, string $label): array
    {
        return ['id' => $id, 'label' => $label];
    }
}
