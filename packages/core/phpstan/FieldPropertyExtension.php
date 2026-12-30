<?php

namespace Pkp\Core\PHPStan;

use Carbon\CarbonImmutable;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\PropertiesClassReflectionExtension;
use PHPStan\Reflection\PropertyReflection;
use PHPStan\Type\ArrayType;
use PHPStan\Type\BooleanType;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Fields\FieldType;
use Pkp\Core\Models\Model;
use Pkp\Core\Support\Localized;

/** Tells PHPStan about the fields of a model and about `$model->id`, so that a wrong field name is an error. */
final class FieldPropertyExtension implements PropertiesClassReflectionExtension
{
    /** @var array<class-string, array<string, Field>> */
    private array $fields = [];

    public function hasProperty(ClassReflection $class, string $name): bool
    {
        return $class->is(Model::class) && ($name === 'id' || isset($this->fields($class)[$name]));
    }

    public function getProperty(ClassReflection $class, string $name): PropertyReflection
    {
        return new FieldProperty($class, $name === 'id' ? new IntegerType : $this->type($this->fields($class)[$name]));
    }

    /** @return array<string, Field> */
    private function fields(ClassReflection $class): array
    {
        $name = $class->getName();

        return $this->fields[$name] ??= $class->isAbstract() || ! $class->hasNativeMethod('fields')
            ? []
            : app(FieldRegistry::class)->for($name);
    }

    private function type(Field $field): Type
    {
        // A store decides itself what its values are.
        if ($field->store !== null) {
            return new MixedType;
        }

        if ($field->localized) {
            return new ObjectType(Localized::class);
        }

        $type = match ($field->type) {
            FieldType::String, FieldType::Html, FieldType::InlineHtml => new StringType,
            FieldType::Integer => new IntegerType,
            FieldType::Number => new FloatType,
            FieldType::Boolean => new BooleanType,
            FieldType::Date, FieldType::DateTime => new ObjectType(CarbonImmutable::class),
            FieldType::List, FieldType::Object => new ArrayType(new MixedType, new MixedType),
            FieldType::Enum => new ObjectType((string) $field->enum),
        };

        return $field->default === null ? TypeCombinator::addNull($type) : $type;
    }
}
