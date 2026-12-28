<?php

namespace App\OpenApi;

use App\Models\Model;
use Dedoc\Scramble\Infer\Extensions\Event\PropertyFetchEvent;
use Dedoc\Scramble\Infer\Extensions\PropertyTypeExtension;
use Dedoc\Scramble\Support\Type\IntegerType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Type;

/** Tells Scramble what our models have besides columns: an id under this name, and settings fields. */
final class ModelExtension implements PropertyTypeExtension
{
    public function __construct(private readonly FieldTypes $fields) {}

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

        $field = method_exists($model, 'field') ? $model::field($event->name) : null;

        return $field === null ? null : $this->fields->type($field);
    }
}
