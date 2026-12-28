<?php

namespace App\Http\Controllers\Api;

use App\Enums\NotificationDelivery;
use App\Http\Requests\UpdateNotificationPreferencesRequest;
use App\Models\Journal;
use App\Notifications\NotificationKind;
use App\Notifications\NotificationPreferences;
use App\Notifications\NotificationTypes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** What the signed-in user wants to be told by this journal. */
final readonly class NotificationPreferenceController
{
    public function __construct(private NotificationPreferences $preferences, private NotificationTypes $types) {}

    /** Every type with the present `delivery` and the `options` for it. */
    public function show(Request $request, Journal $journal): JsonResponse
    {
        $deliveries = $this->preferences->of($request->user(), $journal);

        return response()->json(['data' => collect($this->types->optionalIn($journal))
            ->filter(fn (NotificationKind $type) => isset($deliveries[$type->value]))
            ->map(fn (NotificationKind $type) => [
                // With the name of the plugin in front, if it belongs to one: "funding:reportDue".
                'type' => $this->types->nameOf($type),
                'label' => $type->label(),
                'category' => Str::camel($type->category()->name),
                'delivery' => $deliveries[$type->value]->value,
                'options' => array_map(fn (NotificationDelivery $delivery) => $delivery->value, NotificationDelivery::choicesFor($type)),
            ])
            ->values()]);
    }

    public function update(UpdateNotificationPreferencesRequest $request, Journal $journal): JsonResponse
    {
        DB::transaction(function () use ($request, $journal) {
            foreach ($request->preferences() as [$type, $delivery]) {
                $this->preferences->set($request->user(), $journal, $type, $delivery);
            }
        });

        return $this->show($request, $journal);
    }
}
