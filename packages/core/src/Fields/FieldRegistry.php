<?php

namespace Pkp\Core\Fields;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Holds the fields of every model that has a settings table.
 *
 * A model declares its own fields. Plugins add to them from their service
 * provider, before the first use of the model.
 */
final class FieldRegistry
{
    /** @var array<class-string<Model>, array<string, Field>> */
    private array $added = [];

    /** @var array<class-string<Model>, array<string, Field>> */
    private array $resolved = [];

    /** @param class-string<Model> $model */
    public function add(string $model, Field ...$fields): void
    {
        foreach ($fields as $field) {
            if (isset($this->for($model)[$field->name])) {
                throw new LogicException("The field [{$field->name}] is already defined on [$model].");
            }

            $this->added[$model][$field->name] = $field;
            unset($this->resolved[$model]);
        }
    }

    /**
     * @param  class-string<Model>  $model
     * @return array<string, Field> keyed by field name
     */
    public function for(string $model): array
    {
        if (! method_exists($model, 'fields')) {
            throw new LogicException("[$model] cannot have fields: it does not use HasSettings.");
        }

        return $this->resolved[$model] ??= [
            ...collect($model::fields())->keyBy('name')->all(),
            ...$this->added[$model] ?? [],
        ];
    }
}
