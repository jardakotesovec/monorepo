<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;
use Pkp\Core\Tasks\TaskPeople;

/**
 * Somebody who takes part in a task, or could.
 *
 * @mixin User
 */
final class TaskPersonResource extends Resource
{
    public function __construct(User $resource, private readonly TaskPeople $people, private readonly WorkflowStage $stage)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->resource->name(),
            'username' => $this->username,
            'roles' => $this->people->rolesOf($this->resource, $this->stage),
            // Only those the reader may know of.
            'reviews' => $this->people->reviewsOf($this->resource, $this->stage)->map(fn (ReviewAssignment $review) => [
                'round' => $review->round,
                'method' => $this->enum($review->review_method),
            ]),
        ];
    }
}
