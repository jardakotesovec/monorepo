<?php

namespace Pkp\Core\Plugins;

use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Site;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Support\Localized;

/**
 * The settings of one plugin in one context, typed by the fields that the
 * plugin declares in Plugin::settings().
 */
final readonly class PluginSettings
{
    /** @param array<string, Field> $fields by name */
    public function __construct(
        private PluginSettingsStore $store,
        private Manifest $manifest,
        private array $fields,
        private ?int $contextId,
    ) {}

    public function isEnabled(): bool
    {
        $stored = $this->raw('enabled');

        return $stored === null ? $this->manifest->enabledByDefault : (bool) $stored;
    }

    public function setEnabled(bool $enabled): void
    {
        $this->store->write($this->manifest->settingsName, $this->contextId, ['enabled' => $enabled ? '1' : '0']);
    }

    public function get(string $name): mixed
    {
        return $this->read($this->field($name));
    }

    /** What the present reader gets to see of a localized setting. Empty if it was emptied. */
    public function text(string $name): string
    {
        $field = $this->field($name);

        return $this->raw($field->storageName) === null && $field->default !== null
            ? __($field->default)
            : (string) $this->read($field);
    }

    /** @return array<string, mixed> by field name */
    public function all(): array
    {
        return array_map($this->read(...), $this->fields);
    }

    /**
     * What is not named stays as it is, also the other languages of a localized setting.
     *
     * @param  array<string, mixed>  $values  by field name
     */
    public function update(array $values): void
    {
        $raw = [];

        foreach ($values as $name => $value) {
            $field = $this->field($name);

            // The table has no locale column: a localized setting is one map.
            $raw[$field->storageName] = match (true) {
                $value === null => null,
                $field->localized => json_encode(
                    array_map($field->toStorage(...), $this->read($field)->with($value instanceof Localized ? $value->all() : $value)->all()),
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
                ),
                default => $field->toStorage($value),
            };
        }

        $this->store->write($this->manifest->settingsName, $this->contextId, $raw);
    }

    /** @return array<string, Field> */
    public function fields(): array
    {
        return $this->fields;
    }

    private function field(string $name): Field
    {
        return $this->fields[$name]
            ?? throw new \InvalidArgumentException("The plugin [{$this->manifest->name}] has no setting [$name].");
    }

    private function read(Field $field): mixed
    {
        $stored = $this->raw($field->storageName);

        if ($field->localized) {
            return $stored === null && $field->default !== null
                ? $this->defaultText($field->default)
                : new Localized(array_map($field->fromStorage(...), (array) json_decode($stored ?? '', true)));
        }

        return $stored === null ? $field->default : $field->fromStorage($stored);
    }

    /** In all languages in which it can be edited. */
    private function defaultText(string $message): Localized
    {
        $context = app(CurrentContext::class)->get();
        $locales = $context?->id === $this->contextId && $context !== null ? $context->formLocales() : Site::current()->locales();

        return new Localized(collect($locales)->mapWithKeys(fn (string $locale) => [$locale => __($message, [], $locale)])->all());
    }

    private function raw(string $name): ?string
    {
        return $this->store->all($this->manifest->settingsName, $this->contextId)[$name] ?? null;
    }
}
