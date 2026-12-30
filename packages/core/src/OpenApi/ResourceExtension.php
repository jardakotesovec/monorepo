<?php

namespace Pkp\Core\OpenApi;

use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\Event\StaticMethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Infer\Extensions\StaticMethodReturnTypeExtension;
use Dedoc\Scramble\Infer\Services\ReferenceTypeResolver;
use Dedoc\Scramble\Support\Helpers\JsonResourceHelper;
use Dedoc\Scramble\Support\Type\ArrayItemType_;
use Dedoc\Scramble\Support\Type\BooleanType;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\Literal\LiteralStringType;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Reference\MethodCallReferenceType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use Dedoc\Scramble\Support\Type\UnknownType;
use Pkp\Core\Context\SettingsGroups;
use Pkp\Core\Http\Resources\ContextSettingsResource;
use Pkp\Core\Http\Resources\Resource;
use ReflectionProperty;

/** Tells Scramble what the methods of our resources return: fields(), choices(), can() and enum(). */
final class ResourceExtension implements MethodReturnTypeExtension, StaticMethodReturnTypeExtension
{
    private bool $isAsking = false;

    public function __construct(private readonly FieldTypes $fields) {}

    public function shouldHandle(ObjectType|string $type): bool
    {
        return is_a(is_string($type) ? $type : $type->name, Resource::class, true);
    }

    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        return match ($event->name) {
            'fields' => $this->fields($event),
            'choices' => $event->getInstance()->name === ContextSettingsResource::class ? $this->choices($event) : null,
            'can' => $this->can($event->getInstance()->name),
            'enum' => $this->enum($event),
            'toArray' => $this->withAlternatives($event),
            default => null,
        };
    }

    public function getStaticMethodReturnType(StaticMethodCallEvent $event): ?Type
    {
        return $event->name === 'enum' ? $this->enum($event) : null;
    }

    /**
     * Scramble does not merge `...$condition ? $this->details() : $this->summary()`. What is not in both is optional.
     */
    private function withAlternatives(MethodCallEvent $event): ?Type
    {
        if ($this->isAsking) {
            return null;
        }

        $this->isAsking = true;

        try {
            $type = ReferenceTypeResolver::getInstance()->resolve($event->scope, new MethodCallReferenceType($event->getInstance(), 'toArray', []));
        } finally {
            $this->isAsking = false;
        }

        return $type instanceof KeyedArrayType ? new KeyedArrayType($this->merged($type->items), isList: false) : null;
    }

    /**
     * @param  ArrayItemType_[]  $items
     * @return list<ArrayItemType_>
     */
    private function merged(array $items): array
    {
        $merged = [];

        foreach ($items as $item) {
            if (! $item->shouldUnpack) {
                $merged[$item->key ?? count($merged)] = $item;

                continue;
            }

            $shapes = array_map(
                fn (Type $type) => $type instanceof KeyedArrayType ? $this->merged($type->items) : [],
                $item->value instanceof Union ? $item->value->types : [$item->value],
            );

            $unpacked = [];

            foreach (array_merge(...$shapes) as $property) {
                $inAll = array_all($shapes, fn (array $shape) => array_any($shape, fn (ArrayItemType_ $other) => $other->key === $property->key && ! $other->isOptional));
                $optional = clone $property;
                // What was there before still is if this one is not.
                $optional->isOptional = ! $inAll && ($merged[$property->key]->isOptional ?? true);
                $unpacked[$property->key] ??= $optional;
            }

            // As in PHP, the last one of a name wins.
            $merged = array_replace($merged, $unpacked);
        }

        return array_values($merged);
    }

    private function enum(MethodCallEvent|StaticMethodCallEvent $event): ?Type
    {
        $case = $event->getArg('case', 0);
        $types = $case instanceof Union ? $case->types : [$case];
        $enum = array_find($types, fn (Type $type) => $type instanceof ObjectType && enum_exists($type->name));

        return $enum instanceof ObjectType
            ? Union::wrap([$this->fields->enum($enum->name), ...array_filter($types, fn (Type $type) => $type instanceof NullType)])
            : null;
    }

    private function fields(MethodCallEvent $event): ?Type
    {
        $model = JsonResourceHelper::modelType($event->getDefinition());

        if (! $model instanceof ObjectType || ! method_exists($model->name, 'fieldDefinitions')) {
            return null;
        }

        $only = $event->getArg('only', 0, new NullType);
        $names = $only instanceof KeyedArrayType
            ? array_map(fn (ArrayItemType_ $item) => $item->value instanceof LiteralStringType ? $item->value->value : null, $only->items)
            : null;
        $isKnown = $only instanceof NullType || $only instanceof UnknownType && count($event->arguments) === 0
            || ($names !== null && ! in_array(null, $names, true));

        return $this->fields->of($model->name, $isKnown ? $names : null, mayBeMissing: ! $isKnown);
    }

    /** What the application answers for the settings, instead of what the interface says about it. */
    private function choices(MethodCallEvent $event): Type
    {
        return ReferenceTypeResolver::getInstance()->resolve(
            $event->scope,
            new MethodCallReferenceType(new ObjectType(app(SettingsGroups::class)::class), 'choices', []),
        );
    }

    private function can(string $resource): Type
    {
        $abilities = new ReflectionProperty($resource, 'abilities')->getDefaultValue();

        return new KeyedArrayType([new ArrayItemType_('can', new KeyedArrayType(
            array_map(fn (string $ability) => new ArrayItemType_($ability, new BooleanType), $abilities),
            isList: false,
        ))], isList: false);
    }
}
