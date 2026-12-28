<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ListNotificationsRequest;
use App\Http\Requests\MarkNotificationsRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Journal;
use App\Models\Site;
use App\Queries\NotificationList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** The notifications of the signed-in user, from all journals. */
final class NotificationController
{
    /** Newest first. `isRead=false` gives the unread ones. */
    public function index(ListNotificationsRequest $request, Journal|Site $owner): AnonymousResourceCollection
    {
        return NotificationResource::collection(
            new NotificationList($request->user())->paginate($request->perPage(), $request->isRead()),
        );
    }

    public function unreadCount(Request $request, Journal|Site $owner): JsonResponse
    {
        return $this->count($request);
    }

    /** Mark several as read or unread, or all if `ids` is left out. The answer is the number of unread ones. */
    public function updateMany(MarkNotificationsRequest $request, Journal|Site $owner): JsonResponse
    {
        $request->user()->notifications()->listed()
            ->when($request->has('ids'), fn ($query) => $query->whereKey($request->validated('ids')))
            ->update(['date_read' => $request->boolean('isRead') ? now() : null]);

        return $this->count($request);
    }

    public function update(MarkNotificationsRequest $request, Journal|Site $owner, int $notification): NotificationResource
    {
        $found = new NotificationList($request->user())->find($notification) ?? abort(404);
        $found->update(['date_read' => $request->boolean('isRead') ? now() : null]);

        return new NotificationResource($found);
    }

    public function destroy(Request $request, Journal|Site $owner, int $notification): Response
    {
        $request->user()->notifications()->listed()->findOrFail($notification)->delete();

        return response()->noContent();
    }

    private function count(Request $request): JsonResponse
    {
        return response()->json(['data' => ['unread' => new NotificationList($request->user())->countUnread()]]);
    }
}
