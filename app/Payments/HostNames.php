<?php

namespace App\Payments;

use Closure;
use Illuminate\Support\Facades\Cache;

/** Names of the computers that readers come from. Asking for one can take seconds, so it is remembered for a day. */
final readonly class HostNames
{
    /**
     * @param  (Closure(string): (string|false))|null  $nameOf  asks the name server of the address
     * @param  (Closure(string): list<string>)|null  $addressesOf  asks the name server of the name
     */
    public function __construct(private ?Closure $nameOf = null, private ?Closure $addressesOf = null) {}

    public function of(string $ip): ?string
    {
        // An empty string: there is no name.
        return Cache::remember(self::key($ip), now()->addDay(), function () use ($ip): string {
            $name = $this->nameOf ? ($this->nameOf)($ip) : gethostbyaddr($ip);

            return $name === false || $name === $ip || ! $this->belongsTo($name, $ip) ? '' : $name;
        }) ?: null;
    }

    /** Addresses of readers are not kept in clear. */
    public static function key(string $ip): string
    {
        return 'host-name:'.hash_hmac('sha256', $ip, (string) config('app.key'));
    }

    /** Whoever owns an address can give it any name, e.g. that of a university. Only the owner of the name can point it back. */
    private function belongsTo(string $name, string $ip): bool
    {
        $addresses = $this->addressesOf ? ($this->addressesOf)($name) : array_map(
            fn (array $record) => $record['ip'] ?? $record['ipv6'] ?? '',
            @dns_get_record("$name.", str_contains($ip, ':') ? DNS_AAAA : DNS_A) ?: [],
        );

        return in_array(@inet_pton($ip), array_map(fn (string $address) => @inet_pton($address), $addresses), true);
    }
}
