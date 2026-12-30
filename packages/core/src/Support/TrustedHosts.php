<?php

namespace Pkp\Core\Support;

/**
 * The hosts the site answers. Any other would end up in links, for example in
 * the one to set a new password.
 */
final class TrustedHosts
{
    /** @return list<string> regular expressions, none if every host is accepted */
    public static function patterns(): array
    {
        $hosts = config('pkp.trusted_hosts');

        // Without a key there is no configuration yet, so nobody has said what the hosts are.
        if (in_array('*', $hosts, true) || blank(config('app.key'))) {
            return [];
        }

        $own = array_map(fn (string $url) => parse_url($url, PHP_URL_HOST), [config('app.url'), ...array_values(config('pkp.journal_urls'))]);

        return array_values(array_map(
            fn (string $host) => '^'.preg_quote($host).'$',
            array_unique(array_filter([...$own, ...$hosts])),
        ));
    }
}
