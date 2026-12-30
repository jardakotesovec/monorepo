<?php

namespace NativeXml;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use NativeXml\Import\Session;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\User;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Rules\LocaleCode;
use Pkp\Core\Support\Localized;
use Pkp\Core\Xml\XmlBuilder;

/**
 * What plugins store about a work, a version and so on, and what the application itself has beyond the format, by their
 * names in the API. There are no elements for it, so it is a note that other programs pass over:
 *
 *     <?ojs-plugin-fields {"funderRole":{"en":"None"}}?>
 */
final readonly class PluginFields
{
    private const string NOTE = 'ojs-plugin-fields';

    /** @param array<class-string<Model>, list<string>> $further the fields of the application, by their attribute names */
    public function __construct(private PluginManager $plugins, private FieldRegistry $fields, private array $further = []) {}

    /** @param User|null $reader who gets the file. Null for a command on the server */
    public function write(XmlBuilder $xml, Model $item, ?User $reader): void
    {
        $values = [];

        foreach ($this->of($item) as $name => $field) {
            $value = $item->getAttribute($field->name);
            // Forms of version 3 save an empty text for each language.
            $value = $field->localized ? new Localized(array_filter($value->all(), filled(...))) : $value;

            // What a new one has anyway needs no note.
            if (blank($value) || $value === $field->default || ($field->visibleTo && $reader && ! Gate::forUser($reader)->allows($field->visibleTo, $item))) {
                continue;
            }

            $values[$name] = $field->localized ? $value->map($field->toJson(...)) : $field->toJson($value);
        }

        if ($values !== []) {
            /* "?>" would end the note. */
            $xml->instruction(self::NOTE, json_encode($values, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        }
    }

    /** Saves those that would be accepted in a form. The others are reported. */
    public function take(Element $element, Model $item, Session $session): void
    {
        $values = json_decode($element->notes[self::NOTE] ?? '', true);

        if (! is_array($values)) {
            return;
        }

        $fields = array_intersect_key($this->of($item), $values);
        $rules = array_merge(...array_values(array_map(
            fn (Field $field) => $field->validationRules($this->languagesOf($values[$field->jsonName()])),
            $fields,
        )));
        $refused = array_map(fn (string $key) => strtok($key, '.'), Validator::make($values, $rules)->errors()->keys());

        foreach (array_unique($refused) as $name) {
            $session->warning('plugins.importexport.native.import.warning.invalidValue', ['value' => $name]);
        }

        $accepted = array_diff_key($fields, array_flip($refused));

        if ($accepted !== []) {
            $item->update(array_combine(array_column($accepted, 'name'), array_intersect_key($values, $accepted)));
        }
    }

    /** @return array<string, Field> by their names in the API, without what a plugin keeps for itself */
    private function of(Model $item): array
    {
        return collect($this->fields->for($item::class))
            ->filter(fn (Field $field) => $field->plugin === null
                ? in_array($field->name, $this->further[$item::class] ?? [], true)
                : ! $field->hidden && ! $field->readOnly && $this->plugins->isActive($field->plugin))
            ->keyBy(fn (Field $field) => $field->jsonName())
            ->all();
    }

    /** @return list<string> */
    private function languagesOf(mixed $value): array
    {
        return array_values(array_filter(
            is_array($value) ? array_keys($value) : [],
            fn (int|string $language) => preg_match('/^'.LocaleCode::PATTERN.'$/D', (string) $language) === 1,
        )) ?: ['en'];
    }
}
