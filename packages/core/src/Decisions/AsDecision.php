<?php

namespace Pkp\Core\Decisions;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * One of the decisions of this application.
 *
 * @implements CastsAttributes<DecisionKind, DecisionKind>
 */
final readonly class AsDecision implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?DecisionKind
    {
        return $value === null ? null : app(Decisions::class)->kind((int) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): int|string|null
    {
        return $value instanceof DecisionKind ? $value->value : $value;
    }
}
