<?php

namespace Pkp\Core\Context;

use Pkp\Core\Fields\Field;

/** One of the SettingsGroups. */
final readonly class SettingsGroup
{
    /** What active plugins added to the settings. */
    public const string PLUGINS = 'plugins';

    /** @param list<string> $fields */
    private function __construct(public string $name, private array $fields) {}

    /** @return array<string, self> by name */
    public static function all(): array
    {
        $groups = [];

        foreach (app(SettingsGroups::class)->fields() as $name => $fields) {
            $groups[$name] = new self($name, $fields);
        }

        return $groups;
    }

    public function has(Field $field): bool
    {
        return $field->plugin !== null
            ? $this->name === self::PLUGINS
            : in_array($field->name, $this->fields, true);
    }
}
