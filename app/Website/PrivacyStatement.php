<?php

namespace App\Website;

use App\Models\Journal;
use App\Models\Site;
use App\Support\Localized;

/** The site can have one statement for all of its journals. */
final class PrivacyStatement
{
    public static function of(Journal|Site $owner): Localized
    {
        return (config('ojs.sitewide_privacy_statement') ? Site::current() : $owner)->privacy_statement;
    }
}
