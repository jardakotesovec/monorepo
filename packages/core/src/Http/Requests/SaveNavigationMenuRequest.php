<?php

namespace Pkp\Core\Http\Requests;

use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\Concerns\KnowsOwner;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\NavigationMenu;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\Themes;

final class SaveNavigationMenuRequest extends ApiRequest
{
    use KnowsOwner;

    public function rules(): array
    {
        $owner = $this->owner();
        $contextId = $owner instanceof Context ? $owner->id : null;
        $menu = $this->route('navigationMenu');

        return [
            'title' => [$menu ? 'filled' : 'required', 'string', 'max:255', $this->isNewTitle($owner, $menu)],
            'area' => ['nullable', 'string', 'max:255', Rule::in([$menu?->area_name, ...array_keys(app(Themes::class)->of($owner)->menuAreas())]), Rule::unique(NavigationMenu::class, 'area_name')->where('context_id', $contextId)->ignore($menu)],
            'items' => ['array', 'list', $this->belongToOwner($owner), $this->namedOnce(...)],
            'items.*' => ['array:itemId,children'],
            'items.*.itemId' => ['required', 'integer'],
            // A third level is not shown anywhere.
            'items.*.children' => ['array', 'list', $this->namedOnce(...)],
            'items.*.children.*' => ['array:itemId'],
            'items.*.children.*.itemId' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'area.unique' => __('manager.navigationMenus.form.menuAssigned'),
        ];
    }

    public function changes(): array
    {
        $validated = $this->validated();

        return [
            ...isset($validated['title']) ? ['title' => $validated['title']] : [],
            ...array_key_exists('area', $validated) ? ['area_name' => $validated['area'] ?? ''] : [],
        ];
    }

    /** @return list<array{itemId: int, children?: list<array{itemId: int}>}>|null */
    public function items(): ?array
    {
        return $this->validated('items');
    }

    /** Titles that differ only in capital letters cannot be told apart. */
    private function isNewTitle(Context|Site $owner, ?NavigationMenu $menu): Closure
    {
        return function (string $attribute, mixed $title, Closure $fail) use ($owner, $menu) {
            $others = NavigationMenu::query()->ofOwner($owner)->when($menu, fn ($menus) => $menus->whereKeyNot($menu->id))->pluck('title');

            if (is_string($title) && $others->map(Str::lower(...))->contains(Str::lower($title))) {
                $fail('manager.navigationMenus.form.duplicateTitles')->translate();
            }
        };
    }

    /** One query for all, however long the menu is. */
    private function belongToOwner(Context|Site $owner): Closure
    {
        return function (string $attribute, mixed $items, Closure $fail) use ($owner) {
            $ids = collect((array) $items)
                ->flatMap(fn ($item) => [$item['itemId'] ?? null, ...array_column((array) ($item['children'] ?? []), 'itemId')])
                ->filter(fn (mixed $id) => is_numeric($id))
                ->map(fn (mixed $id) => (int) $id)
                ->unique();

            if (NavigationMenuItem::query()->ofOwner($owner)->whereKey($ids)->count() !== $ids->count()) {
                $fail('validation.exists')->translate();
            }
        };
    }

    /** The items below another one are found by its id, which therefore has to be unique. */
    private function namedOnce(string $attribute, mixed $items, Closure $fail): void
    {
        if (collect((array) $items)->pluck('itemId')->duplicates()->isNotEmpty()) {
            $fail('manager.navigationMenus.form.itemTwice')->translate();
        }
    }
}
