<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Website\DeleteWithImage;
use Pkp\Core\Actions\Website\SaveWithImage;
use Pkp\Core\Events\AnnouncementSent;
use Pkp\Core\Http\Requests\ListAnnouncementsRequest;
use Pkp\Core\Http\Requests\SaveAnnouncementRequest;
use Pkp\Core\Http\Resources\AnnouncementResource;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Queries\AnnouncementList;

/** News of a context or of the site. */
final readonly class AnnouncementController
{
    public function __construct(private SaveWithImage $save) {}

    /** The newest first, also those that have expired. */
    public function index(ListAnnouncementsRequest $request, Context|Site $owner, AnnouncementList $list): AnonymousResourceCollection
    {
        $announcements = $list->of($owner, $request->validated('search'))
            ->when($request->validated('typeIds'), fn (Builder $query, array $ids) => $query->whereIn('type_id', $ids))
            ->when($request->boolean('isActive'), fn (Builder $query) => $query->active())
            ->paginate($request->perPage());
        $announcements->getCollection()->each->setRelation('context', $owner instanceof Context ? $owner : null);

        return AnnouncementResource::collection($announcements);
    }

    public function store(SaveAnnouncementRequest $request, Context|Site $owner): JsonResponse
    {
        return $this->saved(Announcement::newFor($owner), $request)->response()->setStatusCode(201);
    }

    public function show(Context|Site $owner, Announcement $announcement): AnnouncementResource
    {
        return new AnnouncementResource($announcement);
    }

    public function update(SaveAnnouncementRequest $request, Context|Site $owner, Announcement $announcement): AnnouncementResource
    {
        return $this->saved($announcement, $request);
    }

    public function destroy(Context|Site $owner, Announcement $announcement, DeleteWithImage $delete): Response
    {
        $delete->handle($announcement);

        return response()->noContent();
    }

    private function saved(Announcement $announcement, SaveAnnouncementRequest $request): AnnouncementResource
    {
        $this->save->handle($announcement, $request->changes(), $request->user());

        if ($request->boolean('notifyReaders')) {
            AnnouncementSent::dispatch($announcement, $request->user());
        }

        return new AnnouncementResource($announcement);
    }
}
