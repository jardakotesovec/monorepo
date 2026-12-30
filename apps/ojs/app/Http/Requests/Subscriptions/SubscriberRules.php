<?php

namespace App\Http\Requests\Subscriptions;

use Closure;
use InvalidArgumentException;
use Pkp\Core\Models\InstitutionIpRange;

/** What tells that somebody comes from the network of an institution. */
final class SubscriberRules
{
    /** @return list<mixed> e.g. lib.sfu.ca */
    public static function domain(): array
    {
        return ['nullable', 'string', 'max:255', function (string $attribute, mixed $value, Closure $fail) {
            // At least two parts: "com" would let half of the world in.
            if (! preg_match('/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]([a-z0-9-]*[a-z0-9])$/iD', (string) $value)) {
                $fail('manager.subscriptions.form.domainValid')->translate();
            }
        }];
    }

    public static function ipRange(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            InstitutionIpRange::fromText(is_string($value) ? $value : '');
        } catch (InvalidArgumentException) {
            $fail('manager.subscriptions.form.ipRangeValid')->translate();
        }
    }
}
