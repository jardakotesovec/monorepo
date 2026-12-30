<?php

namespace Pkp\Core\Extensions\Contracts;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

/** Something that a menu of the website can link to, besides the pages that every application has (see NavigationMenuItemType). */
interface MenuItemType
{
    /** Stored with the items. Never change it. */
    public function name(): string;

    /** For people. */
    public function title(): string;

    public function description(): string;

    /** When readers see it, for the managers. Null if always. */
    public function condition(): ?string;

    /** Whether the site has it too, not only contexts. */
    public function isForSite(): bool;

    /** Where the item leads for this reader, or null if they should not see it. */
    public function url(NavigationMenuItem $item, Context|Site $owner, ?User $reader): ?string;
}
