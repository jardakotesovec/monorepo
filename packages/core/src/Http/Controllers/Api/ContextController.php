<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Contexts\CreateContext;
use Pkp\Core\Actions\Contexts\UpdateContext;
use Pkp\Core\Actions\SaveOrder;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Http\Requests\ListContextsRequest;
use Pkp\Core\Http\Requests\OrderRequest;
use Pkp\Core\Http\Requests\SaveContextRequest;
use Pkp\Core\Http\Resources\ContextResource;
use Pkp\Core\Jobs\DeleteContextJob;
use Pkp\Core\Models\Context;
use Pkp\Core\Queries\ContextList;

/** The contexts of the installation. */
final class ContextController
{
    /** All contexts for administrators, for others those in which they have a role. */
    public function index(ListContextsRequest $request, ContextList $contexts): AnonymousResourceCollection
    {
        return ContextResource::collection($contexts->for(
            $request->user(),
            $request->validated('search'),
            $request->has('isEnabled') ? $request->boolean('isEnabled') : null,
        )->paginate($request->perPage()));
    }

    /** The context gets roles, a section, menus and texts, and the signed-in user becomes its manager. */
    public function store(SaveContextRequest $request, CreateContext $create): JsonResponse
    {
        $context = $create->handle($request->changes(), $request->user());

        return new ContextResource($context)->response()->setStatusCode(201);
    }

    public function show(Context $context): ContextResource
    {
        return new ContextResource($context);
    }

    public function update(SaveContextRequest $request, Context $context, UpdateContext $update): ContextResource
    {
        $this->ensureNotBeingDeleted($context);
        $update->handle($context, $request->changes());

        return new ContextResource($context);
    }

    /** Takes the context offline at once and deletes it with everything in it in the background. */
    public function destroy(Context $context, UpdateContext $update): JsonResponse
    {
        $this->ensureNotBeingDeleted($context);

        DB::transaction(function () use ($context, $update) {
            $update->handle($context, ['enabled' => false, 'is_being_deleted' => true]);
            DeleteContextJob::dispatch($context)->afterCommit();
        });

        return new ContextResource($context)->response()->setStatusCode(202);
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, SaveOrder $save): Response
    {
        $save->handle(Context::query()->orderBy('seq')->orderBy(new Context()->getKeyName()), $request->ids());

        return response()->noContent();
    }

    private function ensureNotBeingDeleted(Context $context): void
    {
        if ($context->is_being_deleted) {
            throw new StateConflict('context_is_being_deleted', __('admin.contexts.isBeingDeleted'));
        }
    }
}
