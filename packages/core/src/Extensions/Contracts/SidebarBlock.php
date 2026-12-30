<?php

namespace Pkp\Core\Extensions\Contracts;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

/** Something on all public pages. Eidos shows it at the bottom. */
interface SidebarBlock extends Block
{
    /** @return array<string, mixed>|null the variables of the view, or null if there is nothing to show */
    public function data(Context|Site $owner, ?User $reader): ?array;
}
