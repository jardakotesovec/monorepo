<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldDescription;
use Pkp\Core\Plugins\PluginSettings;

/**
 * The settings of a plugin with all that a form needs to ask for them.
 * Of a secret it only says whether there is one.
 *
 * @mixin PluginSettings
 */
final class PluginSettingsResource extends Resource
{
    public function toArray(Request $request): array
    {
        $fields = collect($this->resource->fields());

        return [
            'fields' => $fields->reject(fn (Field $field) => $field->hidden && $field->readOnly)->map($this->describe(...))->values(),
            'values' => (object) $fields->reject(fn (Field $field) => $field->hidden)
                ->mapWithKeys(fn (Field $field) => [$field->jsonName() => $this->value($field)])
                ->all(),
        ];
    }

    private function describe(Field $field): array
    {
        return [
            ...FieldDescription::of($field, $this->resource->fields()),
            'hasValue' => filled($this->resource->get($field->name)),
        ];
    }

    private function value(Field $field): mixed
    {
        $value = $this->resource->get($field->name);

        return $field->localized ? $value->map($field->toJson(...)) : $field->toJson($value);
    }
}
