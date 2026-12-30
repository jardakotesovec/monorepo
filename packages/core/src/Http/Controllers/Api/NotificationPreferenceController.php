<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Enums\NotificationDelivery;
use Pkp\Core\Http\Requests\UpdateNotificationPreferencesRequest;
use Pkp\Core\Models\Context;
use Pkp\Core\Notifications\NotificationKind;
use Pkp\Core\Notifications\NotificationPreferences;
use Pkp\Core\Notifications\NotificationTypes;

/** What the signed-in user wants to be told by this context. */
final readonly class NotificationPreferenceController
{
    public function __construct(private NotificationPreferences $preferences, private NotificationTypes $types) {}

    /** Every type with the present `delivery` and the `options` for it. */
    public function show(Request $request, Context $context): JsonResponse
    {
        $deliveries = $this->preferences->of($request->user(), $context);

        return response()->json(['data' => collect($this->types->optionalIn($context))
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

    public function update(UpdateNotificationPreferencesRequest $request, Context $context): JsonResponse
    {
        DB::transaction(function () use ($request, $context) {
            foreach ($request->preferences() as [$type, $delivery]) {
                $this->preferences->set($request->user(), $context, $type, $delivery);
            }
        });

        return $this->show($request, $context);
    }
}
