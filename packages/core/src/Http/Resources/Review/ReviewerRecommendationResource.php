<?php

namespace Pkp\Core\Http\Resources\Review;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\ReviewerRecommendation;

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
