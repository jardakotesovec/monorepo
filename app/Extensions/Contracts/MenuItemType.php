<?php

namespace App\Extensions\Contracts;

use App\Models\Journal;
use App\Models\NavigationMenuItem;
use App\Models\Site;
use App\Models\User;

/** Something that a menu of the website can link to, besides the pages of the application (see NavigationMenuItemType). */
interface MenuItemType
{
    /** Stored with the items. Never change it. */
    public function name(): string;

    /** For people. */
    public function title(): string;

    public function description(): string;

    /** Where the item leads for this reader, or null if they should not see it. */
    public function url(NavigationMenuItem $item, Journal|Site $owner, ?User $reader): ?string;
}
