<?php

namespace Pkp\Core\Http\Resources;

use BackedEnum;
use Closure;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Pkp\Core\Fields\Field;
use Pkp\Core\Plugins\PluginManager;

/**
 * Base of all API resources.
 *
 * - fields() gives the settings fields of the model, plugin fields included,
 *   without those the user may not see.
 * - `can` tells the client which actions the user may take. The answers come
 *   from the policies, so a client never has to know about roles.
 */
abstract class Resource extends JsonResource
{
    /** @var list<string> abilities of the model's policy that are reported in `can` */
    protected array $abilities = [];

    /**
     * @param  list<string>|(Closure(Field): bool)|null  $only  field names, then plugin fields are always included, or a condition
     * @return array<string, mixed> by JSON name
     */
    protected function fields(array|Closure|null $only = null): array
    {
        $values = [];

        foreach ($this->resource::fieldDefinitions() as $name => $field) {
            $wanted = $only instanceof Closure
                ? $only($field)
                : $only === null || $field->plugin !== null || in_array($name, $only, true);

            if (! $wanted
                || $field->hidden
                || ($field->plugin && ! app(PluginManager::class)->isActive($field->plugin))
                || ($field->visibleTo && ! Gate::allows($field->visibleTo, $this->resource))) {
                continue;
            }

            $value = $this->resource->getAttribute($name);
            $values[$field->jsonName()] = $field->localized ? $value->map($field->toJson(...)) : $field->toJson($value);
        }

        return $values;
    }

    /** @return array{can: array<string, bool>} */
    protected function can(): array
    {
        $can = [];

        foreach ($this->abilities as $ability) {
            $can[$ability] = Gate::allows($ability, $this->resource);
        }

        return ['can' => $can];
    }

    /** The name of an enum case is its value in the API: WorkflowStage::Copyediting is "copyediting". */
    protected static function enum(?BackedEnum $case): ?string
    {
        return $case === null ? null : Str::camel($case->name);
    }

    public static function newCollection($resource)
    {
        return new ResourceCollection($resource, static::class);
    }
}
