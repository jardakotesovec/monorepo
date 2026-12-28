<?php

namespace App\Queries;

use App\Access\JournalPermission;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Section;
use App\Models\User;
use App\Support\Localized;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** What lists of submissions can be filtered by: the names for the ids that SubmissionFilters takes. */
final readonly class SubmissionFilterOptions
{
    public function __construct(private User $user, private Journal $journal) {}

    /** @return array<string, Collection<int, covariant array{id: int, label: string}>|list<array{name: string, label: string, options: list<array{value: string, label: string}>}>> */
    public function all(): array
    {
        $access = $this->user->accessIn($this->journal);

        return [
            // Also those that take no submissions any more: the old ones are still there.
            'sections' => $this->journal->sections()->orderBy('seq')->get()
                ->map(fn (Section $section) => $this->option($section->id, (string) $section->title)),
            'categories' => $this->categories(),
            'issues' => $this->journal->issues()->getQuery()
                ->unless($access->has(JournalPermission::ViewUnpublished), fn (Builder $issues) => $issues->where('published', true))
                ->orderBy('published')->ordered()->get()
                ->map(fn (Issue $issue) => $this->option($issue->id, $issue->identification())),
            ...$access->has(JournalPermission::AccessAllSubmissions) ? ['editors' => $this->editors()] : [],
            'plugins' => $this->ofPlugins(),
        ];
    }

    /** @return list<array{name: string, label: string, options: list<array{value: string, label: string}>}> with the name of the parameter */
    private function ofPlugins(): array
    {
        $filters = [];

        foreach (SubmissionFilters::ofPlugins() as $name => $filter) {
            $options = $filter->options($this->user, $this->journal);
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
        $categories = $list->all($this->journal);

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
        return User::query()->inRole($this->journal, Role::Manager, Role::SectionEditor)->get()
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
