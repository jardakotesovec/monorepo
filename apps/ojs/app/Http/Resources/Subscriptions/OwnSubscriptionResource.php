<?php

namespace App\Http\Resources\Subscriptions;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\InstitutionIpRange;

/**
 * A subscription as its holder sees it, without the notes of the journal.
 *
 * @mixin Subscription
 */
final class OwnSubscriptionResource extends Resource
{
    public function __construct(Subscription $subscription, private readonly bool $canPay)
    {
        parent::__construct($subscription);
    }

    public function toArray(Request $request): array
    {
        $institutional = $this->type->institutional ? $this->institutionalSubscription : null;

        return [
            'id' => $this->id,
            'type' => new SubscriptionTypeResource($this->type),
            'status' => $this->enum($this->status),
            'startDate' => $this->date_start?->toDateString(),
            'endDate' => $this->date_end?->toDateString(),
            'hasEnded' => $this->hasEnded(),
            'membership' => $this->membership,
            'institution' => $institutional ? [
                'name' => $institutional->institution->name->all(),
                'mailingAddress' => $institutional->mailing_address,
                'domain' => $institutional->domain,
                'ipRanges' => $institutional->institution->ipRanges->map(fn (InstitutionIpRange $range) => $range->ip_string)->all(),
            ] : null,
            'can' => [
                'pay' => $this->canPay && $this->isPayable(),
                'renew' => $this->canPay && $this->isRenewable(),
            ],
        ];
    }
}
