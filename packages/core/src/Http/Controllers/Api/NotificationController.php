<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Http\Requests\ListNotificationsRequest;
use Pkp\Core\Http\Requests\MarkNotificationsRequest;
use Pkp\Core\Http\Resources\NotificationResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Queries\NotificationList;

/** The notifications of the signed-in user, from all contexts. */
final class NotificationController
{
    /** Newest first. `isRead=false` gives the unread ones. */
    public function index(ListNotificationsRequest $request, Context|Site $owner): AnonymousResourceCollection
    {
        return NotificationResource::collection(
            new NotificationList($request->user())->paginate($request->perPage(), $request->isRead()),
        );
    }

    public function unreadCount(Request $request, Context|Site $owner): JsonResponse
    {
        return $this->count($request);
    }

    /** Mark several as read or unread, or all if `ids` is left out. The answer is the number of unread ones. */
    public function updateMany(MarkNotificationsRequest $request, Context|Site $owner): JsonResponse
    {
        $request->user()->notifications()->listed()
            ->when($request->has('ids'), fn ($query) => $query->whereKey($request->validated('ids')))
            ->update(['date_read' => $request->boolean('isRead') ? now() : null]);

        return $this->count($request);
    }

    public function update(MarkNotificationsRequest $request, Context|Site $owner, int $notification): NotificationResource
    {
        $found = new NotificationList($request->user())->find($notification) ?? abort(404);
        $found->update(['date_read' => $request->boolean('isRead') ? now() : null]);

        return new NotificationResource($found);
    }

    public function destroy(Request $request, Context|Site $owner, int $notification): Response
    {
        $request->user()->notifications()->listed()->findOrFail($notification)->delete();

        return response()->noContent();
    }

    private function count(Request $request): JsonResponse
    {
        return response()->json(['data' => ['unread' => new NotificationList($request->user())->countUnread()]]);
    }
}
