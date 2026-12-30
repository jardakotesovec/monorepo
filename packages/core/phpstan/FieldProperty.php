<?php

namespace Pkp\Core\PHPStan;

use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\PropertyReflection;
use PHPStan\TrinaryLogic;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;

final readonly class FieldProperty implements PropertyReflection
{
    public function __construct(private ClassReflection $class, private Type $type) {}

    public function getDeclaringClass(): ClassReflection
    {
        return $this->class;
    }

    public function getReadableType(): Type
    {
        return $this->type;
    }

    /** Anything that Field::fromStorage() understands, such as an array for a localized field. */
    public function getWritableType(): Type
    {
        return new MixedType;
    }

    public function canChangeTypeAfterAssignment(): bool
    {
        return false;
    }

    public function isReadable(): bool
    {
        return true;
    }

    public function isWritable(): bool
    {
        return true;
    }

    public function isStatic(): bool
    {
        return false;
    }

    public function isPrivate(): bool
    {
        return false;
    }

    public function isPublic(): bool
    {
        return true;
    }

    public function getDocComment(): ?string
    {
        return null;
    }

    public function isDeprecated(): TrinaryLogic
    {
        return TrinaryLogic::createNo();
    }

    public function getDeprecatedDescription(): ?string
    {
        return null;
    }

    public function isInternal(): TrinaryLogic
    {
        return TrinaryLogic::createNo();
    }
}
