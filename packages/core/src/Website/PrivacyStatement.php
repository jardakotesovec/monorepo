<?php

namespace Pkp\Core\Website;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Support\Localized;

/** The site can have one statement for all of its contexts. */
final class PrivacyStatement
{
    public static function of(Context|Site $owner): Localized
    {
        return (config('pkp.sitewide_privacy_statement') ? Site::current() : $owner)->privacy_statement;
    }
}
