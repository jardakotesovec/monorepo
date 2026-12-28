<?php

namespace App\Http\Resources;

use App\Models\QueuedJob;
use Illuminate\Http\Request;

/** @mixin QueuedJob */
final class QueuedJobResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name(),
            'queue' => $this->queue,
            'attempts' => $this->attempts,
            'isRunning' => $this->reserved_at !== null,
            'createdAt' => $this->created_at->toIso8601String(),
            'availableAt' => $this->available_at->toIso8601String(),
        ];
    }
}
