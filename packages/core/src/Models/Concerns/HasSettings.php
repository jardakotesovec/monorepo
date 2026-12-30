<?php

namespace Pkp\Core\Models\Concerns;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use InvalidArgumentException;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Models\SettingRow;
use Pkp\Core\Support\Localized;

/**
 * Gives a model typed fields that are kept in its settings table.
 *
 * Fields behave like ordinary attributes: they can be read, assigned, filled
 * and are written by save(). They are loaded together with the model in one
 * extra query per result set, never one per model.
 */
trait HasSettings
{
    /** @var array<string, mixed>|null loaded or assigned values by field name */
    private ?array $fieldValues = null;

    /** @var array<string, mixed> value before the first unsaved change */
    private array $fieldOriginals = [];

    /** @var array<string, mixed> values changed by the last save */
    private array $fieldChanges = [];

    /** @return list<Field> */
    abstract public static function fields(): array;

    public static function bootHasSettings(): void
    {
        static::saved(fn (self $model) => $model->persistFields());
    }

    public function initializeHasSettings(): void
    {
        $this->with[] = 'settingRows';
    }

    /** Defaults to the singular table name, e.g. publications: publication_settings. */
    public function getSettingsTable(): string
    {
        return $this->settingsTable ?? str($this->getTable())->singular()->append('_settings')->value();
    }

    /** @return HasMany<SettingRow, $this> */
    public function settingRows(): HasMany
    {
        $rows = (new SettingRow)->setConnection($this->getConnectionName())->setTable($this->getSettingsTable());

        return $this->newHasMany(
            $rows->newQuery(),
            $this,
            $rows->qualifyColumn($this->getKeyName()),
            $this->getKeyName(),
        );
    }

    /** @return array<string, Field> */
    public static function fieldDefinitions(): array
    {
        return app(FieldRegistry::class)->for(static::class);
    }

    public static function field(string $name): ?Field
    {
        return static::fieldDefinitions()[$name] ?? null;
    }

    public function getAttribute($key)
    {
        return ($field = static::field($key)) ? $this->fieldValue($field) : parent::getAttribute($key);
    }

    public function setAttribute($key, $value)
    {
        if (! $field = static::field($key)) {
            return parent::setAttribute($key, $value);
        }

        $before = $this->fieldValue($field);
        $after = $this->normalizeFieldValue($field, $value);

        if ($this->sameFieldValue($field, $before, $after)) {
            return $this;
        }

        if (! array_key_exists($key, $this->fieldOriginals)) {
            $this->fieldOriginals[$key] = $before;
        } elseif ($this->sameFieldValue($field, $this->fieldOriginals[$key], $after)) {
            unset($this->fieldOriginals[$key]);
        }

        $this->fieldValues[$key] = $after;

        return $this;
    }

    public function save(array $options = []): bool
    {
        return $this->fieldOriginals === []
            ? parent::save($options)
            : $this->getConnection()->transaction(fn () => parent::save($options));
    }

    public function isDirty($attributes = null)
    {
        $names = is_array($attributes) ? $attributes : array_filter(func_get_args());

        return parent::isDirty($names)
            || ($names === [] ? $this->fieldOriginals !== [] : Arr::hasAny($this->fieldOriginals, $names));
    }

    public function wasChanged($attributes = null)
    {
        $names = is_array($attributes) ? $attributes : array_filter(func_get_args());

        return parent::wasChanged($names)
            || ($names === [] ? $this->fieldChanges !== [] : Arr::hasAny($this->fieldChanges, $names));
    }

    public function refresh()
    {
        $this->fieldValues = null;
        $this->fieldOriginals = [];
        parent::refresh();

        return $this->load('settingRows');
    }

    /**
     * The languages in which at least one of these localized fields is filled.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public function languagesOf(array $names): array
    {
        return array_values(array_unique(array_merge(
            ...array_map(fn (string $name) => array_keys(array_filter($this->getAttribute($name)->all(), filled(...))), $names),
        )));
    }

    /** Copies the fields too, so a new version starts with the same metadata. */
    public function replicate(?array $except = null)
    {
        $copy = parent::replicate($except);
        $copy->unsetRelation('settingRows');

        foreach (static::fieldDefinitions() as $name => $field) {
            if ($field->store) {
                $copy->unsetRelation($field->store->relation());
            }

            if (! in_array($name, $except ?? [], true)) {
                $copy->setAttribute($name, $this->getAttribute($name));
            }
        }

        return $copy;
    }

