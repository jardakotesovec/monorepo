<?php

namespace App\Http\Resources;

use App\Models\Decision;
use Illuminate\Http\Request;

/** @mixin Decision */
final class DecisionResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->enum($this->decision),
            'label' => $this->decision->rules()->madeLabel($this->submission),
            'isRecommendation' => $this->decision->isRecommendation(),
            'stage' => $this->enum($this->stage_id),
            'reviewRoundId' => $this->review_round_id,
            'round' => $this->round,
            // Authors do not learn who decided, unless that person writes to them.
            'editor' => $request->user()->accessTo($this->submission)->isEditorial()
                ? ['id' => $this->editor->id, 'name' => $this->editor->name()]
                : null,
            'decidedAt' => $this->date_decided->toIso8601String(),
        ];
    }
}
