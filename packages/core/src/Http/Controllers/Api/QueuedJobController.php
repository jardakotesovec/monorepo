<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Http\Requests\ListRequest;
use Pkp\Core\Http\Resources\QueuedJobResource;
use Pkp\Core\Models\QueuedJob;

/** Work in the background that has not been done yet. */
final class QueuedJobController
{
    /**
     * What waits in the queue, the next one first. Only a queue in the database
     * can be read; `meta.isQueueReadable` says whether it is one.
     */
    public function __invoke(ListRequest $request): AnonymousResourceCollection
    {
        $isReadable = config('queue.connections.'.config('queue.default').'.driver') === 'database';

        return QueuedJobResource::collection(
            QueuedJob::query()
                ->unless($isReadable, fn (Builder $query) => $query->whereRaw('1 = 0'))
                ->orderBy('available_at')
                ->orderBy('id')
                ->paginate($request->perPage()),
        )->additional(['meta' => ['isQueueReadable' => $isReadable]]);
    }
}
