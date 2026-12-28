<?php

namespace App\Http\Controllers\Api;

use App\Actions\Website\DeleteWithImage;
use App\Actions\Website\SaveWithImage;
use App\Events\AnnouncementSent;
use App\Http\Requests\ListAnnouncementsRequest;
use App\Http\Requests\SaveAnnouncementRequest;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use App\Models\Journal;
use App\Models\Site;
use App\Queries\AnnouncementList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** News of a journal or of the site. */
final readonly class AnnouncementController
{
    public function __construct(private SaveWithImage $save) {}

    /** The newest first, also those that have expired. */
    public function index(ListAnnouncementsRequest $request, Journal|Site $owner, AnnouncementList $list): AnonymousResourceCollection
    {
        $announcements = $list->of($owner, $request->validated('search'))
            ->when($request->validated('typeIds'), fn (Builder $query, array $ids) => $query->whereIn('type_id', $ids))
            ->when($request->boolean('isActive'), fn (Builder $query) => $query->active())
            ->paginate($request->perPage());
        $announcements->getCollection()->each->setRelation('journal', $owner instanceof Journal ? $owner : null);

        return AnnouncementResource::collection($announcements);
    }

    public function store(SaveAnnouncementRequest $request, Journal|Site $owner): JsonResponse
    {
        return $this->saved(Announcement::newFor($owner), $request)->response()->setStatusCode(201);
    }

    public function show(Journal|Site $owner, Announcement $announcement): AnnouncementResource
    {
        return new AnnouncementResource($announcement);
    }

    public function update(SaveAnnouncementRequest $request, Journal|Site $owner, Announcement $announcement): AnnouncementResource
    {
        return $this->saved($announcement, $request);
    }

    public function destroy(Journal|Site $owner, Announcement $announcement, DeleteWithImage $delete): Response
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