    /** Limit to models where the field has this value, in any or one locale. */
    public function scopeWhereField(Builder $query, string $name, mixed $value, ?string $locale = null): void
    {
        $field = static::field($name) ?? throw new InvalidArgumentException("Unknown field [$name] on [".static::class.'].');

        if ($field->store) {
            throw new InvalidArgumentException("The field [$name] is not in the settings table.");
        }

        $query->whereHas('settingRows', fn (Builder $rows) => $rows
            ->where('setting_name', $field->storageName)
            ->whereIn('setting_value', array_map($field->toStorage(...), Arr::wrap($value)))
            ->when($locale, fn (Builder $rows) => $rows->where('locale', $locale)));
    }

    private function fieldValue(Field $field): mixed
    {
        $this->fieldValues ??= $this->readFieldValues();

        if ($field->store && $this->exists && ! array_key_exists($field->name, $this->fieldValues)) {
            $this->fieldValues[$field->name] = $field->store->read($this->getRelationValue($field->store->relation()));
        }

        return $this->fieldValues[$field->name]
            ?? ($field->localized ? new Localized : $field->default);
    }

    /** @return array<string, mixed> */
    private function readFieldValues(): array
    {
        if (! $this->exists && ! $this->relationLoaded('settingRows')) {
            return [];
        }

        $this->loadMissing('settingRows');

        $byStorageName = collect(static::fieldDefinitions())->keyBy('storageName');
        $values = [];

        foreach ($this->settingRows as $row) {
            // Rows without a definition belong to a disabled plugin. They stay untouched.
            if (! $field = $byStorageName->get($row->setting_name)) {
                continue;
            }

            if ($field->localized) {
                $values[$field->name][$row->locale] = $field->fromStorage($row->setting_value);
            } else {
                $values[$field->name] = $field->fromStorage($row->setting_value);
            }
        }

        foreach ($values as $name => $value) {
            if (static::field($name)->localized) {
                // A text that is missing in all preferred languages is shown in the first of these.
                $values[$name] = new Localized([...array_intersect_key($value, [$this->mainLocale() ?? '' => true]), ...$value]);
            }
        }

        return $values;
    }

    /** The language that others see its texts in when there is nothing better, if it has one of its own. */
    protected function mainLocale(): ?string
    {
        return null;
    }

    private function normalizeFieldValue(Field $field, mixed $value): mixed
    {
        if ($field->store) {
            return $field->store->normalize($value);
        }

        // As it will be read again, e.g. without unsafe HTML.
        $normalize = fn (mixed $value) => $value === null ? null : $field->fromStorage($field->toStorage($value));

        if ($field->localized) {
            return (match (true) {
                $value === null => new Localized,
                $value instanceof Localized => $value,
                is_array($value) => (new Localized)->with($value),
                default => throw new InvalidArgumentException("The field [{$field->name}] is localized and takes a map of locale to value."),
            })->map($normalize);
        }

        return $normalize($value);
    }

    private function sameFieldValue(Field $field, mixed $a, mixed $b): bool
    {
        if ($field->localized) {
            [$a, $b] = [$a->all(), $b->all()];
            ksort($a);
            ksort($b);
        }

        if ($field->store) {
            return json_encode($a) === json_encode($b);
        }

        // Dates are objects, for which only == compares the value.
        return $a instanceof DateTimeInterface ? $a == $b : $a === $b;
    }

    private function persistFields(): void
    {
        if ($this->fieldOriginals === []) {
            $this->fieldChanges = [];

            return;
        }

        $upserts = [];

        foreach ($this->fieldOriginals as $name => $original) {
            $field = static::field($name);
            $value = $this->fieldValues[$name];

            if ($field->store) {
                $field->store->write($this, $value);
                $this->unsetRelation($field->store->relation());

                continue;
            }

            $stored = $field->localized ? $value->all() : ($value === null ? [] : ['' => $value]);
            $previous = $field->localized ? array_keys($original->all()) : [''];

            if ($removed = array_diff($previous, array_keys($stored))) {
                $this->settingRows()->where('setting_name', $field->storageName)->whereIn('locale', $removed)->toBase()->delete();
            }

            foreach ($stored as $locale => $item) {
                $upserts[] = [
                    $this->getKeyName() => $this->getKey(),
                    'locale' => $locale,
                    'setting_name' => $field->storageName,
                    'setting_value' => $field->toStorage($item),
                ];
            }
        }

        if ($upserts !== []) {
            $this->getConnection()->table($this->getSettingsTable())
                ->upsert($upserts, [$this->getKeyName(), 'locale', 'setting_name'], ['setting_value']);
        }

        $this->fieldChanges = array_intersect_key($this->fieldValues, $this->fieldOriginals);
        $this->fieldOriginals = [];
        $this->unsetRelation('settingRows');
    }
}
