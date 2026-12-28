<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\SaveAnnouncementTypeRequest;
use App\Http\Resources\AnnouncementTypeResource;
use App\Models\AnnouncementType;
use App\Models\Journal;
use App\Models\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Groups of announcements, e.g. "Call for papers". */
final class AnnouncementTypeController
{
    public function index(Journal|Site $owner): AnonymousResourceCollection
    {
        return AnnouncementTypeResource::collection(AnnouncementType::query()->ofOwner($owner)->orderBy('type_id')->get()
            ->each->setRelation('journal', $owner instanceof Journal ? $owner : null));
    }

    public function store(SaveAnnouncementTypeRequest $request, Journal|Site $owner): JsonResponse
    {
        $type = AnnouncementType::newFor($owner)->fill($request->changes());
        $type->save();

        return new AnnouncementTypeResource($type)->response()->setStatusCode(201);
    }

    public function update(SaveAnnouncementTypeRequest $request, Journal|Site $owner, AnnouncementType $announcementType): AnnouncementTypeResource
    {
        $announcementType->patch($request->changes())->save();

        return new AnnouncementTypeResource($announcementType);
    }

    /** Its announcements stay, without a type. */
    public function destroy(Journal|Site $owner, AnnouncementType $announcementType): Response
    {
        $announcementType->delete();

        return response()->noContent();
    }
}
