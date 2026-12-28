<?php

namespace App\Http\Resources;

use App\Decisions\PossibleDecision;
use Illuminate\Http\Request;

/**
 * A decision that can be offered to an editor.
 *
 * @property PossibleDecision $resource
 */
final class PossibleDecisionResource extends Resource
{
    public function toArray(Request $request): array
    {
        $rules = $this->resource->rules;
        $obstacle = $this->resource->obstacle();

        return [
            'type' => $this->enum($this->resource->type),
            'label' => $rules->label($this->resource->submission),
            'description' => $rules->description(),
            'isRecommendation' => $this->resource->type->isRecommendation(),
            // Null if it can be taken now.
            'obstacle' => $obstacle ? ['code' => $obstacle->reason, 'message' => $obstacle->getMessage()] : null,
        ];
    }
}
