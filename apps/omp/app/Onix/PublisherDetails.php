<?php

namespace App\Onix;

use Pkp\Core\Models\Context as Press;

/** What the trade has to know of a publisher. It is in the settings of the press. */
final class PublisherDetails
{
    private const array REQUIRED = ['publisher', 'location', 'code_type', 'code_value'];

    /**
     * What to say before an export if something is missing.
     *
     * @param  string  $message  a text with {$url}, the address where it is entered
     */
    public static function reminder(Press $press, string $message): ?string
    {
        return array_all(self::REQUIRED, fn (string $field) => filled($press->getAttribute($field)))
            ? null
            : __($message, ['url' => url("$press->path/management/settings/context")]);
    }
}
