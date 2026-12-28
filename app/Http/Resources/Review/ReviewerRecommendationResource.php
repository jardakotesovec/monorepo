<?php

namespace App\Http\Resources\Review;

use App\Http\Resources\Resource;
use App\Models\ReviewerRecommendation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * What a reviewer can recommend to the editors. Needs `withExists('reviewAssignments')`.
 *
 * @mixin ReviewerRecommendation
 */
final class ReviewerRecommendationResource extends Resource
{
    public function toArray(Request $request): array
    {
        $isInUse = (bool) $this->resource->getAttribute('review_assignments_exists');
        $mayChange = Gate::allows('update', $this->resource);

        return [
            'id' => $this->id,
            ...$this->fields(),
            'type' => $this->enum($this->type),
            'isActive' => $this->status,
            'can' => [
                'activate' => $mayChange,
                // Not when a reviewer has given it.
                'update' => $mayChange && ! $isInUse,
                'delete' => $mayChange && ! $isInUse,
            ],
        ];
    }
}
