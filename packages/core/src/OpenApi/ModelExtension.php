<?php

namespace Pkp\Core\OpenApi;

use Dedoc\Scramble\Infer\Extensions\Event\PropertyFetchEvent;
use Dedoc\Scramble\Infer\Extensions\PropertyTypeExtension;
use Dedoc\Scramble\Support\Type\IntegerType;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\Model;

/** Tells Scramble what our models have besides columns: an id under this name, and settings fields. */
final class ModelExtension implements PropertyTypeExtension
{
    public function __construct(private readonly FieldTypes $fields, private readonly ApplicationDefinition $application) {}

    public function shouldHandle(ObjectType $type): bool
    {
        return is_a($type->name, Model::class, true);
    }

    public function getPropertyType(PropertyFetchEvent $event): ?Type
    {
        $model = $event->getInstance()->name;

        if ($event->name === 'id') {
            return (new $model)->getKeyType() === 'int' ? new IntegerType : null;
        }

        // The core only knows that it is some enum.
        $cast = $this->application->casts()[$model][$event->name] ?? '';

        if (enum_exists($cast)) {
            return Union::wrap([new ObjectType($cast), new NullType]);
        }

        $field = method_exists($model, 'field') ? $model::field($event->name) : null;

        return $field === null ? null : $this->fields->type($field);
    }
}
