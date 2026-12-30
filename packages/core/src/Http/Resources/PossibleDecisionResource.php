<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Decisions\PossibleDecision;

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
            // The one everybody knows, e.g. "accept" for each decision that accepts something. Null if it is like none.
            'like' => $this->enum($this->resource->type->like()),
            'label' => $rules->label($this->resource->submission),
            'description' => $rules->description(),
            'isRecommendation' => $this->resource->rules->isRecommendation(),
            // Null if it can be taken now.
            'obstacle' => $obstacle ? ['code' => $obstacle->reason, 'message' => $obstacle->getMessage()] : null,
        ];
    }
}
