<?php

namespace Pkp\Core\Extensions\Contracts;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;

/**
 * A type of menu items that leads to one of several things, such as a series. Whoever makes the item chooses it. The value of
 * the choice is stored as the `path` of the item.
 */
interface HasChoices extends MenuItemType
{
    /** @return array<int|string, string> titles by value. While there are none, the type is not offered */
    public function choices(Context|Site $owner): array;
}
