<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Support\Arr;
use Illuminate\Validation\Validator;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Plugins\PluginManager;

/** The settings that the plugin declares. A secret can be written, although it is never shown. */
final class UpdatePluginSettingsRequest extends ApiRequest
{
    public function rules(): array
    {
        $context = $this->route('context');
        $locales = $context instanceof Context ? $context->formLocales() : Site::current()->locales();

        return Arr::collapse(array_map(fn (Field $field) => $field->validationRules($locales), $this->fields()));
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $plugin = $this->route('plugin');
            $context = $this->route('context');
            $sent = array_filter($this->fields(), fn (Field $field) => $this->has($field->jsonName()));
            $settings = [
                ...app(PluginManager::class)->settings($plugin->name, $context)->all(),
                ...array_map(fn (Field $field) => $this->input($field->jsonName()), $sent),
            ];

            foreach ($plugin->provider::checkSettings($settings, $context) as $name => $message) {
                $validator->errors()->add($this->fields()[$name]->jsonName(), $message);
            }
        }];
    }

    /** @return array<string, mixed> what was sent, by field name */
    public function settings(): array
    {
        $sent = $this->validated();

        return collect($this->fields())
            ->filter(fn (Field $field) => array_key_exists($field->jsonName(), $sent))
            ->mapWithKeys(fn (Field $field) => [$field->name => $sent[$field->jsonName()]])
            ->map(fn (mixed $value, string $name) => $this->fields()[$name]->localized ? $value ?? [] : $value)
            ->all();
    }

    /** @return array<string, Field> by name */
    private function fields(): array
    {
        return array_filter(app(PluginManager::class)->fieldsOf($this->route('plugin'), $this->route('context')), fn (Field $field) => ! $field->readOnly);
    }
}
