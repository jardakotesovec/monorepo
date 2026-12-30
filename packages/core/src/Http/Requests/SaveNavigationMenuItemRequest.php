<?php

namespace Pkp\Core\Http\Requests;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Pkp\Core\Enums\NavigationMenuItemType as Type;
use Pkp\Core\Extensions\Contracts\HasChoices;
use Pkp\Core\Extensions\Contracts\MenuItemType;
use Pkp\Core\Http\Requests\Concerns\KnowsOwner;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\CustomPage;
use Pkp\Core\Website\MenuItemTypes;

final class SaveNavigationMenuItemRequest extends ApiRequest
{
    use KnowsOwner;

    public function rules(): array
    {
        $owner = $this->owner();
        $item = $this->route('navigationMenuItem');
        $types = app(MenuItemTypes::class);

        $rules = [
            ...$this->fieldRules(NavigationMenuItem::class),
            'type' => [$item ? 'filled' : 'required', Rule::in([
                ...array_map(fn (Type $type) => Str::camel($type->name), $types->builtIn($owner)),
                ...array_map(fn (MenuItemType $type) => $type->name(), $types->added($owner)),
            ])],
            'path' => $this->pathRules($owner, $item),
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

    /** The address of a page that managers wrote, or what was chosen for a type that has choices. Others have none. */
    private function pathRules(Context|Site $owner, ?NavigationMenuItem $item): array
    {
        $chosen = app(MenuItemTypes::class)->named((string) $this->type());
        $isNeeded = $chosen instanceof HasChoices || $this->type() === Type::Custom->value;
        $isThere = $item?->type === $this->type() && filled($item?->path);
        $presence = $isNeeded ? ($isThere ? 'filled' : 'required') : 'nullable';

        return $chosen instanceof HasChoices ? [$presence, 'string', Rule::in(array_keys($chosen->choices($owner)))] : [
            $presence, 'string', 'max:255', $this->isPath(...),
            Rule::unique(NavigationMenuItem::class, 'path')
                ->where('context_id', $owner instanceof Context ? $owner->id : null)
                ->where('type', Type::Custom->value)
                ->ignore($item),
        ];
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

            // It is the title of an item that came with the context, so it goes when the item becomes another.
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
