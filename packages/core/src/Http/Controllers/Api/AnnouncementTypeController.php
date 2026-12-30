<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Http\Requests\SaveAnnouncementTypeRequest;
use Pkp\Core\Http\Resources\AnnouncementTypeResource;
use Pkp\Core\Models\AnnouncementType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;

/** Groups of announcements, e.g. "Call for papers". */
final class AnnouncementTypeController
{
    public function index(Context|Site $owner): AnonymousResourceCollection
    {
        return AnnouncementTypeResource::collection(AnnouncementType::query()->ofOwner($owner)->orderBy('type_id')->get()
            ->each->setRelation('context', $owner instanceof Context ? $owner : null));
    }

    public function store(SaveAnnouncementTypeRequest $request, Context|Site $owner): JsonResponse
    {
        $type = AnnouncementType::newFor($owner)->fill($request->changes());
        $type->save();

        return new AnnouncementTypeResource($type)->response()->setStatusCode(201);
    }

    public function update(SaveAnnouncementTypeRequest $request, Context|Site $owner, AnnouncementType $announcementType): AnnouncementTypeResource
    {
        $announcementType->patch($request->changes())->save();

        return new AnnouncementTypeResource($announcementType);
    }

    /** Its announcements stay, without a type. */
    public function destroy(Context|Site $owner, AnnouncementType $announcementType): Response
    {
        $announcementType->delete();

        return response()->noContent();
    }
}
