<?php

namespace App\Listeners;

use Pkp\Core\Events\UsersMerged;

final class MoveSubscriptions
{
    public function handle(UsersMerged $event): void
    {
        [$user, $into] = [$event->merged, $event->into];

        // The other account is the contact of the institutions now, and keeps the better one of two own subscriptions.
        $user->subscriptions()->institutional()->update(['user_id' => $into->id]);

        $valid = [
            ...$user->subscriptions()->individual()->grantsAccess()->pluck('subscription_id'),
            ...$into->subscriptions()->individual()->grantsAccess()->pluck('subscription_id'),
        ];
        $theirs = $into->subscriptions()->individual()->get()->keyBy('journal_id');

        foreach ($user->subscriptions()->individual()->get() as $subscription) {
            $other = $theirs->get($subscription->journal_id);

            if ($other && (in_array($other->id, $valid, true) || ! in_array($subscription->id, $valid, true))) {
                $subscription->delete();

                continue;
            }

            $other?->delete();
            $subscription->update(['user_id' => $into->id]);
        }
    }
}
