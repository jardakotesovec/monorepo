<?php

namespace App\Http\Resources\Subscriptions;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\InstitutionIpRange;
use Pkp\Core\Models\User;

/** @mixin Subscription */
final class SubscriptionResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => ['id' => $this->type->id, 'name' => $this->type->name->all(), 'isInstitutional' => $this->type->institutional],
            'user' => self::user($this->user),
            'status' => $this->enum($this->status),
            'startDate' => $this->date_start?->toDateString(),
            'endDate' => $this->date_end?->toDateString(),
            'hasEnded' => $this->hasEnded(),
            'membership' => $this->membership,
            'referenceNumber' => $this->reference_number,
            'notes' => $this->notes,
            ...$this->institution(),
            'can' => ['renew' => ! $this->type->neverExpires()],
        ];
    }

    public static function user(?User $user): ?array
    {
        return $user === null ? null : ['id' => $user->id, 'name' => $user->name(), 'username' => $user->username, 'email' => $user->email];
    }

    private function institution(): array
    {
        $institutional = $this->type->institutional ? $this->institutionalSubscription : null;

        return $institutional === null ? [] : [
            'institution' => [
                'id' => $institutional->institution->id,
                'name' => $institutional->institution->name->all(),
                'ipRanges' => $institutional->institution->ipRanges->map(fn (InstitutionIpRange $range) => $range->ip_string)->all(),
            ],
            'mailingAddress' => $institutional->mailing_address,
            'domain' => $institutional->domain,
        ];
    }
}
