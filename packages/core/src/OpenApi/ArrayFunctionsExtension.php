<?php

namespace Pkp\Core\OpenApi;

use Dedoc\Scramble\Infer\Extensions\Event\FunctionCallEvent;
use Dedoc\Scramble\Infer\Extensions\FunctionReturnTypeExtension;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\FunctionType;
use Dedoc\Scramble\Support\Type\Type;

/** Tells Scramble what is in the lists that array functions return. */
final class ArrayFunctionsExtension implements FunctionReturnTypeExtension
{
    public function shouldHandle(string $name): bool
    {
        return in_array($name, ['array_map', 'array_values', 'array_filter', 'array_unique'], true);
    }

    public function getFunctionReturnType(FunctionCallEvent $event): ?Type
    {
        $first = $event->getArg($event->getName() === 'array_map' ? 'callback' : 'array', 0);

        return match (true) {
            $first instanceof FunctionType => new ArrayType($first->getReturnType()),
            $first instanceof ArrayType => new ArrayType($first->value),
            default => null,
        };
    }
}
