<?php

namespace App\Http\Requests;

use App\Enums\NavigationMenuItemType as Type;
use App\Extensions\Contracts\MenuItemType;
use App\Http\Requests\Concerns\KnowsOwner;
use App\Models\Journal;
use App\Models\NavigationMenuItem;
use App\Website\CustomPage;
use App\Website\MenuItemTypes;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class SaveNavigationMenuItemRequest extends ApiRequest
{
    use KnowsOwner;

    public function rules(): array
    {
        $owner = $this->owner();
        $item = $this->route('navigationMenuItem');
        $isPage = $this->type() === Type::Custom->value;
        $types = app(MenuItemTypes::class);

        $rules = [
            ...$this->fieldRules(NavigationMenuItem::class),
            'type' => [$item ? 'filled' : 'required', Rule::in([
                ...array_map(fn (Type $type) => Str::camel($type->name), $types->builtIn($owner)),
                ...array_map(fn (MenuItemType $type) => $type->name(), $types->ofPlugins()),
            ])],
            'path' => [
                $isPage && blank($item?->path) ? 'required' : ($isPage ? 'filled' : 'nullable'),
                'string', 'max:255', $this->isPath(...),
                Rule::unique(NavigationMenuItem::class, 'path')
                    ->where('context_id', $owner instanceof Journal ? $owner->id : null)
                    ->where('type', Type::Custom->value)
                    ->ignore($item),
            ],
        ];

        $locale = $owner->primary_locale;

        // The other types have a title of their own.
        if (in_array($this->type(), [Type::Custom->value, Type::RemoteUrl->value], true) && blank($item?->title->in($locale))) {
            $rules["title.$locale"] = ['required', ...$rules['title.*']];
        }

        if ($this->type() === Type::RemoteUrl->value && blank($item?->remote_url->in($locale))) {
            $rules["remoteUrl.$locale"] = ['required', ...$rules['remoteUrl.*']];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'path.unique' => __('manager.navigationMenus.form.duplicatePath'),
            'remoteUrl.*.required' => __('manager.navigationMenus.form.customUrlError'),
        ];
    }

    public function changes(): array
    {
        $changes = Arr::except(parent::changes(), 'type');

        if ($this->has('type')) {
            $changes['type'] = $this->type();

            // It is the title of an item that came with the journal, so it goes when the item becomes another.
            if ($changes['type'] !== $this->route('navigationMenuItem')?->type) {
                $changes['title_locale_key'] = null;
            }
        }

        return $changes;
    }

    /** As it is stored: that of the request, or the present one. */
    private function type(): ?string
    {
        $name = $this->input('type', $this->route('navigationMenuItem')?->type);

        return is_string($name) ? $this->enumCase(Type::class, $name)->value ?? $name : null;
    }

    private function isPath(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('#^(?!\.+(?:/|$))[a-zA-Z0-9._-]+(?:/(?!\.+(?:/|$))[a-zA-Z0-9._-]+)*$#D', $value)) {
            $fail('manager.navigationMenus.form.pathRegEx')->translate();
        } elseif ($value !== $this->route('navigationMenuItem')?->path && CustomPage::isTaken($value)) {
            $fail('manager.navigationMenus.form.pathOfApplication')->translate();
        }
    }
}
