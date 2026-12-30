<?php

namespace App\Http\Resources\Subscriptions;

use App\Models\SubscriptionType;
use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;

/** @mixin SubscriptionType */
final class SubscriptionTypeResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            ...$this->fields(),
            'cost' => $this->cost,
            'currency' => $this->currency_code_alpha,
            'duration' => $this->duration ?: null,
            'format' => $this->enum($this->format),
            'isInstitutional' => $this->institutional,
            'needsMembership' => $this->membership,
            'isHidden' => $this->disable_public_display,
            'subscriptionCount' => $this->whenCounted('subscriptions'),
        ];
    }
}
