<?php

namespace App\Http\Requests;

use App\Enums\NotificationDelivery;
use App\Notifications\NotificationKind;
use App\Notifications\NotificationTypes;
use Illuminate\Validation\Rule;

/** `{"newTask": "app", "issuePublished": "none"}`. Types that are left out stay as they are. */
final class UpdateNotificationPreferencesRequest extends ApiRequest
{
    public function rules(): array
    {
        return array_map(
            fn (NotificationKind $type) => ['string', Rule::enum(NotificationDelivery::class)->only(NotificationDelivery::choicesFor($type))],
            $this->types(),
        );
    }

    /** @return list<array{NotificationKind, NotificationDelivery}> */
    public function preferences(): array
    {
        return array_map(
            fn (string $name, string $delivery) => [$this->types()[$name], NotificationDelivery::from($delivery)],
            array_keys($this->validated()),
            $this->validated(),
        );
    }

    /** @return array<string, NotificationKind> by their names in the API */
    private function types(): array
    {
        $types = app(NotificationTypes::class);

        return collect($types->optionalIn($this->route('journal')))->keyBy($types->nameOf(...))->all();
    }
}
